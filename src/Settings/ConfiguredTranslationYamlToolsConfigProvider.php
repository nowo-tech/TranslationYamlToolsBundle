<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Settings;

use SensitiveParameter;

/**
 * {@see TranslationYamlToolsConfigProviderInterface} that reads only the bundle configuration and the environment
 * (`DEEPL_AUTH_KEY`, `GOOGLE_TRANSLATE_API_KEY`): the 1.19 behaviour, and the default unless the host opts in to
 * `runtime_settings.source: instance_settings` or aliases the port to its own provider.
 *
 * The values are fixed for the process (they come from env and YAML), so the provider builds its settings once.
 * Immutable and stateless: worker-safe.
 */
final readonly class ConfiguredTranslationYamlToolsConfigProvider implements TranslationYamlToolsConfigProviderInterface
{
    private TranslationYamlToolsConfig $config;

    /**
     * @param string|null $deeplAuthKey `%env(default::DEEPL_AUTH_KEY)%` (null when the variable is unset)
     * @param string|null $googleTranslateApiKey `%env(default::GOOGLE_TRANSLATE_API_KEY)%`
     */
    public function __construct(
        #[SensitiveParameter]
        ?string $deeplAuthKey = null,
        string $deeplEndpoint = TranslationYamlToolsConfig::DEEPL_PRO_ENDPOINT,
        #[SensitiveParameter]
        ?string $googleTranslateApiKey = null,
        string $libreTranslateBaseUrl = TranslationYamlToolsConfig::DEFAULT_LIBRETRANSLATE_BASE_URL,
        #[SensitiveParameter]
        string $libreTranslateApiKey = '',
        float $httpTimeout = TranslationYamlToolsConfig::DEFAULT_HTTP_TIMEOUT,
        int $minIntervalMs = 0,
        int $maxRequestsPerRun = 0,
        int $overridesCacheTtl = TranslationYamlToolsConfig::DEFAULT_OVERRIDES_CACHE_TTL,
        int $overridesMaxLength = TranslationYamlToolsConfig::DEFAULT_OVERRIDES_MAX_LENGTH,
    ) {
        $this->config = new TranslationYamlToolsConfig(
            $deeplAuthKey,
            $deeplEndpoint,
            $googleTranslateApiKey,
            $libreTranslateBaseUrl,
            $libreTranslateApiKey,
            $httpTimeout,
            $minIntervalMs,
            $maxRequestsPerRun,
            $overridesCacheTtl,
            $overridesMaxLength,
        );
    }

    /**
     * The configured settings.
     */
    public function current(): TranslationYamlToolsConfig
    {
        return $this->config;
    }
}
