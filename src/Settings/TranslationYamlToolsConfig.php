<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Settings;

use JsonSerializable;
use LogicException;
use Nowo\TranslationYamlToolsBundle\MachineTranslation\LibreTranslateBaseUrlGuard;
use SensitiveParameter;

use function array_key_exists;
use function array_unique;
use function array_values;
use function in_array;
use function is_finite;
use function is_string;
use function json_encode;
use function max;
use function min;
use function parse_url;
use function preg_match;
use function rawurlencode;
use function str_replace;
use function strtolower;
use function strtr;
use function substr;
use function trim;
use function urlencode;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * Effective runtime settings returned by {@see TranslationYamlToolsConfigProviderInterface} (1.20, REQ-RUNTIME-004).
 *
 * The bundle validates and clamps here every value it receives from a provider (rule 8, a provider is never
 * trusted): numbers are clamped to their documented range (a non-finite float falls back to the default), URLs must
 * be absolute http(s) URLs without credentials, and an API key must be 1 to {@see self::SECRET_MAX_LENGTH} printable
 * characters without spaces. An invalid key is never used: the translator refuses to send the request
 * ({@see self::secretProblem()}).
 *
 * Secrets never leave the object by accident: each one is held in a {@see SensitiveValue} (no dumpable property), so
 * dumps of the bundle's objects (`var_dump()` / `print_r()` / Symfony VarDumper `dump()`), and `json_encode()` / log context
 * normalizers ({@see self::jsonSerialize()}) never show them, and serialization is refused. Read them with the dedicated getters only.
 */
