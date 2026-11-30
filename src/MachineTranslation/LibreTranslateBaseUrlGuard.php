<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\MachineTranslation;

use InvalidArgumentException;

use function implode;
use function is_array;
use function is_string;
use function parse_url;
use function preg_match;
use function sprintf;
use function str_contains;
use function str_ends_with;
use function strtolower;

/**
 * Restricts LibreTranslate base URLs to an allowlist of hosts (SSRF mitigation, REQ-RUNTIME-004 rule 8).
 *
 * The exact configured `libretranslate_base_url` (YAML / env, env-only) keeps the 1.19 checks (https unless
 * `libretranslate_allow_http`, no userinfo, allowlisted host). Since 1.20 (audit ZFK-M1/L1, ZFK-v-L2) a URL that came
 * from Instance Settings or a host provider is checked strictly: a plain origin plus an optional path (no query,
 * fragment, percent-encoding, backslash, whitespace, control or non-ASCII characters), a canonical ASCII host
 * (`[a-z0-9.-]`, labels not starting or ending with `-`), and the scheme's default port unless the env-only
 * `libretranslate_allow_custom_port` is true; its requests also go through `NoPrivateNetworkHttpClient` unless the
 * env-only `libretranslate_allow_private_network` is true. Messages never quote the URL.
 */
final class LibreTranslateBaseUrlGuard
{
    /** Canonical ASCII host name (or dotted IPv4): labels of [a-z0-9-], not starting or ending with '-'. */
    private const HOST_PATTERN = '/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)*$/D';

    /**
     * @param list<string> $allowedHosts Hostnames (lowercase), e.g. libretranslate.com
     */
    public function __construct(
        private readonly array $allowedHosts,
        private readonly bool $allowHttp = false,
        private readonly bool $allowCustomPort = false,
    ) {
    }

    /**
     * @param bool $strict false (default, the 1.19 checks) for the env-only configured `libretranslate_base_url`; true for a
     *                     URL that came from Instance Settings or a host provider (rule 8: origin plus plain path,
     *                     canonical host, default port unless `libretranslate_allow_custom_port`)
     *
     * @throws InvalidArgumentException when the URL is refused; the message never quotes the URL (audit ZFK-v-I1)
     */
    public function assertAllowed(string $baseUrl, bool $strict = false): void
    {
        $parts = parse_url($baseUrl);

        // Credentials first, so a refused URL never reaches a message or a log with them (audit ZFK-v-I1).
        if (is_array($parts) && (isset($parts['user']) || isset($parts['pass']))) {
            throw new InvalidArgumentException('LibreTranslate base URL must not contain userinfo.');
        }

        // Raw-string checks before trusting parse_url(): it silently rewrites control characters and accepts encoded hosts.
        if ($strict && preg_match('/[\x00-\x20\x7F-\xFF%\\\\?#@]/', $baseUrl) === 1) {
            throw new InvalidArgumentException('LibreTranslate base URL must be an origin plus an optional path: no query, fragment, percent-encoding, backslash, whitespace, control or non-ASCII characters.');
        }

        if ($parts === false || !isset($parts['scheme'], $parts['host']) || !is_string($parts['host'])) {
            throw new InvalidArgumentException('Invalid LibreTranslate base URL (expected scheme and host).');
        }

        $scheme = strtolower($parts['scheme']);
        if ($scheme !== 'https' && ($scheme !== 'http' || !$this->allowHttp)) {
            throw new InvalidArgumentException(sprintf('LibreTranslate base URL must use https%s.', $this->allowHttp ? ' (or http when libretranslate_allow_http is true)' : ''));
        }

        $host = strtolower($parts['host']);
        if ($host === '' || str_contains($host, '..') || ($strict && preg_match(self::HOST_PATTERN, $host) !== 1)) {
            throw new InvalidArgumentException('Invalid LibreTranslate host in base URL.');
        }

        if ($strict) {
            if (isset($parts['port']) && $parts['port'] !== ($scheme === 'https' ? 443 : 80) && !$this->allowCustomPort) {
                throw new InvalidArgumentException(sprintf('LibreTranslate base URL uses port %d; only the default port is allowed unless libretranslate_allow_custom_port is true.', $parts['port']));
            }

            $path = $parts['path'] ?? '';
            if ($path !== '' && (preg_match('#^(/[A-Za-z0-9._~-]+)*/?$#D', $path) !== 1 || preg_match('#/\.\.?(/|$)#', $path) === 1)) {
                throw new InvalidArgumentException('LibreTranslate base URL path may only hold plain segments ([A-Za-z0-9._~-]), without "." or ".." segments.');
            }
        }

        if ($this->allowedHosts === []) {
            throw new InvalidArgumentException('libretranslate_allowed_hosts is empty; add at least one hostname (e.g. libretranslate.com).');
        }

        foreach ($this->allowedHosts as $allowed) {
            $allowed = strtolower($allowed);
            if ($host === $allowed || str_ends_with($host, '.' . $allowed)) {
                return;
            }
        }

        throw new InvalidArgumentException(sprintf('LibreTranslate host "%s" is not in libretranslate_allowed_hosts (%s).', $host, implode(', ', $this->allowedHosts)));
    }
}
