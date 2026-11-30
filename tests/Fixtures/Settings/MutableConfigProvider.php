<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Tests\Fixtures\Settings;

use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsConfig;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsConfigProviderInterface;

/**
 * Host provider of the tests: a database-backed provider whose row the test changes between calls.
 */
final class MutableConfigProvider implements TranslationYamlToolsConfigProviderInterface
{
    public int $calls = 0;

    public function __construct(
        public TranslationYamlToolsConfig $config = new TranslationYamlToolsConfig(),
    ) {
    }

    public function current(): TranslationYamlToolsConfig
    {
        ++$this->calls;

        return $this->config;
    }
}
