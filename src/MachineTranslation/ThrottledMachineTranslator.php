<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\MachineTranslation;

use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsConfigProviderInterface;

use function max;
use function microtime;
use function usleep;

/**
 * Optional pacing between machine-translation HTTP calls (rate-limit friendly).
 *
 * Since 1.20 the interval comes from {@see TranslationYamlToolsConfigProviderInterface} on every call (clamped to
 * [0, 60000] ms); `$minIntervalMs` is used only without a provider.
 */
final class ThrottledMachineTranslator implements MachineTranslatorInterface
{
    private float $lastCallAt = 0.0;

    public function __construct(
        private readonly MachineTranslatorInterface $inner,
        private readonly int $minIntervalMs = 0,
        private readonly ?TranslationYamlToolsConfigProviderInterface $config = null,
    ) {
    }

    /**
     * {@inheritdoc}
     */
    public function translate(string $text, string $sourceLocale, string $targetLocale): string
    {
        $minIntervalMs = $this->config?->current()->minIntervalMs() ?? max(0, $this->minIntervalMs);
        if ($minIntervalMs > 0) {
            $wait = ($this->lastCallAt + ($minIntervalMs / 1000.0)) - microtime(true);
            if ($wait > 0) {
                usleep((int) round($wait * 1_000_000));
            }
        }
        // Recorded on every call (also with interval 0), so a raised interval applies from the very next call.
        // @igor-ignore - Not shared worker service state.
        $this->lastCallAt = microtime(true);

        return $this->inner->translate($text, $sourceLocale, $targetLocale);
    }
}
