<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Settings;

/**
 * Source of the env-style runtime settings of the bundle (1.20, REQ-RUNTIME-004): the DeepL / Google /
 * LibreTranslate keys and endpoints, the machine-translation timeout, pacing and run limit, and the override cache
 * TTL and text length. The full list is {@see TranslationYamlToolsSettings::SETTINGS}.
 *
 * The bundle asks the port on every use (each HTTP call, each fill-missing run, each override cache fill, each
 * override form), never once when the container is built, so a value changed in the database applies to the next
 * use without a cache clear or a worker restart. The returned {@see TranslationYamlToolsConfig} validates and clamps
 * every value itself: an implementation is never trusted.
 *
 * Default implementations: {@see ConfiguredTranslationYamlToolsConfigProvider} (bundle configuration and env, the
 * 1.19 behaviour) and, when the host sets `runtime_settings.source: instance_settings`,
 * {@see InstanceSettingsTranslationYamlToolsConfigProvider} (the `translation_yaml_tools` Instance Settings section,
 * secrets encrypted, over the bundle configuration). A host serves the settings from its own store by aliasing this
 * interface to its service. An implementation must be worker-safe: do not memoize across requests, or reset the memo
 * with `kernel.reset`.
 */
interface TranslationYamlToolsConfigProviderInterface
{
    /**
     * Effective settings for a use happening now.
     */
    public function current(): TranslationYamlToolsConfig;
}
