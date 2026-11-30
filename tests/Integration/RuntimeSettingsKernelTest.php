<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Tests\Integration;

use Nowo\TranslationYamlToolsBundle\MachineTranslation\MachineTranslatorInterface;
use Nowo\TranslationYamlToolsBundle\Settings\ConfiguredTranslationYamlToolsConfigProvider;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsConfig;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsConfigProviderInterface;
use Nowo\TranslationYamlToolsBundle\Tests\Fixtures\Settings\MutableConfigProvider;
use Nowo\TranslationYamlToolsBundle\Tests\Fixtures\Settings\RecordingHttpClient;
use Nowo\TranslationYamlToolsBundle\Tests\Kernel\RuntimeSettingsTestKernel;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * REQ-RUNTIME-004 on a booted kernel: host alias override, a runtime change seen without a container rebuild, the
 * same service instances across worker iterations (services_resetter between them), and fail closed by default when
 * no DeepL key is configured (phpunit.xml.dist sets DEEPL_AUTH_KEY to '').
 */
#[CoversNothing]
final class RuntimeSettingsKernelTest extends TestCase
{
    private const KEY_A = 'fake-host-key-aaaa:fx';
    private const KEY_B = 'fake-host-key-bbbb:fx';

    public function testHostAliasOverrideAndRuntimeChangeAcrossWorkerIterations(): void
    {
        $kernel = new RuntimeSettingsTestKernel(true);
        $kernel->boot();
        $container = $this->testContainer($kernel->getContainer());

        $provider = $container->get(TranslationYamlToolsConfigProviderInterface::class);
        self::assertInstanceOf(MutableConfigProvider::class, $provider, 'The host alias wins over the bundle default.');
        $http = $container->get(RecordingHttpClient::class);
        self::assertInstanceOf(RecordingHttpClient::class, $http);
        $translator = $container->get(MachineTranslatorInterface::class);
        self::assertInstanceOf(MachineTranslatorInterface::class, $translator);

        $provider->config = new TranslationYamlToolsConfig(deeplAuthKey: self::KEY_A, deeplEndpoint: TranslationYamlToolsConfig::DEEPL_FREE_ENDPOINT);
        self::assertSame('Hola', $translator->translate('Hello', 'en', 'es'));

        // Worker iteration boundary: kernel.reset, same container, same services.
        $resetter = $container->get('services_resetter');
        self::assertInstanceOf(ResetInterface::class, $resetter);
        $resetter->reset();

        // "Saved in the database" by an admin: no cache clear, no rebuild, no restart.
        $provider->config = new TranslationYamlToolsConfig(deeplAuthKey: self::KEY_B);
        self::assertSame($translator, $container->get(MachineTranslatorInterface::class));
        self::assertSame('Hola', $translator->translate('Hello again', 'en', 'es'));

        self::assertCount(2, $http->requests);
        self::assertSame(TranslationYamlToolsConfig::DEEPL_FREE_ENDPOINT, $http->requests[0]['url']);
        self::assertStringContainsString(self::KEY_A, (string) $http->authorization(0));
        self::assertSame(TranslationYamlToolsConfig::DEEPL_PRO_ENDPOINT, $http->requests[1]['url']);
        self::assertStringContainsString(self::KEY_B, (string) $http->authorization(1));
        self::assertGreaterThanOrEqual(2, $provider->calls);

        // An invalid value from the host provider is refused by the bundle: no request.
        $provider->config = new TranslationYamlToolsConfig(deeplAuthKey: "x\ny");
        try {
            $translator->translate('Hello', 'en', 'es');
            self::fail('An invalid key must fail closed.');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('DeepL API key is invalid', $e->getMessage());
        }
        self::assertCount(2, $http->requests);

        $kernel->shutdown();
    }

    public function testDefaultProviderFailsClosedWithoutAKey(): void
    {
        $kernel = new RuntimeSettingsTestKernel(false);
        $kernel->boot();
        $container = $this->testContainer($kernel->getContainer());

        self::assertInstanceOf(ConfiguredTranslationYamlToolsConfigProvider::class, $container->get(TranslationYamlToolsConfigProviderInterface::class));
        $http       = $container->get(RecordingHttpClient::class);
        $translator = $container->get(MachineTranslatorInterface::class);
        self::assertInstanceOf(RecordingHttpClient::class, $http);
        self::assertInstanceOf(MachineTranslatorInterface::class, $translator);

        try {
            $translator->translate('Hello', 'en', 'es');
            self::fail('No key: the request must not be sent.');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('DeepL API key is empty', $e->getMessage());
        }
        self::assertSame([], $http->requests);

        $kernel->shutdown();
    }

    private function testContainer(ContainerInterface $container): ContainerInterface
    {
        $test = $container->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $test);

        return $test;
    }
}
