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

use function is_array;
use function is_string;
use function sprintf;

use const JSON_THROW_ON_ERROR;

/**
 * DeepL API v2 translate endpoint (JSON).
 *
 * Since 1.20 the key, endpoint and timeout come from {@see TranslationYamlToolsConfigProviderInterface} on every call
 * (REQ-RUNTIME-004), so a key saved in the database applies to the next request without a rebuild. The scalar
 * constructor arguments are used only when no provider is given (direct construction, 1.19 behaviour). A missing or
 * invalid key fails closed: no request is sent and the exception names the setting, never the key. Error texts from
 * the HTTP client or the API are redacted before they are thrown. The endpoint a provider returns must be an official
 * DeepL URL or exactly the configured `deepl_endpoint` (`$endpointUrl`, env-only); redirects are never followed.
 *
 * @see https://developers.deepl.com/docs/api-reference/translate
 */
final class DeeplMachineTranslator implements MachineTranslatorInterface
{
    /** Constructor key (used without a provider), held so dumps never show it (audit ZFK-L2). */
    private readonly SensitiveValue $authKey;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        #[SensitiveParameter]
        string $authKey,
        private readonly string $endpointUrl,
        private readonly MachineTranslationLocaleMapper $localeMapper,
        private readonly float $httpTimeout = 30.0,
        private readonly ?TranslationYamlToolsConfigProviderInterface $config = null,
    ) {
        $this->authKey = new SensitiveValue($authKey);
    }

    /**
     * {@inheritdoc}
     */
    public function translate(string $text, string $sourceLocale, string $targetLocale): string
    {
        $config = $this->config();
        match ($config->secretProblem(TranslationYamlToolsSettings::DEEPL_AUTH_KEY)) {
            TranslationYamlToolsConfig::SECRET_MISSING => throw new RuntimeException('DeepL API key is empty. Set the DEEPL_AUTH_KEY environment variable or the translation_yaml_tools.deepl_auth_key setting (see docs/CONFIGURATION.md). No request was sent.'),
            TranslationYamlToolsConfig::SECRET_INVALID => throw new RuntimeException('DeepL API key is invalid: it must be 1 to 512 printable characters without spaces. No request was sent (the key is not shown).'),
            default                                    => null,
        };

        if ($text === '') {
            return '';
        }

        $endpoint = $config->deeplEndpoint();
        if ($endpoint === '') {
            throw new RuntimeException('DeepL endpoint is not an absolute http(s) URL without credentials (deepl_endpoint, see docs/CONFIGURATION.md). No request was sent.');
        }
        // Rule 8 (audit ZFK-M2): whatever the provider (bundle, Instance Settings or a host alias), the key only goes to
        // an official DeepL URL or to the deepl_endpoint the host configured in YAML / env (env-only, trusted).
        if (!TranslationYamlToolsConfig::isOfficialDeeplEndpoint($endpoint) && $endpoint !== $this->endpointUrl) {
            throw new RuntimeException('DeepL endpoint from the settings provider is neither an official DeepL URL (api.deepl.com / api-free.deepl.com) nor the configured deepl_endpoint. No request was sent.');
        }

        // Locale errors stay InvalidArgumentException (outside the client try).
        $sourceLang = $this->resolveLangForApi($sourceLocale);
        $targetLang = $this->resolveLangForApi($targetLocale);

        try {
            $response = $this->httpClient->request('POST', $endpoint, [
                'timeout'      => $config->httpTimeout(),
                'max_duration' => $config->httpTimeout(),
                // Rule 8 (audit ZFK-M1): never follow a redirect; a 3xx is a failure (the key / text are not re-sent).
                'max_redirects' => 0,
                'headers'       => [
                    'Authorization' => 'DeepL-Auth-Key ' . $config->deeplAuthKey(),
                    'Content-Type'  => 'application/json',
                ],
                'json' => [
                    'text'        => [$text],
                    'source_lang' => $sourceLang,
                    'target_lang' => $targetLang,
                ],
            ]);

            $status  = $response->getStatusCode();
            $content = $response->getContent(false);
        } catch (Throwable $e) {
            // Any client failure (audit ZFK-v-I2): redacted, no previous exception (its trace holds the options).
            throw new RuntimeException($config->redact('DeepL request failed: ' . $e->getMessage()));
        }

        if ($status < 200 || $status >= 300) {
            throw new RuntimeException($config->redact(sprintf('DeepL HTTP %d: %s', $status, $content)));
        }

        /** @var array<string, mixed> $data */
        $data         = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        $translations = $data['translations'] ?? null;
        if (!is_array($translations) || $translations === []) {
            throw new RuntimeException('DeepL response missing translations.');
        }

        $first = $translations[0] ?? null;
        if (!is_array($first) || !isset($first['text']) || !is_string($first['text'])) {
            throw new RuntimeException('DeepL response malformed.');
        }

        return $first['text'];
    }

    private function config(): TranslationYamlToolsConfig
    {
        return $this->config?->current() ?? new TranslationYamlToolsConfig(
            deeplAuthKey: $this->authKey->reveal(),
            deeplEndpoint: $this->endpointUrl,
            httpTimeout: $this->httpTimeout,
        );
    }

    private function resolveLangForApi(string $locale): string
    {
        $mapped = $this->localeMapper->map($locale);
        if ($mapped !== null) {
            return $mapped;
        }

        return $this->toDeepLLang($locale);
    }

    /**
     * Maps Symfony-style locales (en, en_US, pt_BR) to DeepL language codes (EN, EN-US, PT-BR).
     */
    private function toDeepLLang(string $locale): string
    {
        $locale = str_replace('_', '-', trim($locale));
        if ($locale === '') {
            throw new InvalidArgumentException('Locale must not be empty.');
        }

        $parts    = explode('-', $locale, 2);
        $language = strtoupper($parts[0]);
        if (!isset($parts[1])) {
            return $language;
        }

        $region = strtoupper(str_replace('-', '', $parts[1]));

        return match (true) {
            $language === 'EN' && $region === 'US' => 'EN-US',
            $language === 'EN' && $region === 'GB' => 'EN-GB',
            $language === 'PT' && $region === 'BR' => 'PT-BR',
            default                                => $language . '-' . $region,
        };
    }
}
