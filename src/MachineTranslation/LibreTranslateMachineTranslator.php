<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\MachineTranslation;

use InvalidArgumentException;
use Nowo\TranslationYamlToolsBundle\Settings\SensitiveValue;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsConfig;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsConfigProviderInterface;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsSettings;
use RuntimeException;
use SensitiveParameter;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;

use function is_string;
use function sprintf;

use const JSON_THROW_ON_ERROR;

/**
 * LibreTranslate HTTP API (public or self-hosted). No API key is required on many instances; paid or private servers may require one.
 *
 * Since 1.20 the origin, key and timeout come from {@see TranslationYamlToolsConfigProviderInterface} on every call
 * (REQ-RUNTIME-004); the origin is checked against the env-only host allowlist before each request, so a database
 * value cannot widen it. The scalar constructor arguments are used only without a provider. An invalid key fails
 * closed (no request); error texts are redacted.
 *
 * @see https://github.com/LibreTranslate/LibreTranslate/blob/main/API.md
 */
final class LibreTranslateMachineTranslator implements MachineTranslatorInterface
{
    /** Constructor key (used without a provider), held so dumps never show it (audit ZFK-L2). */
    private readonly SensitiveValue $apiKey;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $baseUrl,
        #[SensitiveParameter]
        string $apiKey,
        private readonly MachineTranslationLocaleMapper $localeMapper,
        private readonly ?LibreTranslateBaseUrlGuard $baseUrlGuard = null,
        private readonly float $httpTimeout = 30.0,
        private readonly ?TranslationYamlToolsConfigProviderInterface $config = null,
        private readonly ?HttpClientInterface $untrustedHttpClient = null,
    ) {
        $this->apiKey = new SensitiveValue($apiKey);
        // With a provider the effective URL is checked before each request instead (translate()).
        if (!$this->config instanceof TranslationYamlToolsConfigProviderInterface) {
            $this->baseUrlGuard?->assertAllowed($this->baseUrl);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function translate(string $text, string $sourceLocale, string $targetLocale): string
    {
        if ($text === '') {
            return '';
        }

        $config = $this->config();
        if ($config->secretProblem(TranslationYamlToolsSettings::LIBRETRANSLATE_API_KEY) === TranslationYamlToolsConfig::SECRET_INVALID) {
            throw new RuntimeException('LibreTranslate API key is invalid: it must be 1 to 512 printable characters without spaces. No request was sent (the key is not shown).');
        }

        // Audit ZFK-v-L2 (option b): the exact configured libretranslate_base_url (YAML / env, env-only) is trusted as in
        // 1.19. A different URL came from Instance Settings or a host provider: strict guard (rule 8) and the client
        // that blocks private networks (unless libretranslate_allow_private_network).
        $baseUrl = $config->libreTranslateBaseUrl();
        $trusted = $baseUrl === $this->baseUrl;
        $this->baseUrlGuard?->assertAllowed($baseUrl, !$trusted);
        $client = $trusted ? $this->httpClient : ($this->untrustedHttpClient ?? $this->httpClient);

        $url     = rtrim($baseUrl, '/') . '/translate';
        $payload = [
            'q'      => $text,
            'source' => $this->resolveLanguageCode($sourceLocale),
            'target' => $this->resolveLanguageCode($targetLocale),
            'format' => 'text',
        ];
        $apiKey = $config->libreTranslateApiKey();
        if ($apiKey !== '') {
            $payload['api_key'] = $apiKey;
        }

        try {
            $response = $client->request('POST', $url, [
                'timeout'      => $config->httpTimeout(),
                'max_duration' => $config->httpTimeout(),
                // Rule 8 (audit ZFK-M1): never follow a redirect; a 3xx is a failure (the key / text are not re-sent).
                'max_redirects' => 0,
                'headers'       => ['Content-Type' => 'application/json'],
                'json'          => $payload,
            ]);

            $status  = $response->getStatusCode();
            $content = $response->getContent(false);
        } catch (Throwable $e) {
            // Any client failure (audit ZFK-v-I2): redacted, no previous exception (its trace holds the options).
            throw new RuntimeException($config->redact('LibreTranslate request failed: ' . $e->getMessage()));
        }

        if ($status < 200 || $status >= 300) {
            throw new RuntimeException($config->redact(sprintf('LibreTranslate HTTP %d: %s', $status, $content)));
        }

        /** @var array<string, mixed> $data */
        $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        if (isset($data['error']) && is_string($data['error']) && $data['error'] !== '') {
            throw new RuntimeException($config->redact('LibreTranslate error: ' . $data['error']));
        }

        $translated = $data['translatedText'] ?? null;
        if (!is_string($translated)) {
            throw new RuntimeException('LibreTranslate response missing translatedText.');
        }

        return $translated;
    }

    private function config(): TranslationYamlToolsConfig
    {
        return $this->config?->current() ?? new TranslationYamlToolsConfig(
            libreTranslateBaseUrl: $this->baseUrl,
            libreTranslateApiKey: $this->apiKey->reveal(),
            httpTimeout: $this->httpTimeout,
        );
    }

    private function resolveLanguageCode(string $locale): string
    {
        $mapped = $this->localeMapper->map($locale);
        if ($mapped !== null) {
            return $mapped;
        }

        return $this->toLanguageCode($locale);
    }

    /**
     * Maps Symfony-style locales to LibreTranslate language codes (typically ISO 639-1).
     */
    private function toLanguageCode(string $locale): string
    {
        $locale = str_replace('_', '-', trim($locale));
        if ($locale === '') {
            throw new InvalidArgumentException('Locale must not be empty.');
        }

        $parts = explode('-', $locale, 2);

        return strtolower($parts[0]);
    }
}
