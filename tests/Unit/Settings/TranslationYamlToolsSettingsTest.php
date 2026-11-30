<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Tests\Unit\Settings;

use Nowo\InstanceSettingsBundle\Section\SettingField;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsConfig;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsSettings;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsSettingsSection;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

use function array_keys;
use function array_map;
use function array_values;
use function explode;
use function file_get_contents;
use function is_array;
use function iterator_to_array;
use function preg_match_all;
use function trim;

use const PREG_SET_ORDER;

/**
 * REQ-RUNTIME-004 rule 5: the settings are declared in code and in docs/CONFIGURATION.md, and both lists match; the
 * Instance Settings section exposes exactly the runtime keys, secrets as secret fields.
 */
#[CoversClass(TranslationYamlToolsSettings::class)]
#[CoversClass(TranslationYamlToolsSettingsSection::class)]
final class TranslationYamlToolsSettingsTest extends TestCase
{
    public function testRuntimeKeysAreTheNonEnvOnlySettings(): void
    {
        self::assertSame(TranslationYamlToolsSettings::SETTINGS, TranslationYamlToolsSettings::settings());
        self::assertSame([
            'deepl_auth_key',
            'deepl_endpoint',
            'google_translate_api_key',
            'libretranslate_base_url',
            'libretranslate_api_key',
            'machine_translation_http_timeout',
            'machine_translation_min_interval_ms',
            'machine_translation_max_requests_per_run',
            'overrides_cache_ttl',
            'overrides_max_length',
        ], TranslationYamlToolsSettings::runtimeKeys());
    }

    public function testDocsTableMatchesTheCodeList(): void
    {
        $doc = (string) file_get_contents(__DIR__ . '/../../../docs/CONFIGURATION.md');
        preg_match_all('/^\| `([a-z_.]+)` \| (\w+) \| [^|]+ \| (yes|no) \| (yes|no) \|/m', $doc, $rows, PREG_SET_ORDER);

        $documented = [];
        foreach ($rows as $row) {
            $documented[$row[1]] = ['type' => $row[2], 'secret' => $row[3] === 'yes', 'env_only' => $row[4] === 'yes'];
        }
        $declared = array_map(static fn (array $s): array => ['type' => $s['type'], 'secret' => $s['secret'], 'env_only' => $s['env_only']], TranslationYamlToolsSettings::SETTINGS);

        self::assertSame($declared, $documented);
    }

    public function testSectionExposesTheRuntimeKeys(): void
    {
        $section = new TranslationYamlToolsSettingsSection();
        /** @var list<SettingField> $fields */
        $fields = iterator_to_array($section->getFields(), false);

        self::assertSame(TranslationYamlToolsSettings::SECTION, $section->getName());
        self::assertSame('settings.label', $section->getLabel());
        self::assertSame('settings.intro', $section->getIntro());
        self::assertSame('NowoTranslationYamlToolsBundle', $section->getTranslationDomain());
        self::assertSame('tabler:language', $section->getIcon());
        self::assertSame(TranslationYamlToolsSettings::runtimeKeys(), array_map(static fn (SettingField $f): string => $f->name, $fields));
        foreach ($fields as $field) {
            self::assertSame(TranslationYamlToolsSettings::SETTINGS[$field->name]['secret'], $field->secret, $field->name);
        }
        $endpoint = $fields[1];
        self::assertSame(TranslationYamlToolsConfig::DEEPL_OFFICIAL_ENDPOINTS, array_values($endpoint->choices));
    }

    public function testEverySectionLabelIsTranslatedInEveryLocale(): void
    {
        $en = Yaml::parseFile(__DIR__ . '/../../../src/Resources/translations/NowoTranslationYamlToolsBundle.en.yaml');
        self::assertIsArray($en['settings'] ?? null);
        $keys = array_keys($en['settings']);
        foreach (['de', 'es', 'fr', 'it', 'nl', 'pt'] as $locale) {
            $other = Yaml::parseFile(__DIR__ . '/../../../src/Resources/translations/NowoTranslationYamlToolsBundle.' . $locale . '.yaml');
            self::assertTrue(is_array($other['settings'] ?? null), $locale);
            self::assertSame($keys, array_keys($other['settings']), $locale);
        }
        foreach ((new TranslationYamlToolsSettingsSection())->getFields() as $field) {
            self::assertContains(trim(explode('.', (string) $field->label, 2)[1]), $keys);
        }
    }
}
