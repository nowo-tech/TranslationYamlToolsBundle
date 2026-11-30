<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Tests\Unit\Settings;

use LogicException;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsConfig;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsSettings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function json_encode;
use function print_r;
use function serialize;
use function str_repeat;
use function urlencode;

use const INF;
use const JSON_THROW_ON_ERROR;
use const NAN;
use const PHP_INT_MAX;

/**
 * REQ-RUNTIME-004 rule 8: every value from a provider is validated and clamped by the bundle; secrets never leave the
 * value object by accident (rule 7).
 */
#[CoversClass(TranslationYamlToolsConfig::class)]
final class TranslationYamlToolsConfigTest extends TestCase
{
    private const KEY = 'fake-deepl-key-0000:fx';

    public function testDefaultsMatchTheBundleConfiguration(): void
    {
        $config = new TranslationYamlToolsConfig();

        self::assertSame('', $config->deeplAuthKey());
        self::assertSame(TranslationYamlToolsConfig::DEEPL_PRO_ENDPOINT, $config->deeplEndpoint());
        self::assertSame('', $config->googleTranslateApiKey());
        self::assertSame(TranslationYamlToolsConfig::DEFAULT_LIBRETRANSLATE_BASE_URL, $config->libreTranslateBaseUrl());
        self::assertSame('', $config->libreTranslateApiKey());
        self::assertSame(30.0, $config->httpTimeout());
        self::assertSame(0, $config->minIntervalMs());
        self::assertSame(0, $config->maxRequestsPerRun());
        self::assertSame(3600, $config->overridesCacheTtl());
        self::assertSame(5000, $config->overridesMaxLength());
        self::assertSame(TranslationYamlToolsConfig::SECRET_MISSING, $config->secretProblem(TranslationYamlToolsSettings::DEEPL_AUTH_KEY));
    }

    public function testNumbersAreClamped(): void
    {
        $low = new TranslationYamlToolsConfig(httpTimeout: 0, minIntervalMs: -5, maxRequestsPerRun: -1, overridesCacheTtl: -10, overridesMaxLength: 0);
        self::assertSame(1.0, $low->httpTimeout());
        self::assertSame(0, $low->minIntervalMs());
        self::assertSame(0, $low->maxRequestsPerRun());
        self::assertSame(0, $low->overridesCacheTtl());
        self::assertSame(1, $low->overridesMaxLength());

        $high = new TranslationYamlToolsConfig(httpTimeout: 9999.0, minIntervalMs: 10_000_000, maxRequestsPerRun: PHP_INT_MAX, overridesCacheTtl: PHP_INT_MAX, overridesMaxLength: PHP_INT_MAX);
        self::assertSame(300.0, $high->httpTimeout());
        self::assertSame(60_000, $high->minIntervalMs());
        self::assertSame(1_000_000, $high->maxRequestsPerRun());
        self::assertSame(31_536_000, $high->overridesCacheTtl());
        self::assertSame(1_000_000, $high->overridesMaxLength());
    }

