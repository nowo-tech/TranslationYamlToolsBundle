<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Tests\Unit\Settings;

use Nowo\TranslationYamlToolsBundle\Settings\ConfiguredTranslationYamlToolsConfigProvider;
use Nowo\TranslationYamlToolsBundle\Settings\InstanceSettingsTranslationYamlToolsConfigProvider;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsConfig;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsSettings;
use Nowo\TranslationYamlToolsBundle\Tests\Fixtures\Settings\InMemoryInstanceSettings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Stringable;

use function json_encode;

use const JSON_THROW_ON_ERROR;

/**
 * REQ-RUNTIME-004 rules 2, 3, 6, 7: Instance Settings first (secrets from the encrypted store), the bundle
 * configuration for every empty field, read on every call, official DeepL hosts only from the database.
 */
#[CoversClass(InstanceSettingsTranslationYamlToolsConfigProvider::class)]
final class InstanceSettingsTranslationYamlToolsConfigProviderTest extends TestCase
{
    private InMemoryInstanceSettings $settings;

    protected function setUp(): void
    {
        $this->settings = new InMemoryInstanceSettings();
    }

    public function testEmptyStoreKeepsTheBundleConfiguration(): void
    {
        $config = $this->provider()->current();

        self::assertSame('env-deepl-key', $config->deeplAuthKey());
        self::assertSame('http://deepl-mock.test/v2/translate', $config->deeplEndpoint());
        self::assertSame(10.0, $config->httpTimeout());
        self::assertSame(777, $config->overridesMaxLength());
    }

    public function testStoredValuesWinAndAreClamped(): void
    {
        $this->set(TranslationYamlToolsSettings::DEEPL_AUTH_KEY, 'db-deepl-key', true);
        $this->set(TranslationYamlToolsSettings::GOOGLE_TRANSLATE_API_KEY, 'db-google-key', true);
        $this->set(TranslationYamlToolsSettings::LIBRETRANSLATE_API_KEY, 'db-lt-key', true);
        $this->set(TranslationYamlToolsSettings::DEEPL_ENDPOINT, TranslationYamlToolsConfig::DEEPL_FREE_ENDPOINT);
        $this->set(TranslationYamlToolsSettings::LIBRETRANSLATE_BASE_URL, 'https://lt.example');
        $this->set(TranslationYamlToolsSettings::MACHINE_TRANSLATION_HTTP_TIMEOUT, 5000.0);
        $this->set(TranslationYamlToolsSettings::MACHINE_TRANSLATION_MIN_INTERVAL_MS, 100);
        $this->set(TranslationYamlToolsSettings::MACHINE_TRANSLATION_MAX_REQUESTS_PER_RUN, -3);
        $this->set(TranslationYamlToolsSettings::OVERRIDES_CACHE_TTL, 30);
        $this->set(TranslationYamlToolsSettings::OVERRIDES_MAX_LENGTH, 12);

        $config = $this->provider()->current();

        self::assertSame('db-deepl-key', $config->deeplAuthKey());
        self::assertSame('db-google-key', $config->googleTranslateApiKey());
        self::assertSame('db-lt-key', $config->libreTranslateApiKey());
        self::assertSame(TranslationYamlToolsConfig::DEEPL_FREE_ENDPOINT, $config->deeplEndpoint());
        self::assertSame('https://lt.example', $config->libreTranslateBaseUrl());
        self::assertSame(300.0, $config->httpTimeout());
        self::assertSame(100, $config->minIntervalMs());
        self::assertSame(0, $config->maxRequestsPerRun());
        self::assertSame(30, $config->overridesCacheTtl());
        self::assertSame(12, $config->overridesMaxLength());
    }

    public function testADatabaseEndpointOutsideTheOfficialDeeplHostsIsIgnoredWithAWarning(): void
    {
        $this->set(TranslationYamlToolsSettings::DEEPL_ENDPOINT, 'https://attacker.example/v2/translate');
        $logger = $this->logger();

        $config = (new InstanceSettingsTranslationYamlToolsConfigProvider($this->settings, $this->fallback(), $logger))->current();

        self::assertSame('http://deepl-mock.test/v2/translate', $config->deeplEndpoint());
        self::assertCount(1, $logger->lines);
        self::assertStringContainsString('warning', $logger->lines[0]);
        self::assertStringContainsString('not an official DeepL URL', $logger->lines[0]);
        self::assertStringNotContainsString('attacker.example', $logger->lines[0]);
    }

    public function testInvalidStoredKeyFailsClosed(): void
    {
        $this->set(TranslationYamlToolsSettings::DEEPL_AUTH_KEY, "db key\r\nX-Injected: 1", true);

        self::assertSame(TranslationYamlToolsConfig::SECRET_INVALID, $this->provider()->current()->secretProblem(TranslationYamlToolsSettings::DEEPL_AUTH_KEY));
    }

    public function testARuntimeChangeIsSeenOnTheNextCallWithoutARebuild(): void
    {
        $provider = $this->provider();
        self::assertSame('env-deepl-key', $provider->current()->deeplAuthKey());

        $this->set(TranslationYamlToolsSettings::DEEPL_AUTH_KEY, 'rotated-key', true);
        self::assertSame('rotated-key', $provider->current()->deeplAuthKey());

        unset($this->settings->secrets[TranslationYamlToolsSettings::SECTION . '.' . TranslationYamlToolsSettings::DEEPL_AUTH_KEY]);
        self::assertSame('env-deepl-key', $provider->current()->deeplAuthKey(), 'Clearing the stored key falls back to the env key.');
    }

    public function testUnreadableStoreFallsBackAndLogsNoValue(): void
    {
        $logger                  = $this->logger();
        $this->settings->failing = true;

        $config = (new InstanceSettingsTranslationYamlToolsConfigProvider($this->settings, $this->fallback(), $logger))->current();

        self::assertSame('env-deepl-key', $config->deeplAuthKey());
        self::assertCount(1, $logger->lines);
        self::assertStringContainsString('warning', $logger->lines[0]);
        self::assertStringNotContainsString('secret-db-value', $logger->lines[0]);
        self::assertStringNotContainsString('env-deepl-key', $logger->lines[0]);
    }

    /**
     * @return AbstractLogger&object{lines: list<string>}
     */
    private function logger(): AbstractLogger
    {
        return new class extends AbstractLogger {
            /** @var list<string> */
            public array $lines = [];

            public function log($level, string|Stringable $message, array $context = []): void
            {
                $this->lines[] = $level . ' ' . $message . ' ' . json_encode($context, JSON_THROW_ON_ERROR);
            }
        };
    }

    private function provider(): InstanceSettingsTranslationYamlToolsConfigProvider
    {
        return new InstanceSettingsTranslationYamlToolsConfigProvider($this->settings, $this->fallback());
    }

    private function fallback(): ConfiguredTranslationYamlToolsConfigProvider
    {
        return new ConfiguredTranslationYamlToolsConfigProvider(deeplAuthKey: 'env-deepl-key', deeplEndpoint: 'http://deepl-mock.test/v2/translate', httpTimeout: 10.0, overridesMaxLength: 777);
    }

    private function set(string $field, float|int|string $value, bool $secret = false): void
    {
        $key = TranslationYamlToolsSettings::SECTION . '.' . $field;
        if ($secret) {
            $this->settings->secrets[$key] = (string) $value;

            return;
        }
        $this->settings->values[$key] = $value;
    }
}
