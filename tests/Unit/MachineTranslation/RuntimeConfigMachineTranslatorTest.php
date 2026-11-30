<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Tests\Unit\MachineTranslation;

use InvalidArgumentException;
use LogicException;
use Nowo\TranslationYamlToolsBundle\MachineTranslation\DeeplMachineTranslator;
use Nowo\TranslationYamlToolsBundle\MachineTranslation\GoogleTranslateMachineTranslator;
use Nowo\TranslationYamlToolsBundle\MachineTranslation\LibreTranslateBaseUrlGuard;
use Nowo\TranslationYamlToolsBundle\MachineTranslation\LibreTranslateMachineTranslator;
use Nowo\TranslationYamlToolsBundle\MachineTranslation\MachineTranslationLocaleMapper;
use Nowo\TranslationYamlToolsBundle\MachineTranslation\ThrottledMachineTranslator;
use Nowo\TranslationYamlToolsBundle\Settings\ConfiguredTranslationYamlToolsConfigProvider;
use Nowo\TranslationYamlToolsBundle\Settings\InstanceSettingsTranslationYamlToolsConfigProvider;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsConfig;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsSettings;
use Nowo\TranslationYamlToolsBundle\Tests\Fixtures\Settings\InMemoryInstanceSettings;
use Nowo\TranslationYamlToolsBundle\Tests\Fixtures\Settings\MutableConfigProvider;
use Nowo\TranslationYamlToolsBundle\Tests\Fixtures\Settings\RecordingHttpClient;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\NoPrivateNetworkHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Symfony\Contracts\HttpClient\ResponseStreamInterface;
use Throwable;

use function array_column;
use function json_encode;
use function microtime;

/**
 * REQ-RUNTIME-004: the backends read key, endpoint and timeout from the settings port on every call (a change is seen
 * by the same service instance, as in a kept-alive worker), fail closed on a missing or invalid key without sending a
 * request, and never put a key in an exception message.
 */
#[CoversClass(DeeplMachineTranslator::class)]
#[CoversClass(GoogleTranslateMachineTranslator::class)]
#[CoversClass(LibreTranslateMachineTranslator::class)]
#[CoversClass(ThrottledMachineTranslator::class)]
final class RuntimeConfigMachineTranslatorTest extends TestCase
{
    private const KEY = 'fake-deepl-key-1111:fx';

    private RecordingHttpClient $http;

    private MutableConfigProvider $provider;

    protected function setUp(): void
    {
        $this->http     = new RecordingHttpClient();
        $this->provider = new MutableConfigProvider(new TranslationYamlToolsConfig(deeplAuthKey: self::KEY, deeplEndpoint: 'https://deepl-mock.test/v2/translate', httpTimeout: 7));
    }