    public function testNonFiniteTimeoutFallsBackToTheDefault(): void
    {
        self::assertSame(30.0, (new TranslationYamlToolsConfig(httpTimeout: NAN))->httpTimeout());
        self::assertSame(30.0, (new TranslationYamlToolsConfig(httpTimeout: INF))->httpTimeout());
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function endpoints(): iterable
    {
        yield 'pro' => [TranslationYamlToolsConfig::DEEPL_PRO_ENDPOINT, true];
        yield 'free' => [TranslationYamlToolsConfig::DEEPL_FREE_ENDPOINT, true];
        yield 'http mock' => ['http://localhost:8080/v2/translate', true];
        yield 'ftp' => ['ftp://api.deepl.com/v2/translate', false];
        yield 'relative' => ['/v2/translate', false];
        yield 'credentials' => ['https://user:pass@api.deepl.com/v2/translate', false];
        yield 'fragment' => ['https://api.deepl.com/v2/translate#x', false];
        yield 'space' => ['https://api.deepl.com/v2/trans late', false];
        yield 'garbage' => ['http:///nohost', false];
    }

    #[DataProvider('endpoints')]
    public function testDeeplEndpointMustBeAnHttpUrl(string $url, bool $valid): void
    {
        self::assertSame($valid ? $url : '', (new TranslationYamlToolsConfig(deeplEndpoint: $url))->deeplEndpoint());
    }

    public function testOfficialDeeplEndpoints(): void
    {
        self::assertTrue(TranslationYamlToolsConfig::isOfficialDeeplEndpoint(TranslationYamlToolsConfig::DEEPL_FREE_ENDPOINT));
        self::assertFalse(TranslationYamlToolsConfig::isOfficialDeeplEndpoint('https://evil.example/v2/translate'));
    }

    /**
     * @return iterable<string, array{string|null, string|null}>
     */
    public static function secrets(): iterable
    {
        yield 'valid' => [self::KEY, null];
        yield 'trimmed' => ['  ' . self::KEY . "\n", null];
        yield 'null' => [null, TranslationYamlToolsConfig::SECRET_MISSING];
        yield 'blank' => ['   ', TranslationYamlToolsConfig::SECRET_MISSING];
        yield 'header injection' => ["abc\r\nX-Evil: 1", TranslationYamlToolsConfig::SECRET_INVALID];
        yield 'inner space' => ['abc def', TranslationYamlToolsConfig::SECRET_INVALID];
        yield 'too long' => [str_repeat('a', 513), TranslationYamlToolsConfig::SECRET_INVALID];
        yield 'non ascii' => ['clé', TranslationYamlToolsConfig::SECRET_INVALID];
    }

    #[DataProvider('secrets')]
    public function testSecretsAreValidated(?string $secret, ?string $problem): void
    {
        $config = new TranslationYamlToolsConfig(deeplAuthKey: $secret, googleTranslateApiKey: $secret, libreTranslateApiKey: $secret);

        foreach ([TranslationYamlToolsSettings::DEEPL_AUTH_KEY, TranslationYamlToolsSettings::GOOGLE_TRANSLATE_API_KEY, TranslationYamlToolsSettings::LIBRETRANSLATE_API_KEY] as $setting) {
            self::assertSame($problem, $config->secretProblem($setting), $setting);
        }
        $expected = $problem === null ? self::KEY : '';
        self::assertSame($expected, $config->deeplAuthKey());
        self::assertSame($expected, $config->googleTranslateApiKey());
        self::assertSame($expected, $config->libreTranslateApiKey());
    }

    public function testSecretProblemRejectsANonSecretSetting(): void
    {
        $this->expectException(LogicException::class);
        (new TranslationYamlToolsConfig())->secretProblem(TranslationYamlToolsSettings::DEEPL_ENDPOINT);
    }

    public function testWithReplacesOnlyGivenValues(): void
    {
        $base = new TranslationYamlToolsConfig(deeplAuthKey: self::KEY, httpTimeout: 12, overridesMaxLength: 10);
        $copy = $base->with(deeplEndpoint: TranslationYamlToolsConfig::DEEPL_FREE_ENDPOINT, googleTranslateApiKey: '  ', overridesMaxLength: 99);

        self::assertSame(self::KEY, $copy->deeplAuthKey());
        self::assertSame(TranslationYamlToolsConfig::DEEPL_FREE_ENDPOINT, $copy->deeplEndpoint());
        self::assertSame(12.0, $copy->httpTimeout());
        self::assertSame(99, $copy->overridesMaxLength());
        self::assertSame('', $copy->googleTranslateApiKey());
        self::assertSame(10, $base->overridesMaxLength());

        $all = $base->with('k2', 'https://x.example/t', 'g2', 'https://lt.example', 'l2', 5.0, 1, 2, 3, 4);
        self::assertSame('k2', $all->deeplAuthKey());
        self::assertSame('https://x.example/t', $all->deeplEndpoint());
        self::assertSame('g2', $all->googleTranslateApiKey());
        self::assertSame('https://lt.example', $all->libreTranslateBaseUrl());
        self::assertSame('l2', $all->libreTranslateApiKey());
        self::assertSame([5.0, 1, 2, 3, 4], [$all->httpTimeout(), $all->minIntervalMs(), $all->maxRequestsPerRun(), $all->overridesCacheTtl(), $all->overridesMaxLength()]);
    }

    public function testWithKeepsAnInvalidSecretInvalid(): void
    {
        $copy = (new TranslationYamlToolsConfig(deeplAuthKey: 'bad key'))->with(overridesCacheTtl: 5);

        self::assertSame(TranslationYamlToolsConfig::SECRET_INVALID, $copy->secretProblem(TranslationYamlToolsSettings::DEEPL_AUTH_KEY));
    }

    public function testRedactReplacesEverySecret(): void
    {
        $config = new TranslationYamlToolsConfig(deeplAuthKey: self::KEY, googleTranslateApiKey: 'g-key', libreTranslateApiKey: 'bad key');

        self::assertSame('a [redacted] b [redacted] c [redacted]', $config->redact('a ' . self::KEY . ' b g-key c bad key'));
        self::assertSame('nothing', (new TranslationYamlToolsConfig())->redact('nothing'));

        // Encoded forms: query string (Google ?key=) and JSON-escaped response bodies.
        $secret = 'k+/"\\=&x';
        $odd    = new TranslationYamlToolsConfig(libreTranslateApiKey: $secret);
        self::assertSame('url=[redacted]', $odd->redact('url=k%2B%2F%22%5C%3D%26x'));
        self::assertSame('form=[redacted]', $odd->redact('form=' . urlencode($secret)));
        self::assertSame('{"api_key":"[redacted]"}', $odd->redact('{"api_key":"k+/\\"\\\\=&x"}'));
        self::assertSame('{"api_key":"[redacted]"}', $odd->redact((string) json_encode(['api_key' => $secret])));
        self::assertStringNotContainsString('=&x', $odd->redact('raw ' . $secret));

        // Audit ZFK-L3: Symfony HttpClient's own query form (RFC 3986, then "/" ":" "@"... decoded back).
        $google = new TranslationYamlToolsConfig(googleTranslateApiKey: 'FIXTURE-GOOGLE/KEY+1');
        self::assertSame('Idle timeout for "https://g.example/t?key=[redacted]".', $google->redact('Idle timeout for "https://g.example/t?key=FIXTURE-GOOGLE/KEY%2B1".'));
    }

    public function testSecretsNeverAppearInDumpsJsonOrExports(): void
    {
        $config = new TranslationYamlToolsConfig(deeplAuthKey: self::KEY, googleTranslateApiKey: 'g-key-123', libreTranslateApiKey: 'l-key-123');

        $json = json_encode($config, JSON_THROW_ON_ERROR);
        $dump = print_r($config, true);
        foreach ([self::KEY, 'g-key-123', 'l-key-123'] as $secret) {
            self::assertStringNotContainsString($secret, $json);
            self::assertStringNotContainsString($secret, $dump);
        }
        self::assertStringContainsString('[redacted]', $json);
        self::assertSame($config->jsonSerialize(), $config->__debugInfo());
        self::assertSame('', (new TranslationYamlToolsConfig())->jsonSerialize()[TranslationYamlToolsSettings::DEEPL_AUTH_KEY]);
    }

    public function testSerializationIsRefused(): void
    {
        $this->expectException(LogicException::class);
        serialize(new TranslationYamlToolsConfig(deeplAuthKey: self::KEY));
    }
}
