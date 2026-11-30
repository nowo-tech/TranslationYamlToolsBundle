<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Settings;

use Nowo\InstanceSettingsBundle\Section\AbstractSettingsSection;
use Nowo\InstanceSettingsBundle\Section\SettingField;
use Symfony\Component\Validator\Constraints\Range;

/**
 * The `translation_yaml_tools` Instance Settings section (1.20, REQ-RUNTIME-004): the runtime settings of
 * {@see TranslationYamlToolsSettings} that may come from the database. Registered only with
 * `runtime_settings.source: instance_settings`. Keys are encrypted secrets; every field left empty falls back to the
 * bundle configuration / env ({@see InstanceSettingsTranslationYamlToolsConfigProvider}). The DeepL endpoint is a
 * choice of the official URLs (Pro / Free plan).
 */
final class TranslationYamlToolsSettingsSection extends AbstractSettingsSection
{
    public const TRANSLATION_DOMAIN = 'NowoTranslationYamlToolsBundle';

    /**
     * `translation_yaml_tools`.
     */
    public function getName(): string
    {
        return TranslationYamlToolsSettings::SECTION;
    }

    /**
     * Section title key.
     */
    public function getLabel(): string
    {
        return 'settings.label';
    }

    /**
     * `NowoTranslationYamlToolsBundle`.
     */
    public function getTranslationDomain(): string
    {
        return self::TRANSLATION_DOMAIN;
    }

    /**
     * Intro key.
     */
    public function getIntro(): string
    {
        return 'settings.intro';
    }

    /**
     * `tabler:language`.
     */
    public function getIcon(): string
    {
        return 'tabler:language';
    }

    /**
     * Fields in form order; numeric ranges match the clamps of {@see TranslationYamlToolsConfig}.
     *
     * @return iterable<SettingField>
     */
    public function getFields(): iterable
    {
        yield SettingField::secret(TranslationYamlToolsSettings::DEEPL_AUTH_KEY, 'settings.deepl_auth_key', 'settings.secret_help');
        yield SettingField::choice(TranslationYamlToolsSettings::DEEPL_ENDPOINT, [
            'settings.deepl_endpoint_pro'  => TranslationYamlToolsConfig::DEEPL_PRO_ENDPOINT,
            'settings.deepl_endpoint_free' => TranslationYamlToolsConfig::DEEPL_FREE_ENDPOINT,
        ], null, 'settings.deepl_endpoint', 'settings.deepl_endpoint_help');
        yield SettingField::secret(TranslationYamlToolsSettings::GOOGLE_TRANSLATE_API_KEY, 'settings.google_translate_api_key', 'settings.secret_help');
        yield SettingField::url(TranslationYamlToolsSettings::LIBRETRANSLATE_BASE_URL, null, 'settings.libretranslate_base_url', 'settings.libretranslate_base_url_help');
        yield SettingField::secret(TranslationYamlToolsSettings::LIBRETRANSLATE_API_KEY, 'settings.libretranslate_api_key', 'settings.libretranslate_api_key_help');
        yield SettingField::float(TranslationYamlToolsSettings::MACHINE_TRANSLATION_HTTP_TIMEOUT, null, 'settings.machine_translation_http_timeout', constraints: [new Range(min: TranslationYamlToolsConfig::MIN_HTTP_TIMEOUT, max: TranslationYamlToolsConfig::MAX_HTTP_TIMEOUT)]);
        yield SettingField::int(TranslationYamlToolsSettings::MACHINE_TRANSLATION_MIN_INTERVAL_MS, null, 'settings.machine_translation_min_interval_ms', constraints: [new Range(min: 0, max: TranslationYamlToolsConfig::MAX_MIN_INTERVAL_MS)]);
        yield SettingField::int(TranslationYamlToolsSettings::MACHINE_TRANSLATION_MAX_REQUESTS_PER_RUN, null, 'settings.machine_translation_max_requests_per_run', 'settings.machine_translation_max_requests_per_run_help', constraints: [new Range(min: 0, max: TranslationYamlToolsConfig::MAX_REQUESTS_PER_RUN)]);
        yield SettingField::int(TranslationYamlToolsSettings::OVERRIDES_CACHE_TTL, null, 'settings.overrides_cache_ttl', constraints: [new Range(min: 0, max: TranslationYamlToolsConfig::MAX_OVERRIDES_CACHE_TTL)]);
        yield SettingField::int(TranslationYamlToolsSettings::OVERRIDES_MAX_LENGTH, null, 'settings.overrides_max_length', constraints: [new Range(min: 1, max: TranslationYamlToolsConfig::MAX_OVERRIDES_MAX_LENGTH)]);
    }
}
