<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\MachineTranslation;

use InvalidArgumentException;

use function implode;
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
 * Since 1.20 (audit ZFK-M1/L1) the base URL must be a plain origin plus an optional path: no userinfo, query, fragment,
 * percent-encoding, backslash, whitespace or control characters; the host must be a canonical ASCII name
 * (`[a-z0-9.-]`, labels not starting or ending with `-`); an explicit port must be the scheme default unless the
 * env-only `libretranslate_allow_custom_port` is true. Private, loopback and link-local targets are blocked by the HTTP
 * client the bundle wraps in `NoPrivateNetworkHttpClient` (env-only `libretranslate_allow_private_network`).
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

    public function assertAllowed(string $baseUrl): void
    {
        // Raw-string checks first: parse_url() silently rewrites control characters and accepts encoded hosts.
        if (preg_match('/[\x00-\x20\x7F-\xFF%\\\\?#]/', $baseUrl) === 1) {
            throw new InvalidArgumentException('LibreTranslate base URL must be an origin plus an optional path: no query, fragment, percent-encoding, backslash, whitespace, control or non-ASCII characters.');
        }

        $parts = parse_url($baseUrl);
        if ($parts === false || !isset($parts['scheme'], $parts['host']) || !is_string($parts['host'])) {
            throw new InvalidArgumentException(sprintf('Invalid LibreTranslate base URL: %s', $baseUrl));
        }

        $scheme = strtolower($parts['scheme']);
        if ($scheme === 'https') {
            // ok
        } elseif ($scheme === 'http' && $this->allowHttp) {
            // ok for local/dev when explicitly enabled
        } else {
            throw new InvalidArgumentException(sprintf('LibreTranslate base URL must use https%s: %s', $this->allowHttp ? ' (or http when libretranslate_allow_http is true)' : '', $baseUrl));
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidArgumentException('LibreTranslate base URL must not contain userinfo.');
        }

        $host = strtolower($parts['host']);
        if ($host === '' || str_contains($host, '..') || preg_match(self::HOST_PATTERN, $host) !== 1) {
            throw new InvalidArgumentException(sprintf('Invalid LibreTranslate host in URL: %s', $baseUrl));
        }

        if (isset($parts['port']) && $parts['port'] !== ($scheme === 'https' ? 443 : 80) && !$this->allowCustomPort) {
            throw new InvalidArgumentException(sprintf('LibreTranslate base URL uses port %d; only the default port is allowed unless libretranslate_allow_custom_port is true.', $parts['port']));
        }

        $path = $parts['path'] ?? '';
        if ($path !== '' && (preg_match('#^(/[A-Za-z0-9._~-]+)*/?$#D', $path) !== 1 || preg_match('#/\.\.?(/|$)#', $path) === 1)) {
            throw new InvalidArgumentException('LibreTranslate base URL path may only hold plain segments ([A-Za-z0-9._~-]), without "." or ".." segments.');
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