final readonly class TranslationYamlToolsConfig implements JsonSerializable
{
    public const DEEPL_PRO_ENDPOINT  = 'https://api.deepl.com/v2/translate';
    public const DEEPL_FREE_ENDPOINT = 'https://api-free.deepl.com/v2/translate';

    /** Official DeepL endpoints: the only values a database source may select ({@see InstanceSettingsTranslationYamlToolsConfigProvider}). */
    public const DEEPL_OFFICIAL_ENDPOINTS = [self::DEEPL_PRO_ENDPOINT, self::DEEPL_FREE_ENDPOINT];

    public const DEFAULT_LIBRETRANSLATE_BASE_URL = 'https://libretranslate.com';

    public const DEFAULT_HTTP_TIMEOUT = 30.0;
    public const MIN_HTTP_TIMEOUT     = 1.0;
    public const MAX_HTTP_TIMEOUT     = 300.0;

    public const MAX_MIN_INTERVAL_MS = 60_000;

    public const MAX_REQUESTS_PER_RUN = 1_000_000;

    public const DEFAULT_OVERRIDES_CACHE_TTL = 3600;
    public const MAX_OVERRIDES_CACHE_TTL     = 31_536_000;

    public const DEFAULT_OVERRIDES_MAX_LENGTH = 5000;
    public const MAX_OVERRIDES_MAX_LENGTH     = 1_000_000;

    public const SECRET_MAX_LENGTH = 512;

    /** {@see self::secretProblem()}: no key is configured. */
    public const SECRET_MISSING = 'missing';

    /** {@see self::secretProblem()}: a key is configured but malformed (spaces, control characters, too long). */
    public const SECRET_INVALID = 'invalid';

    private const REDACTED = '[redacted]';

    /** Characters Symfony HttpClient decodes back after RFC 3986 query encoding. */
    private const SYMFONY_QUERY_DECODE = [
        '%21' => '!', '%24' => '$', '%28' => '(', '%29' => ')', '%2A' => '*', '%2F' => '/',
        '%3A' => ':', '%3B' => ';', '%40' => '@', '%5B' => '[', '%5D' => ']',
    ];

    private const SECRET_PATTERN = '/^[\x21-\x7E]{1,512}$/D';

    private ?SensitiveValue $deeplAuthKey;

    private string $deeplEndpoint;

    private ?SensitiveValue $googleTranslateApiKey;

    private string $libreTranslateBaseUrl;

    private ?SensitiveValue $libreTranslateApiKey;

    private float $httpTimeout;

    private int $minIntervalMs;

    private int $maxRequestsPerRun;

    private int $overridesCacheTtl;

    private int $overridesMaxLength;

    /**
     * Null (or a blank string) means "not set": the documented default applies, or the key is missing.
     */
    public function __construct(
        #[SensitiveParameter]
        ?string $deeplAuthKey = null,
        ?string $deeplEndpoint = null,
        #[SensitiveParameter]
        ?string $googleTranslateApiKey = null,
        ?string $libreTranslateBaseUrl = null,
        #[SensitiveParameter]
        ?string $libreTranslateApiKey = null,
        float|int|null $httpTimeout = null,
        ?int $minIntervalMs = null,
        ?int $maxRequestsPerRun = null,
        ?int $overridesCacheTtl = null,
        ?int $overridesMaxLength = null,
    ) {
        $this->deeplAuthKey          = $this->box($deeplAuthKey);
        $this->deeplEndpoint         = $this->blankToNull($deeplEndpoint) ?? self::DEEPL_PRO_ENDPOINT;
        $this->googleTranslateApiKey = $this->box($googleTranslateApiKey);
        $this->libreTranslateBaseUrl = $this->blankToNull($libreTranslateBaseUrl) ?? self::DEFAULT_LIBRETRANSLATE_BASE_URL;
        $this->libreTranslateApiKey  = $this->box($libreTranslateApiKey);
        $this->httpTimeout           = $httpTimeout === null || !is_finite((float) $httpTimeout)
            ? self::DEFAULT_HTTP_TIMEOUT
            : min(self::MAX_HTTP_TIMEOUT, max(self::MIN_HTTP_TIMEOUT, (float) $httpTimeout));
        $this->minIntervalMs      = $this->clamp($minIntervalMs, 0, 0, self::MAX_MIN_INTERVAL_MS);
        $this->maxRequestsPerRun  = $this->clamp($maxRequestsPerRun, 0, 0, self::MAX_REQUESTS_PER_RUN);
        $this->overridesCacheTtl  = $this->clamp($overridesCacheTtl, self::DEFAULT_OVERRIDES_CACHE_TTL, 0, self::MAX_OVERRIDES_CACHE_TTL);
        $this->overridesMaxLength = $this->clamp($overridesMaxLength, self::DEFAULT_OVERRIDES_MAX_LENGTH, 1, self::MAX_OVERRIDES_MAX_LENGTH);
    }

    /**
     * A copy where every non-null argument replaces the current value (validated again); null keeps the current one.
     * Used by a provider that layers a store over the bundle configuration.
     */
    public function with(
        #[SensitiveParameter]
        ?string $deeplAuthKey = null,
        ?string $deeplEndpoint = null,
        #[SensitiveParameter]
        ?string $googleTranslateApiKey = null,
        ?string $libreTranslateBaseUrl = null,
        #[SensitiveParameter]
        ?string $libreTranslateApiKey = null,
        float|int|null $httpTimeout = null,
        ?int $minIntervalMs = null,
        ?int $maxRequestsPerRun = null,
        ?int $overridesCacheTtl = null,
        ?int $overridesMaxLength = null,
    ): self {
        return new self(
            $this->blankToNull($deeplAuthKey) ?? $this->deeplAuthKey?->reveal(),
            $this->blankToNull($deeplEndpoint) ?? $this->deeplEndpoint,
            $this->blankToNull($googleTranslateApiKey) ?? $this->googleTranslateApiKey?->reveal(),
            $this->blankToNull($libreTranslateBaseUrl) ?? $this->libreTranslateBaseUrl,
            $this->blankToNull($libreTranslateApiKey) ?? $this->libreTranslateApiKey?->reveal(),
            $httpTimeout ?? $this->httpTimeout,
            $minIntervalMs ?? $this->minIntervalMs,
            $maxRequestsPerRun ?? $this->maxRequestsPerRun,
            $overridesCacheTtl ?? $this->overridesCacheTtl,
            $overridesMaxLength ?? $this->overridesMaxLength,
        );
    }

    /**
     * DeepL auth key when it is valid, else '' (check {@see self::secretProblem()} first).
     */
    public function deeplAuthKey(): string
    {
        return $this->validSecret($this->deeplAuthKey?->reveal());
    }

    /**
     * DeepL translate URL when it is an absolute http(s) URL without credentials, else ''.
     */
    public function deeplEndpoint(): string
    {
        return $this->isHttpUrl($this->deeplEndpoint) ? $this->deeplEndpoint : '';
    }

    /**
     * Whether the DeepL URL is one of {@see self::DEEPL_OFFICIAL_ENDPOINTS}.
     */
    public static function isOfficialDeeplEndpoint(string $url): bool
    {
        return in_array($url, self::DEEPL_OFFICIAL_ENDPOINTS, true);
    }

    /**
     * Google Cloud Translation API key when it is valid, else ''.
     */
    public function googleTranslateApiKey(): string
    {
        return $this->validSecret($this->googleTranslateApiKey?->reveal());
    }

    /**
     * LibreTranslate origin as configured; the host allowlist check is {@see LibreTranslateBaseUrlGuard}.
     */
    public function libreTranslateBaseUrl(): string
    {
        return $this->libreTranslateBaseUrl;
    }

    /**
     * LibreTranslate API key when it is valid, else '' (optional: '' also means "no key").
     */
    public function libreTranslateApiKey(): string
    {
        return $this->validSecret($this->libreTranslateApiKey?->reveal());
    }

    /**
     * HTTP timeout in seconds, clamped to [1, 300].
     */
    public function httpTimeout(): float
    {
        return $this->httpTimeout;
    }

    /**
     * Minimum delay between machine-translation calls, clamped to [0, 60000] ms.
     */
    public function minIntervalMs(): int
    {
        return $this->minIntervalMs;
    }

    /**
     * Max strings per fill-missing run (0 = unlimited), clamped to [0, 1000000].
     */
    public function maxRequestsPerRun(): int
    {
        return $this->maxRequestsPerRun;
    }

    /**
     * Seconds the override map stays cached, clamped to [0, 31536000].
     */
    public function overridesCacheTtl(): int
    {
        return $this->overridesCacheTtl;
    }

    /**
     * Maximum characters per override text, clamped to [1, 1000000].
     */
    public function overridesMaxLength(): int
    {
        return $this->overridesMaxLength;
    }

    /**
     * Why a secret cannot be used: {@see self::SECRET_MISSING}, {@see self::SECRET_INVALID}, or null when it is usable.
     *
     * @param string $setting {@see TranslationYamlToolsSettings::DEEPL_AUTH_KEY}, {@see TranslationYamlToolsSettings::GOOGLE_TRANSLATE_API_KEY} or {@see TranslationYamlToolsSettings::LIBRETRANSLATE_API_KEY}
     */
    public function secretProblem(string $setting): ?string
    {
        $value = match ($setting) {
            TranslationYamlToolsSettings::DEEPL_AUTH_KEY           => $this->deeplAuthKey?->reveal(),
            TranslationYamlToolsSettings::GOOGLE_TRANSLATE_API_KEY => $this->googleTranslateApiKey?->reveal(),
            TranslationYamlToolsSettings::LIBRETRANSLATE_API_KEY   => $this->libreTranslateApiKey?->reveal(),
            default                                                => throw new LogicException('Not a secret setting: ' . $setting),
        };

        if ($value === null) {
            return self::SECRET_MISSING;
        }

        return preg_match(self::SECRET_PATTERN, $value) === 1 ? null : self::SECRET_INVALID;
    }

    /**
     * $message with every configured secret replaced by `[redacted]` (error texts from HTTP clients and remote APIs
     * may echo a URL or a header).
     */
    public function redact(string $message): string
    {
        foreach ([$this->deeplAuthKey?->reveal(), $this->googleTranslateApiKey?->reveal(), $this->libreTranslateApiKey?->reveal()] as $secret) {
            if ($secret !== null) {
                // Raw, URL-encoded (query strings) and JSON-escaped (response bodies) forms.
                $message = str_replace(array_values(array_unique([
                    $secret,
                    rawurlencode($secret),
                    urlencode($secret),
                    $this->symfonyQueryEncode($secret),
                    substr(json_encode($secret, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 1, -1),
                    substr(json_encode($secret, JSON_THROW_ON_ERROR), 1, -1),
                ])), self::REDACTED, $message);
            }
        }

        return $message;
    }

    /**
     * Dump view: secrets redacted.
     *
     * @return array<string, bool|float|int|string>
     */
    public function __debugInfo(): array
    {
        return $this->jsonSerialize();
    }

    /**
     * JSON / log view: secrets redacted (only whether one is set).
     *
     * @return array<string, bool|float|int|string>
     */
    public function jsonSerialize(): array
    {
        return [
            TranslationYamlToolsSettings::DEEPL_AUTH_KEY                           => $this->deeplAuthKey instanceof SensitiveValue ? self::REDACTED : '',
            TranslationYamlToolsSettings::DEEPL_ENDPOINT                           => $this->deeplEndpoint,
            TranslationYamlToolsSettings::GOOGLE_TRANSLATE_API_KEY                 => $this->googleTranslateApiKey instanceof SensitiveValue ? self::REDACTED : '',
            TranslationYamlToolsSettings::LIBRETRANSLATE_BASE_URL                  => $this->libreTranslateBaseUrl,
            TranslationYamlToolsSettings::LIBRETRANSLATE_API_KEY                   => $this->libreTranslateApiKey instanceof SensitiveValue ? self::REDACTED : '',
            TranslationYamlToolsSettings::MACHINE_TRANSLATION_HTTP_TIMEOUT         => $this->httpTimeout,
            TranslationYamlToolsSettings::MACHINE_TRANSLATION_MIN_INTERVAL_MS      => $this->minIntervalMs,
            TranslationYamlToolsSettings::MACHINE_TRANSLATION_MAX_REQUESTS_PER_RUN => $this->maxRequestsPerRun,
            TranslationYamlToolsSettings::OVERRIDES_CACHE_TTL                      => $this->overridesCacheTtl,
            TranslationYamlToolsSettings::OVERRIDES_MAX_LENGTH                     => $this->overridesMaxLength,
        ];
    }

    /**
     * Refused: a serialized copy would hold the secrets in clear text.
     *
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
        throw new LogicException(self::class . ' holds secrets and cannot be serialized.');
    }

    private function box(#[SensitiveParameter] ?string $value): ?SensitiveValue
    {
        $value = $this->blankToNull($value);

        return $value === null ? null : new SensitiveValue($value);
    }

    /**
     * The form Symfony HttpClient gives a value in a query string (`query` option): RFC 3986 encoding with a few
     * characters decoded back (HttpClientTrait::mergeQueryString), e.g. `a/b+c` -> `a/b%2Bc` (audit ZFK-L3).
     */
    private function symfonyQueryEncode(#[SensitiveParameter] string $value): string
    {
        return strtr(rawurlencode($value), self::SYMFONY_QUERY_DECODE);
    }

    private function blankToNull(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function validSecret(?string $value): string
    {
        return $value !== null && preg_match(self::SECRET_PATTERN, $value) === 1 ? $value : '';
    }

    private function clamp(?int $value, int $default, int $min, int $max): int
    {
        return $value === null ? $default : min($max, max($min, $value));
    }

    private function isHttpUrl(string $url): bool
    {
        if (preg_match('/[\x00-\x20\x7F]/', $url) === 1) {
            return false;
        }
        $parts = parse_url($url);
        if ($parts === false) {
            return false;
        }
        $scheme = isset($parts['scheme']) ? strtolower($parts['scheme']) : '';

        return in_array($scheme, ['http', 'https'], true)
            && is_string($parts['host'] ?? null) && $parts['host'] !== ''
            && !array_key_exists('user', $parts) && !array_key_exists('pass', $parts)
            && !array_key_exists('fragment', $parts);
    }
}
