<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\MachineTranslation;

use Nowo\TranslationYamlToolsBundle\Settings\SensitiveValue;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsConfig;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsConfigProviderInterface;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsSettings;
use RuntimeException;
use SensitiveParameter;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;

use function is_array;
use function is_string;
use function sprintf;

use const JSON_THROW_ON_ERROR;

/**
 * Google Cloud Translation API v2 (REST) implementation.
 *
 * Since 1.20 the key and timeout come from {@see TranslationYamlToolsConfigProviderInterface} on every call
 * (REQ-RUNTIME-004); the scalar constructor arguments are used only without a provider. A missing or invalid key fails
 * closed (no request), and error texts are redacted (the key travels in the query string).
 *
 * @see https://cloud.google.com/translate/docs/reference/rest/v2/translate
 */
final class GoogleTranslateMachineTranslator implements MachineTranslatorInterface
{
    private const ENDPOINT = 'https://translation.googleapis.com/language/translate/v2';

    /** Constructor key (used without a provider), held so dumps never show it (audit ZFK-L2). */
    private readonly SensitiveValue $apiKey;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        #[SensitiveParameter]
        string $apiKey,
        private readonly MachineTranslationLocaleMapper $localeMapper,
        private readonly float $httpTimeout = 30.0,
        private readonly ?TranslationYamlToolsConfigProviderInterface $config = null,
    ) {
        $this->apiKey = new SensitiveValue($apiKey);
    }

    /**
     * {@inheritdoc}
     */
    public function translate(string $text, string $sourceLocale, string $targetLocale): string
    {
        $config = $this->config();
        match ($config->secretProblem(TranslationYamlToolsSettings::GOOGLE_TRANSLATE_API_KEY)) {
            TranslationYamlToolsConfig::SECRET_MISSING => throw new RuntimeException('Google Translation API key is empty. Set the GOOGLE_TRANSLATE_API_KEY environment variable or the translation_yaml_tools.google_translate_api_key setting (see docs/CONFIGURATION.md). No request was sent.'),
            TranslationYamlToolsConfig::SECRET_INVALID => throw new RuntimeException('Google Translation API key is invalid: it must be 1 to 512 printable characters without spaces. No request was sent (the key is not shown).'),
            default                                    => null,
        };

        // Locale errors stay InvalidArgumentException (outside the client try).
        $source = $this->resolveLocaleForApi($sourceLocale);
        $target = $this->resolveLocaleForApi($targetLocale);

        try {
            $response = $this->httpClient->request('POST', self::ENDPOINT, [
                'timeout'      => $config->httpTimeout(),
                'max_duration' => $config->httpTimeout(),
                // Rule 8 (audit ZFK-M1): never follow a redirect; a 3xx is a failure (the key / text are not re-sent).
                'max_redirects' => 0,
                'query'         => ['key' => $config->googleTranslateApiKey()],
                'headers'       => ['Content-Type' => 'application/json'],
                'json'          => [
                    'q'      => [$text],
                    'source' => $source,
                    'target' => $target,
                    'format' => 'text',
                ],
            ]);

            $status  = $response->getStatusCode();
            $content = $response->getContent(false);
        } catch (Throwable $e) {
            // Any client failure (audit ZFK-v-I2): redacted, no previous exception (its trace holds the options).
            throw new RuntimeException($config->redact('Google Translate request failed: ' . $e->getMessage()));
        }

        if ($status < 200 || $status >= 300) {
            throw new RuntimeException($config->redact(sprintf('Google Translate HTTP %d: %s', $status, $content)));
        }

        /** @var array<string, mixed> $data */
        $data         = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        $translations = $data['data']['translations'] ?? null;
        if (!is_array($translations) || $translations === []) {
            throw new RuntimeException('Google Translate response missing translations.');
        }

        $first = $translations[0] ?? null;
        if (!is_array($first) || !isset($first['translatedText']) || !is_string($first['translatedText'])) {
            throw new RuntimeException('Google Translate response malformed.');
        }

        return $first['translatedText'];
    }

    private function config(): TranslationYamlToolsConfig
    {
        return $this->config?->current() ?? new TranslationYamlToolsConfig(
            googleTranslateApiKey: $this->apiKey->reveal(),
            httpTimeout: $this->httpTimeout,
        );
    }

    private function resolveLocaleForApi(string $locale): string
    {
        $mapped = $this->localeMapper->map($locale);
        if ($mapped !== null) {
            return $mapped;
        }

        return $this->normalizeLocale($locale);
    }

    private function normalizeLocale(string $locale): string
    {
        $locale = str_replace('_', '-', $locale);
        $parts  = explode('-', $locale, 2);

        return strtolower($parts[0]) . (isset($parts[1]) ? '-' . strtoupper($parts[1]) : '');
    }
}
