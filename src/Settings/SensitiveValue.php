<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Settings;

use JsonSerializable;
use LogicException;
use SensitiveParameter;
use SensitiveParameterValue;

use function is_string;

/**
 * Holds one secret (an API key) without exposing it to dumps (1.20, REQ-RUNTIME-004 rule 7, audit ZFK-L2).
 *
 * The value sits in PHP's {@see SensitiveParameterValue}, which `var_dump()`, `print_r()`, `var_export()`, `(array)`
 * casts and Symfony VarDumper (`dump()`, `dd()`) never show when they dump the bundle's objects (Symfony's HTTP client
 * profiler panel still records outgoing requests in dev); `json_encode()` gives `[redacted]` and
 * serialization is refused. Immutable, no static state (worker-safe). Read it with {@see self::reveal()} only where
 * the secret is sent.
 */
final readonly class SensitiveValue implements JsonSerializable
{
    private const REDACTED = '[redacted]';

    private SensitiveParameterValue $value;

    public function __construct(#[SensitiveParameter] string $value)
    {
        $this->value = new SensitiveParameterValue($value);
    }

    /**
     * The secret in clear text.
     */
    public function reveal(): string
    {
        $value = $this->value->getValue();

        return is_string($value) ? $value : '';
    }

    /**
     * Dump view: redacted.
     *
     * @return array{value: string}
     */
    public function __debugInfo(): array
    {
        return ['value' => self::REDACTED];
    }

    /**
     * JSON view: redacted.
     */
    public function jsonSerialize(): string
    {
        return self::REDACTED;
    }

    /**
     * Refused: a serialized copy would hold the secret.
     *
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
        throw new LogicException(self::class . ' holds a secret and cannot be serialized.');
    }
}
