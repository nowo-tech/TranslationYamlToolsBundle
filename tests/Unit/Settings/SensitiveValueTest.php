<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Tests\Unit\Settings;

use LogicException;
use Nowo\TranslationYamlToolsBundle\MachineTranslation\DeeplMachineTranslator;
use Nowo\TranslationYamlToolsBundle\MachineTranslation\GoogleTranslateMachineTranslator;
use Nowo\TranslationYamlToolsBundle\MachineTranslation\LibreTranslateMachineTranslator;
use Nowo\TranslationYamlToolsBundle\MachineTranslation\MachineTranslationLocaleMapper;
use Nowo\TranslationYamlToolsBundle\Settings\ConfiguredTranslationYamlToolsConfigProvider;
use Nowo\TranslationYamlToolsBundle\Settings\SensitiveValue;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsConfig;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\CliDumper;

use function json_encode;
use function print_r;
use function serialize;
use function var_export;

use const JSON_THROW_ON_ERROR;

/**
 * Audit ZFK-L2: keys never show in Symfony VarDumper output (`dump()`, `dd()`, the profiler's VarCloner), nor in
 * print_r / var_export / (array) / JSON.
 */
#[CoversClass(SensitiveValue::class)]
final class SensitiveValueTest extends TestCase
{
    private const SECRET = 'FIXTURE-DEEPL-SECRET-123';

    public function testRevealAndRedactedViews(): void
    {
        $value = new SensitiveValue(self::SECRET);

        self::assertSame(self::SECRET, $value->reveal());
        self::assertSame('"[redacted]"', json_encode($value, JSON_THROW_ON_ERROR));
        self::assertSame(['value' => '[redacted]'], $value->__debugInfo());
        self::assertStringNotContainsString(self::SECRET, print_r($value, true) . var_export($value, true) . print_r((array) $value, true));
        self::assertSame(self::SECRET, (clone $value)->reveal());
    }

    public function testSerializationIsRefused(): void
    {
        $this->expectException(LogicException::class);
        serialize(new SensitiveValue(self::SECRET));
    }

    public function testVarDumperNeverShowsAKey(): void
    {
        $mapper  = new MachineTranslationLocaleMapper([]);
        $objects = [
            new TranslationYamlToolsConfig(deeplAuthKey: self::SECRET, googleTranslateApiKey: 'FIXTURE-GOOGLE-KEY', libreTranslateApiKey: 'FIXTURE-LT-KEY'),
            new ConfiguredTranslationYamlToolsConfigProvider(self::SECRET, googleTranslateApiKey: 'FIXTURE-GOOGLE-KEY', libreTranslateApiKey: 'FIXTURE-LT-KEY'),
            new DeeplMachineTranslator(new MockHttpClient(), self::SECRET, TranslationYamlToolsConfig::DEEPL_PRO_ENDPOINT, $mapper),
            new GoogleTranslateMachineTranslator(new MockHttpClient(), 'FIXTURE-GOOGLE-KEY', $mapper),
            new LibreTranslateMachineTranslator(new MockHttpClient(), 'https://libretranslate.com', 'FIXTURE-LT-KEY', $mapper),
        ];

        foreach ($objects as $object) {
            $dump = (new CliDumper())->dump((new VarCloner())->cloneVar($object), true);
            self::assertIsString($dump);
            foreach ([self::SECRET, 'FIXTURE-GOOGLE-KEY', 'FIXTURE-LT-KEY'] as $secret) {
                self::assertStringNotContainsString($secret, $dump, $object::class);
            }
        }
    }
}
