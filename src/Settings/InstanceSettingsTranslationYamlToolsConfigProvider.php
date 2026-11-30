<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Settings;

use Nowo\InstanceSettingsBundle\Settings\InstanceSettingsInterface;
use Psr\Log\LoggerInterface;
use Throwable;

use function trim;

/**
 * {@see TranslationYamlToolsConfigProviderInterface} over the `translation_yaml_tools` Instance Settings section
 * ({@see TranslationYamlToolsSettingsSection}); every field left empty falls back to the bundle configuration
 * ({@see ConfiguredTranslationYamlToolsConfigProvider}). Selected with `runtime_settings.source: instance_settings`.
 *
 * - The keys are encrypted Instance Settings secrets ({@see InstanceSettingsInterface::getSecret()}).
 * - A stored DeepL endpoint is used only when it is one of the official DeepL URLs
 *   ({@see TranslationYamlToolsConfig::DEEPL_OFFICIAL_ENDPOINTS}): a database value cannot send the key to another
 *   host. Any URL stays possible through the bundle configuration (env-trusted).
 * - A stored LibreTranslate origin still has to pass `libretranslate_allowed_hosts` / `libretranslate_allow_http`
 *   (env-only, checked on every call).
 *
 * Reads the store on every call and keeps nothing (Instance Settings memoizes per request and clears its memo when a
 * section is saved), so a saved value applies to the next use, in FPM and in worker mode. A store that cannot be read
 * never breaks a translation: the bundle configuration applies and a warning without any value is logged.
 */
final readonly class InstanceSettingsTranslationYamlToolsConfigProvider implements TranslationYamlToolsConfigProviderInterface
{
    public function __construct(
        private InstanceSettingsInterface $settings,
        private TranslationYamlToolsConfigProviderInterface $fallback,
        private ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * Stored values over the bundle configuration.
     */
    public function current(): TranslationYamlToolsConfig
    {
        $fallback = $this->fallback->current();

        try {
            $endpoint = $this->string(TranslationYamlToolsSettings::DEEPL_ENDPOINT);
            if ($endpoint !== null && trim($endpoint) !== '' && !TranslationYamlToolsConfig::isOfficialDeeplEndpoint(trim($endpoint))) {
                // Audit ZFK-I3: say why the stored value is not used, without the value.
                $this->logger?->warning('Translation YAML Tools: the stored translation_yaml_tools.deepl_endpoint is not an official DeepL URL and is ignored; using the configured deepl_endpoint.');
                $endpoint = null;
            }

            return $fallback->with(
                deeplAuthKey: $this->secret(TranslationYamlToolsSettings::DEEPL_AUTH_KEY),
                deeplEndpoint: $endpoint,
                googleTranslateApiKey: $this->secret(TranslationYamlToolsSettings::GOOGLE_TRANSLATE_API_KEY),
                libreTranslateBaseUrl: $this->string(TranslationYamlToolsSettings::LIBRETRANSLATE_BASE_URL),
                libreTranslateApiKey: $this->secret(TranslationYamlToolsSettings::LIBRETRANSLATE_API_KEY),
                httpTimeout: $this->settings->getFloat($this->key(TranslationYamlToolsSettings::MACHINE_TRANSLATION_HTTP_TIMEOUT)),
                minIntervalMs: $this->settings->getInt($this->key(TranslationYamlToolsSettings::MACHINE_TRANSLATION_MIN_INTERVAL_MS)),
                maxRequestsPerRun: $this->settings->getInt($this->key(TranslationYamlToolsSettings::MACHINE_TRANSLATION_MAX_REQUESTS_PER_RUN)),
                overridesCacheTtl: $this->settings->getInt($this->key(TranslationYamlToolsSettings::OVERRIDES_CACHE_TTL)),
                overridesMaxLength: $this->settings->getInt($this->key(TranslationYamlToolsSettings::OVERRIDES_MAX_LENGTH)),
            );
        } catch (Throwable $e) {
            // The exception class only: a store error message is not needed and could quote a value.
            $this->logger?->warning('Translation YAML Tools settings could not be read from the instance settings ({exception_class}); using the bundle configuration.', ['exception_class' => $e::class]);

            return $fallback;
        }
    }

    private function key(string $field): string
    {
        return TranslationYamlToolsSettings::SECTION . '.' . $field;
    }

    private function string(string $field): ?string
    {
        return $this->settings->getString($this->key($field));
    }

    private function secret(string $field): ?string
    {
        return $this->settings->getSecret($this->key($field));
    }
}
