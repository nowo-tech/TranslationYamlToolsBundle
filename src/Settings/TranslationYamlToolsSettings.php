<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Settings;

use function array_filter;
use function array_keys;

/**
 * Declared settings of the bundle (REQ-RUNTIME-004 rule 5), the same list as the table in docs/CONFIGURATION.md.
 *
 * Runtime settings (`env_only` false) are served by {@see TranslationYamlToolsConfigProviderInterface} and can come
 * from the database. Env-only settings (`env_only` true) are compile-time wiring or security controls: they are read
 * from the bundle configuration when the container is built and never from the database.
 *
 * `key` is the Instance Settings field name (section {@see self::SECTION}) for runtime settings and the
 * configuration path for env-only ones; `config` is the `nowo_translation_yaml_tools` configuration path (null when
 * the value only comes from an environment variable); `env` is the environment variable the bundle reads (null when
 * the host chooses it in its YAML).
 */
final class TranslationYamlToolsSettings
{
    /** Instance Settings section name (key prefix `translation_yaml_tools.`). */
    public const SECTION = 'translation_yaml_tools';

    public const DEEPL_AUTH_KEY                           = 'deepl_auth_key';
    public const DEEPL_ENDPOINT                           = 'deepl_endpoint';
    public const GOOGLE_TRANSLATE_API_KEY                 = 'google_translate_api_key';
    public const LIBRETRANSLATE_BASE_URL                  = 'libretranslate_base_url';
    public const LIBRETRANSLATE_API_KEY                   = 'libretranslate_api_key';
    public const MACHINE_TRANSLATION_HTTP_TIMEOUT         = 'machine_translation_http_timeout';
    public const MACHINE_TRANSLATION_MIN_INTERVAL_MS      = 'machine_translation_min_interval_ms';
    public const MACHINE_TRANSLATION_MAX_REQUESTS_PER_RUN = 'machine_translation_max_requests_per_run';
    public const OVERRIDES_CACHE_TTL                      = 'overrides_cache_ttl';
    public const OVERRIDES_MAX_LENGTH                     = 'overrides_max_length';

