<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Tests\Kernel;

use Nowo\TranslationYamlToolsBundle\NowoTranslationYamlToolsBundle;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsConfigProviderInterface;
use Nowo\TranslationYamlToolsBundle\Tests\Fixtures\Settings\MutableConfigProvider;
use Nowo\TranslationYamlToolsBundle\Tests\Fixtures\Settings\RecordingHttpClient;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Contracts\HttpClient\HttpClientInterface;

use function sys_get_temp_dir;

/**
 * REQ-RUNTIME-004 kernel: DeepL backend, a recording fake HTTP client (no real API call), and optionally a host
 * provider aliased over the settings port (`$hostOverride`), as a host with its own database-backed provider would.
 */
final class RuntimeSettingsTestKernel extends Kernel
{
    use MicroKernelTrait;

    public function __construct(private readonly bool $hostOverride)
    {
        parent::__construct('test', true);
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new NowoTranslationYamlToolsBundle();
    }

    public function getProjectDir(): string
    {
        return __DIR__ . '/../Fixtures/app';
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir() . '/tyt-runtime-settings/' . ($this->hostOverride ? 'host' : 'default') . '/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir() . '/tyt-runtime-settings/log';
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret'                => 'runtime-settings-test',
            'test'                  => true,
            'http_method_override'  => false,
            'handle_all_throwables' => true,
        ]);
        $container->extension('nowo_translation_yaml_tools', [
            'machine_translator' => 'deepl',
            'deepl_endpoint'     => 'https://deepl-mock.test/v2/translate',
        ]);

        $services = $container->services();
        $services->set(RecordingHttpClient::class)->public();
        $services->alias(HttpClientInterface::class, RecordingHttpClient::class);
        if ($this->hostOverride) {
            $services->set(MutableConfigProvider::class)->public();
            // REQ-RUNTIME-004 rule 4: the host overrides the port by alias, nothing else.
            $services->alias(TranslationYamlToolsConfigProviderInterface::class, MutableConfigProvider::class)->public();
        }
    }
}
