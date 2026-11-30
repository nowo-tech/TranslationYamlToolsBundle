<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Tests\Unit\Settings;

use Nowo\TranslationYamlToolsBundle\Settings\ConfiguredTranslationYamlToolsConfigProvider;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsConfig;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

use function print_r;

/**
 * The default provider (no opt-in) serves the bundle configuration and env, as in 1.19.
 */
#[CoversClass(ConfiguredTranslationYamlToolsConfigProvider::class)]
final class ConfiguredTranslationYamlToolsConfigProviderTest extends TestCase
{
    public function testDefaultsWithoutEnv(): void
    {
        $config = (new ConfiguredTranslationYamlToolsConfigProvider())->current();

        self::assertSame('', $config->deeplAuthKey());
        self::assertSame(TranslationYamlToolsConfig::DEEPL_PRO_ENDPOINT, $config->deeplEndpoint());
        self::assertSame(3600, $config->overridesCacheTtl());
    }

    public function testServesTheConfiguredValues(): void
    {
        $provider = new ConfiguredTranslationYamlToolsConfigProvider('fake-deepl', TranslationYamlToolsConfig::DEEPL_FREE_ENDPOINT, 'fake-google', 'https://lt.example', 'fake-lt', 12.5, 250, 40, 60, 900);
        $config   = $provider->current();

        self::assertSame('fake-deepl', $config->deeplAuthKey());
        self::assertSame(TranslationYamlToolsConfig::DEEPL_FREE_ENDPOINT, $config->deeplEndpoint());
        self::assertSame('fake-google', $config->googleTranslateApiKey());
        self::assertSame('https://lt.example', $config->libreTranslateBaseUrl());
        self::assertSame('fake-lt', $config->libreTranslateApiKey());
        self::assertSame(12.5, $config->httpTimeout());
        self::assertSame(250, $config->minIntervalMs());
        self::assertSame(40, $config->maxRequestsPerRun());
        self::assertSame(60, $config->overridesCacheTtl());
        self::assertSame(900, $config->overridesMaxLength());
        self::assertSame($config, $provider->current(), 'Stateless: the same immutable settings on every call.');
        self::assertStringNotContainsString('fake-deepl', print_r($provider, true));
    }
}