    /**
     * Every env-style setting: type, default, secret, env_only, configuration path and environment variable.
     *
     * @var array<string, array{type: string, default: bool|float|int|list<string>|string|null, secret: bool, env_only: bool, config: string|null, env: string|null}>
     */
    public const SETTINGS = [
        self::DEEPL_AUTH_KEY                                            => ['type' => 'string', 'default' => null, 'secret' => true, 'env_only' => false, 'config' => null, 'env' => 'DEEPL_AUTH_KEY'],
        self::DEEPL_ENDPOINT                                            => ['type' => 'url', 'default' => TranslationYamlToolsConfig::DEEPL_PRO_ENDPOINT, 'secret' => false, 'env_only' => false, 'config' => 'deepl_endpoint', 'env' => null],
        self::GOOGLE_TRANSLATE_API_KEY                                  => ['type' => 'string', 'default' => null, 'secret' => true, 'env_only' => false, 'config' => null, 'env' => 'GOOGLE_TRANSLATE_API_KEY'],
        self::LIBRETRANSLATE_BASE_URL                                   => ['type' => 'url', 'default' => TranslationYamlToolsConfig::DEFAULT_LIBRETRANSLATE_BASE_URL, 'secret' => false, 'env_only' => false, 'config' => 'libretranslate_base_url', 'env' => null],
        self::LIBRETRANSLATE_API_KEY                                    => ['type' => 'string', 'default' => '', 'secret' => true, 'env_only' => false, 'config' => 'libretranslate_api_key', 'env' => null],
        self::MACHINE_TRANSLATION_HTTP_TIMEOUT                          => ['type' => 'float', 'default' => TranslationYamlToolsConfig::DEFAULT_HTTP_TIMEOUT, 'secret' => false, 'env_only' => false, 'config' => 'machine_translation_http_timeout', 'env' => null],
        self::MACHINE_TRANSLATION_MIN_INTERVAL_MS                       => ['type' => 'int', 'default' => 0, 'secret' => false, 'env_only' => false, 'config' => 'machine_translation_min_interval_ms', 'env' => null],
        self::MACHINE_TRANSLATION_MAX_REQUESTS_PER_RUN                  => ['type' => 'int', 'default' => 0, 'secret' => false, 'env_only' => false, 'config' => 'machine_translation_max_requests_per_run', 'env' => null],
        self::OVERRIDES_CACHE_TTL                                       => ['type' => 'int', 'default' => TranslationYamlToolsConfig::DEFAULT_OVERRIDES_CACHE_TTL, 'secret' => false, 'env_only' => false, 'config' => 'overrides.cache_ttl', 'env' => null],
        self::OVERRIDES_MAX_LENGTH                                      => ['type' => 'int', 'default' => TranslationYamlToolsConfig::DEFAULT_OVERRIDES_MAX_LENGTH, 'secret' => false, 'env_only' => false, 'config' => 'overrides.max_length', 'env' => null],
        'runtime_settings.source'                                       => ['type' => 'string', 'default' => 'config', 'secret' => false, 'env_only' => true, 'config' => 'runtime_settings.source', 'env' => null],
        'machine_translator'                                            => ['type' => 'string', 'default' => 'google', 'secret' => false, 'env_only' => true, 'config' => 'machine_translator', 'env' => null],
        'machine_translator_by_locale'                                  => ['type' => 'map', 'default' => [], 'secret' => false, 'env_only' => true, 'config' => 'machine_translator_by_locale', 'env' => null],
        'libretranslate_allowed_hosts'                                  => ['type' => 'list', 'default' => ['libretranslate.com'], 'secret' => false, 'env_only' => true, 'config' => 'libretranslate_allowed_hosts', 'env' => null],
        'libretranslate_allow_http'                                     => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'libretranslate_allow_http', 'env' => null],
        'libretranslate_allow_custom_port'                              => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'libretranslate_allow_custom_port', 'env' => null],
        'libretranslate_allow_private_network'                          => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'libretranslate_allow_private_network', 'env' => null],
        'missing_translation_log.enabled'                               => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'missing_translation_log.enabled', 'env' => null],
        'missing_translation_log.web_ui.enabled'                        => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'missing_translation_log.web_ui.enabled', 'env' => null],
        'missing_translation_log.web_ui.security.allow_unauthenticated' => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'missing_translation_log.web_ui.security.allow_unauthenticated', 'env' => null],
        'overrides.enabled'                                             => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'overrides.enabled', 'env' => null],
        'overrides.web_ui.enabled'                                      => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'overrides.web_ui.enabled', 'env' => null],
        'overrides.web_ui.security.allow_unauthenticated'               => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'overrides.web_ui.security.allow_unauthenticated', 'env' => null],
        'overrides.cache_pool'                                          => ['type' => 'string', 'default' => 'cache.app', 'secret' => false, 'env_only' => true, 'config' => 'overrides.cache_pool', 'env' => null],
        'doctrine.entity_manager'                                       => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'doctrine.entity_manager', 'env' => null],
    ];

    /**
     * The declared settings (same as {@see self::SETTINGS}), for a host settings screen or a generic seed.
     *
     * @return array<string, array{type: string, default: bool|float|int|list<string>|string|null, secret: bool, env_only: bool, config: string|null, env: string|null}>
     */
    public static function settings(): array
    {
        return self::SETTINGS;
    }

    /**
     * Keys served by {@see TranslationYamlToolsConfigProviderInterface} (the settings that may come from the database).
     *
     * @return list<string>
     */
    public static function runtimeKeys(): array
    {
        return array_keys(array_filter(self::SETTINGS, static fn (array $s): bool => !$s['env_only']));
    }
}