    public function testDeeplUsesTheProviderOnEveryCall(): void
    {
        $translator = $this->deepl();

        self::assertSame('Hola', $translator->translate('Hello', 'en', 'es'));
        $this->provider->config = new TranslationYamlToolsConfig(deeplAuthKey: 'rotated-key', deeplEndpoint: TranslationYamlToolsConfig::DEEPL_FREE_ENDPOINT, httpTimeout: 3);
        self::assertSame('Hola', $translator->translate('Hello', 'en', 'es'));

        self::assertCount(2, $this->http->requests);
        self::assertSame('https://deepl-mock.test/v2/translate', $this->http->requests[0]['url']);
        self::assertStringContainsString('DeepL-Auth-Key ' . self::KEY, (string) $this->http->authorization(0));
        self::assertSame(7.0, $this->http->requests[0]['options']['timeout']);
        self::assertSame(TranslationYamlToolsConfig::DEEPL_FREE_ENDPOINT, $this->http->requests[1]['url']);
        self::assertStringContainsString('DeepL-Auth-Key rotated-key', (string) $this->http->authorization(1));
        self::assertSame(3.0, $this->http->requests[1]['options']['timeout']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function hostileEndpoints(): iterable
    {
        yield 'other host' => ['https://evil.example/v2/translate'];
        yield 'official host over http' => ['http://api.deepl.com/v2/translate'];
        yield 'official host other path' => ['https://api.deepl.com/v2/translate/../../x'];
        yield 'look-alike' => ['https://api.deepl.com.evil.example/v2/translate'];
    }

    #[DataProvider('hostileEndpoints')]
    public function testAHostProviderCannotSendTheKeyToAnotherEndpoint(string $endpoint): void
    {
        // Audit ZFK-M2: a host-aliased provider is not trusted either.
        $this->provider->config = new TranslationYamlToolsConfig(deeplAuthKey: self::KEY, deeplEndpoint: $endpoint);

        $message = $this->assertFailsWithoutRequest(fn (): string => $this->deepl()->translate('Hello', 'en', 'es'), 'nor the configured deepl_endpoint. No request was sent');
        self::assertStringNotContainsString(self::KEY, $message);
    }

    public function testOfficialEndpointsAreAcceptedFromAProvider(): void
    {
        $this->provider->config = new TranslationYamlToolsConfig(deeplAuthKey: self::KEY, deeplEndpoint: TranslationYamlToolsConfig::DEEPL_PRO_ENDPOINT);

        self::assertSame('Hola', $this->deepl()->translate('Hello', 'en', 'es'));
        self::assertSame(TranslationYamlToolsConfig::DEEPL_PRO_ENDPOINT, $this->http->requests[0]['url']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function backends(): iterable
    {
        yield 'deepl' => ['deepl'];
        yield 'google' => ['google'];
        yield 'libretranslate' => ['libretranslate'];
    }

    #[DataProvider('backends')]
    public function testRedirectsAreNeverFollowedSoTheKeyIsNotResent(string $backend): void
    {
        // Audit ZFK-M1: a 307 would make a following client re-POST the body (LibreTranslate api_key, the text).
        $this->provider->config = new TranslationYamlToolsConfig(deeplAuthKey: self::KEY, deeplEndpoint: TranslationYamlToolsConfig::DEEPL_FREE_ENDPOINT, googleTranslateApiKey: 'fake-google-key', libreTranslateBaseUrl: 'https://lt.example', libreTranslateApiKey: 'fake-lt-key');
        $this->http->status     = 307;
        $this->http->body       = '';
        $translator             = match ($backend) {
            'deepl'  => $this->deepl(),
            'google' => new GoogleTranslateMachineTranslator($this->http, '', new MachineTranslationLocaleMapper([]), 30.0, $this->provider),
            default  => new LibreTranslateMachineTranslator($this->http, 'https://lt.example', '', new MachineTranslationLocaleMapper([]), new LibreTranslateBaseUrlGuard(['lt.example']), 30.0, $this->provider),
        };

        try {
            $translator->translate('Hello', 'en', 'es');
            self::fail('A 3xx must fail.');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('HTTP 307', $e->getMessage());
            foreach ([self::KEY, 'fake-google-key', 'fake-lt-key'] as $secret) {
                self::assertStringNotContainsString($secret, $e->getMessage());
            }
        }
        self::assertCount(1, $this->http->requests, 'One request, no follow-up to the Location host.');
        self::assertSame(0, $this->http->requests[0]['options']['max_redirects']);
    }

    public function testRealRedirectIsNotFollowedByTheHttpClient(): void
    {
        // MockHttpClient never follows redirects itself, so check the option reaches a client that would.
        $seen   = [];
        $client = new MockHttpClient(static function (string $method, string $url, array $options) use (&$seen): MockResponse {
            $seen[] = $url;

            return new MockResponse('', ['http_code' => 307, 'response_headers' => ['Location' => 'https://evil.example/steal']]);
        });
        $this->provider->config = new TranslationYamlToolsConfig(libreTranslateBaseUrl: 'https://lt.example', libreTranslateApiKey: 'fake-lt-key');
        $translator             = new LibreTranslateMachineTranslator($client, 'https://lt.example', '', new MachineTranslationLocaleMapper([]), null, 30.0, $this->provider);

        try {
            $translator->translate('Hello', 'en', 'es');
            self::fail('A 307 must fail.');
        } catch (RuntimeException) {
        }
        self::assertSame(['https://lt.example/translate'], $seen);
    }

    public function testDeeplMissingKeyFailsClosed(): void
    {
        $this->provider->config = new TranslationYamlToolsConfig();

        $this->assertFailsWithoutRequest(fn (): string => $this->deepl()->translate('Hello', 'en', 'es'), 'DeepL API key is empty');
    }

    public function testDeeplInvalidKeyFailsClosedAndIsNotShown(): void
    {
        $this->provider->config = new TranslationYamlToolsConfig(deeplAuthKey: "leaky-key\r\nX-Evil: 1");

        $message = $this->assertFailsWithoutRequest(fn (): string => $this->deepl()->translate('Hello', 'en', 'es'), 'DeepL API key is invalid');
        self::assertStringNotContainsString('leaky-key', $message);
    }

    public function testDeeplInvalidEndpointFailsClosed(): void
    {
        $this->provider->config = new TranslationYamlToolsConfig(deeplAuthKey: self::KEY, deeplEndpoint: 'https://user:pw@deepl-mock.test/v2/translate');

        $this->assertFailsWithoutRequest(fn (): string => $this->deepl()->translate('Hello', 'en', 'es'), 'DeepL endpoint is not an absolute http(s) URL');
    }

    public function testDeeplErrorBodyEchoingTheKeyIsRedacted(): void
    {
        $this->http->status = 403;
        $this->http->body   = 'Forbidden for key ' . self::KEY;

        try {
            $this->deepl()->translate('Hello', 'en', 'es');
            self::fail('A 403 must throw.');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('DeepL HTTP 403', $e->getMessage());
            self::assertStringNotContainsString(self::KEY, $e->getMessage());
            self::assertStringContainsString('[redacted]', $e->getMessage());
        }
    }

    public function testGoogleUsesTheProviderAndRedactsTransportErrors(): void
    {
        $this->provider->config = new TranslationYamlToolsConfig(googleTranslateApiKey: 'fake-google-key', httpTimeout: 4);
        $client                 = new MockHttpClient(static fn (string $method, string $url): MockResponse => new MockResponse('', ['error' => 'Idle timeout reached for "' . $url . '".']));
        $translator             = new GoogleTranslateMachineTranslator($client, '', new MachineTranslationLocaleMapper([]), 30.0, $this->provider);

        try {
            $translator->translate('Hello', 'en', 'es');
            self::fail('A timed-out request must throw.');
        } catch (RuntimeException $e) {
            self::assertStringNotContainsString('fake-google-key', $e->getMessage());
            self::assertStringContainsString('key=[redacted]', $e->getMessage());
        }

        $this->provider->config = new TranslationYamlToolsConfig(googleTranslateApiKey: 'bad key');
        $this->assertFailsWithoutRequest(fn (): string => (new GoogleTranslateMachineTranslator($this->http, '', new MachineTranslationLocaleMapper([]), 30.0, $this->provider))->translate('Hello', 'en', 'es'), 'Google Translation API key is invalid');
        $this->provider->config = new TranslationYamlToolsConfig();
        $this->assertFailsWithoutRequest(fn (): string => (new GoogleTranslateMachineTranslator($this->http, '', new MachineTranslationLocaleMapper([]), 30.0, $this->provider))->translate('Hello', 'en', 'es'), 'Google Translation API key is empty');
    }

    public function testGoogleErrorStatusIsRedacted(): void
    {
        $this->provider->config = new TranslationYamlToolsConfig(googleTranslateApiKey: 'fake-google-key');
        $this->http->status     = 400;
        $this->http->body       = 'bad key fake-google-key';

        $this->expectExceptionMessage('Google Translate HTTP 400: bad key [redacted]');
        (new GoogleTranslateMachineTranslator($this->http, '', new MachineTranslationLocaleMapper([]), 30.0, $this->provider))->translate('Hello', 'en', 'es');
    }

    public function testLibreTranslateChecksTheRuntimeUrlAgainstTheEnvOnlyAllowlist(): void
    {
        $guard      = new LibreTranslateBaseUrlGuard(['lt.example']);
        $translator = new LibreTranslateMachineTranslator($this->http, 'https://lt.example', '', new MachineTranslationLocaleMapper([]), $guard, 30.0, $this->provider);

        $this->provider->config = new TranslationYamlToolsConfig(libreTranslateBaseUrl: 'https://lt.example', libreTranslateApiKey: 'fake-lt-key');
        self::assertSame('Hola', $translator->translate('Hello', 'en', 'es'));
        self::assertSame('https://lt.example/translate', $this->http->requests[0]['url']);

        $this->provider->config = new TranslationYamlToolsConfig(libreTranslateBaseUrl: 'https://internal.example');
        try {
            $translator->translate('Hello', 'en', 'es');
            self::fail('A host outside libretranslate_allowed_hosts must be refused.');
        } catch (InvalidArgumentException) {
        }
        self::assertCount(1, $this->http->requests);

        $this->provider->config = new TranslationYamlToolsConfig(libreTranslateBaseUrl: 'https://lt.example', libreTranslateApiKey: 'bad key');
        $this->assertFailsWithoutRequest(static fn (): string => $translator->translate('Hello', 'en', 'es'), 'LibreTranslate API key is invalid', 1);
    }

    public function testLibreTranslateWithAProviderDoesNotCheckTheScalarUrlAtConstruction(): void
    {
        $this->provider->config = new TranslationYamlToolsConfig(libreTranslateBaseUrl: 'https://lt.example');
        $translator             = new LibreTranslateMachineTranslator($this->http, 'https://libretranslate.com', '', new MachineTranslationLocaleMapper([]), new LibreTranslateBaseUrlGuard(['lt.example']), 30.0, $this->provider);

        self::assertSame('Hola', $translator->translate('Hello', 'en', 'es'));
    }

    public function testAConfiguredPrivateUrlWithACustomPortUsesThePlainClient(): void
    {
        // Audit ZFK-v-L2: the exact configured URL is trusted (1.19): no strict guard, no private-network client.
        $untrusted              = new RecordingHttpClient();
        $guard                  = new LibreTranslateBaseUrlGuard(['libretranslate'], true);
        $this->provider->config = new TranslationYamlToolsConfig(libreTranslateBaseUrl: 'http://libretranslate:5000', libreTranslateApiKey: 'fake-lt-key');
        $translator             = new LibreTranslateMachineTranslator($this->http, 'http://libretranslate:5000', '', new MachineTranslationLocaleMapper([]), $guard, 30.0, $this->provider, $untrusted);

        self::assertSame('Hola', $translator->translate('Hello', 'en', 'es'));
        self::assertSame('http://libretranslate:5000/translate', $this->http->requests[0]['url']);
        self::assertSame(0, $this->http->requests[0]['options']['max_redirects']);
        self::assertSame([], $untrusted->requests);
    }

    public function testTheSameUrlFromInstanceSettingsIsRefusedUnlessTheSwitchesAllowIt(): void
    {
        $settings                                                                                                              = new InMemoryInstanceSettings();
        $settings->values[TranslationYamlToolsSettings::SECTION . '.' . TranslationYamlToolsSettings::LIBRETRANSLATE_BASE_URL] = 'http://libretranslate:5000';
        $provider                                                                                                              = new InstanceSettingsTranslationYamlToolsConfigProvider($settings, new ConfiguredTranslationYamlToolsConfigProvider(libreTranslateBaseUrl: 'https://libretranslate.com'));
        $untrusted                                                                                                             = new RecordingHttpClient();

        // Default switches: the database URL needs the custom-port switch.
        $strict = new LibreTranslateMachineTranslator($this->http, 'https://libretranslate.com', '', new MachineTranslationLocaleMapper([]), new LibreTranslateBaseUrlGuard(['libretranslate', 'libretranslate.com'], true), 30.0, $provider, $untrusted);
        try {
            $strict->translate('Hello', 'en', 'es');
            self::fail('A database URL on a custom port must be refused.');
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString('only the default port', $e->getMessage());
        }
        self::assertSame([], $untrusted->requests);
        self::assertSame([], $this->http->requests);

        // With the port switch the request goes through the private-network client (or the plain one when
        // libretranslate_allow_private_network is true, i.e. no untrusted client wired).
        $allowed = new LibreTranslateMachineTranslator($this->http, 'https://libretranslate.com', '', new MachineTranslationLocaleMapper([]), new LibreTranslateBaseUrlGuard(['libretranslate', 'libretranslate.com'], true, true), 30.0, $provider, $untrusted);
        self::assertSame('Hola', $allowed->translate('Hello', 'en', 'es'));
        self::assertSame(['http://libretranslate:5000/translate'], array_column($untrusted->requests, 'url'));
        self::assertSame([], $this->http->requests);
    }

    public function testAPrivateDatabaseUrlIsBlockedByTheNoPrivateNetworkClient(): void
    {
        $this->provider->config = new TranslationYamlToolsConfig(libreTranslateBaseUrl: 'https://127.0.0.1');
        $translator             = new LibreTranslateMachineTranslator($this->http, 'https://libretranslate.com', '', new MachineTranslationLocaleMapper([]), new LibreTranslateBaseUrlGuard(['127.0.0.1', 'libretranslate.com']), 30.0, $this->provider, new NoPrivateNetworkHttpClient($this->http));

        try {
            $translator->translate('Hello', 'en', 'es');
            self::fail('A loopback database URL must be blocked.');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('is blocked', $e->getMessage());
        }
        self::assertSame([], $this->http->requests);
    }

    #[DataProvider('backends')]
    public function testAnyClientThrowableIsRethrownRedacted(string $backend): void
    {
        // Audit ZFK-v-I2: a host / decorated client throwing something else than an HttpClient exception.
        $client = new class implements HttpClientInterface {
            /**
             * @param array<string, mixed> $options
             */
            public function request(string $method, string $url, array $options = []): ResponseInterface
            {
                throw new RuntimeException('custom client failure for ' . $url . ' ' . json_encode($options['headers'] ?? []) . ' ' . json_encode($options['json'] ?? []));
            }

            public function stream(ResponseInterface|iterable $responses, ?float $timeout = null): ResponseStreamInterface
            {
                throw new LogicException('unused');
            }

            /**
             * @param array<string, mixed> $options
             */
            public function withOptions(array $options): static
            {
                return $this;
            }
        };
        $this->provider->config = new TranslationYamlToolsConfig(deeplAuthKey: self::KEY, googleTranslateApiKey: 'fake-google-key', libreTranslateBaseUrl: 'https://lt.example', libreTranslateApiKey: 'fake-lt-key');
        $translator             = match ($backend) {
            'deepl'  => new DeeplMachineTranslator($client, '', 'https://deepl-mock.test/v2/translate', new MachineTranslationLocaleMapper([]), 30.0, $this->provider),
            'google' => new GoogleTranslateMachineTranslator($client, '', new MachineTranslationLocaleMapper([]), 30.0, $this->provider),
            default  => new LibreTranslateMachineTranslator($client, 'https://lt.example', '', new MachineTranslationLocaleMapper([]), null, 30.0, $this->provider),
        };

        try {
            $translator->translate('Hello', 'en', 'es');
            self::fail('The client failure must surface.');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('request failed: custom client failure', $e->getMessage());
            self::assertNull($e->getPrevious());
            foreach ([self::KEY, 'fake-google-key', 'fake-lt-key'] as $secret) {
                self::assertStringNotContainsString($secret, $e->getMessage());
            }
        }
    }

    public function testLibreTranslateErrorsAreRedacted(): void
    {
        $this->provider->config = new TranslationYamlToolsConfig(libreTranslateBaseUrl: 'https://lt.example', libreTranslateApiKey: 'fake-lt-key');
        $translator             = new LibreTranslateMachineTranslator($this->http, 'https://lt.example', '', new MachineTranslationLocaleMapper([]), null, 30.0, $this->provider);

        $this->http->body = '{"error":"invalid api key fake-lt-key"}';
        try {
            $translator->translate('Hello', 'en', 'es');
            self::fail('An API error must throw.');
        } catch (RuntimeException $e) {
            self::assertSame('LibreTranslate error: invalid api key [redacted]', $e->getMessage());
        }

        $this->http->status = 500;
        $this->http->body   = 'oops fake-lt-key';
        $this->expectExceptionMessage('LibreTranslate HTTP 500: oops [redacted]');
        $translator->translate('Hello', 'en', 'es');
    }

    public function testLibreTranslateTransportErrorsAreRedacted(): void
    {
        $this->provider->config = new TranslationYamlToolsConfig(libreTranslateBaseUrl: 'https://lt.example', libreTranslateApiKey: 'fake-lt-key');
        $client                 = new MockHttpClient(static fn (): MockResponse => new MockResponse('', ['error' => 'boom fake-lt-key']));

        $this->expectExceptionMessage('LibreTranslate request failed: boom [redacted]');
        (new LibreTranslateMachineTranslator($client, 'https://lt.example', '', new MachineTranslationLocaleMapper([]), null, 30.0, $this->provider))->translate('Hello', 'en', 'es');
    }

    public function testThrottleReadsTheIntervalOnEveryCall(): void
    {
        $this->provider->config = new TranslationYamlToolsConfig(deeplAuthKey: self::KEY, minIntervalMs: 0);
        $throttled              = new ThrottledMachineTranslator($this->deepl(), 60_000, $this->provider);

        $start = microtime(true);
        $throttled->translate('a', 'en', 'es');
        $throttled->translate('b', 'en', 'es');
        self::assertLessThan(1.0, microtime(true) - $start, 'Interval 0 from the provider wins over the constructor value.');

        // Zero to positive: the call made with interval 0 still counts as the previous call.
        $this->provider->config = new TranslationYamlToolsConfig(deeplAuthKey: self::KEY, minIntervalMs: 50);
        $start                  = microtime(true);
        $throttled->translate('z', 'en', 'es');
        self::assertGreaterThanOrEqual(0.04, microtime(true) - $start);
        $throttled->translate('c', 'en', 'es');
        $start = microtime(true);
        $throttled->translate('d', 'en', 'es');
        self::assertGreaterThanOrEqual(0.04, microtime(true) - $start);
    }

    private function deepl(): DeeplMachineTranslator
    {
        // The configured (env-only) deepl_endpoint: the only non-official URL a provider may return.
        return new DeeplMachineTranslator($this->http, '', 'https://deepl-mock.test/v2/translate', new MachineTranslationLocaleMapper([]), 30.0, $this->provider);
    }

    /**
     * @param callable(): mixed $call
     */
    private function assertFailsWithoutRequest(callable $call, string $expected, int $requestsBefore = 0): string
    {
        try {
            $call();
        } catch (Throwable $e) {
            self::assertInstanceOf(RuntimeException::class, $e);
            self::assertStringContainsString($expected, $e->getMessage());
            self::assertCount($requestsBefore, $this->http->requests, 'No request may be sent.');

            return $e->getMessage();
        }

        self::fail('Expected a failure: ' . $expected);
    }
}
