<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Tests\Unit\DependencyInjection;

use Nowo\InstanceSettingsBundle\NowoInstanceSettingsBundle;
use Nowo\TranslationYamlToolsBundle\DependencyInjection\NowoTranslationYamlToolsExtension;
use Nowo\TranslationYamlToolsBundle\MachineTranslation\DeeplMachineTranslator;
use Nowo\TranslationYamlToolsBundle\MachineTranslation\LibreTranslateMachineTranslator;
use Nowo\TranslationYamlToolsBundle\Settings\ConfiguredTranslationYamlToolsConfigProvider;
use Nowo\TranslationYamlToolsBundle\Settings\InstanceSettingsTranslationYamlToolsConfigProvider;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsConfigProviderInterface;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsSettingsSection;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpClient\NoPrivateNetworkHttpClient;

/**
 * REQ-RUNTIME-004 rules 2 and 4: the configured provider is the default (no BC change); Instance Settings only on
 * opt-in and only with the bundle installed; the port is an alias a host can replace.
 */
#[CoversClass(NowoTranslationYamlToolsExtension::class)]
final class RuntimeSettingsExtensionTest extends TestCase
{
    public function testDefaultIsTheConfiguredProviderFedByEnvWithoutCompileTimeDecisions(): void
    {
        $container = $this->load([]);

        self::assertSame(ConfiguredTranslationYamlToolsConfigProvider::class, (string) $container->getAlias(TranslationYamlToolsConfigProviderInterface::class));
        self::assertTrue($container->getAlias(TranslationYamlToolsConfigProviderInterface::class)->isPublic());
        $arguments = $container->getDefinition(ConfiguredTranslationYamlToolsConfigProvider::class)->getArguments();
        self::assertSame('%env(default::DEEPL_AUTH_KEY)%', $arguments['$deeplAuthKey']);
        self::assertSame('%env(default::GOOGLE_TRANSLATE_API_KEY)%', $arguments['$googleTranslateApiKey']);
        self::assertSame('%nowo_translation_yaml_tools.overrides.max_length%', $arguments['$overridesMaxLength']);
        self::assertFalse($container->hasDefinition(TranslationYamlToolsSettingsSection::class));

        $deepl = $container->getDefinition(DeeplMachineTranslator::class)->getArguments();
        self::assertSame('', $deepl['$authKey'], 'The key is no longer a constructor argument fixed at build.');
        self::assertEquals(new Reference(TranslationYamlToolsConfigProviderInterface::class), $deepl['$config']);
    }

    public function testLibreTranslateGoesThroughNoPrivateNetworkClientByDefault(): void
    {
        $container = $this->load([]);

        self::assertSame(NoPrivateNetworkHttpClient::class, $container->getDefinition('nowo_translation_yaml_tools.libretranslate.http_client')->getClass());
        $translator = $container->getDefinition(LibreTranslateMachineTranslator::class);
        self::assertEquals(new Reference('nowo_translation_yaml_tools.libretranslate.http_client'), $translator->getArgument('$untrustedHttpClient'));
        self::assertArrayNotHasKey('$httpClient', $translator->getArguments(), 'The configured URL keeps the plain (autowired) client.');
        self::assertFalse($container->getParameter('nowo_translation_yaml_tools.libretranslate_allow_custom_port'));
    }

    public function testPrivateNetworkAndCustomPortSwitches(): void
    {
        $container = $this->load([
            'libretranslate_base_url'              => 'http://libretranslate:5000',
            'libretranslate_allowed_hosts'         => ['libretranslate'],
            'libretranslate_allow_http'            => true,
            'libretranslate_allow_custom_port'     => true,
            'libretranslate_allow_private_network' => true,
        ]);

        self::assertFalse($container->hasDefinition('nowo_translation_yaml_tools.libretranslate.http_client'));
        self::assertTrue($container->getParameter('nowo_translation_yaml_tools.libretranslate_allow_custom_port'));
    }

    public function testAConfiguredSelfHostedUrlCompilesWithoutTheNewSwitches(): void
    {
        // Audit ZFK-v-L2: a 1.19 host with a self-hosted LibreTranslate keeps working without the new switches.
        $container = $this->load([
            'libretranslate_base_url'      => 'http://libretranslate:5000',
            'libretranslate_allowed_hosts' => ['libretranslate'],
            'libretranslate_allow_http'    => true,
        ]);

        self::assertSame('http://libretranslate:5000', $container->getParameter('nowo_translation_yaml_tools.libretranslate_base_url'));
    }

    public function testInstanceSettingsSourceNeedsTheBundle(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('NowoInstanceSettingsBundle is not registered');
        $this->load(['runtime_settings' => ['source' => 'instance_settings']]);
    }

    public function testInstanceSettingsSourceRegistersTheProviderAndTheSection(): void
    {
        $container = $this->load(['runtime_settings' => ['source' => 'instance_settings']], ['NowoInstanceSettingsBundle' => NowoInstanceSettingsBundle::class]);

        self::assertSame(InstanceSettingsTranslationYamlToolsConfigProvider::class, (string) $container->getAlias(TranslationYamlToolsConfigProviderInterface::class));
        $arguments = $container->getDefinition(InstanceSettingsTranslationYamlToolsConfigProvider::class)->getArguments();
        self::assertEquals(new Reference(ConfiguredTranslationYamlToolsConfigProvider::class), $arguments[1]);
        self::assertTrue($container->getDefinition(TranslationYamlToolsSettingsSection::class)->hasTag('nowo_instance_settings.section'));
    }

    public function testInstanceSettingsBundleAloneIsNotAnOptIn(): void
    {
        $container = $this->load([], ['NowoInstanceSettingsBundle' => NowoInstanceSettingsBundle::class]);

        self::assertSame(ConfiguredTranslationYamlToolsConfigProvider::class, (string) $container->getAlias(TranslationYamlToolsConfigProviderInterface::class));
    }

    public function testUnknownSourceIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->load(['runtime_settings' => ['source' => 'database']]);
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, class-string> $bundles
     */
    private function load(array $config, array $bundles = []): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', $bundles);
        (new NowoTranslationYamlToolsExtension())->load([$config], $container);

        return $container;
    }
}
