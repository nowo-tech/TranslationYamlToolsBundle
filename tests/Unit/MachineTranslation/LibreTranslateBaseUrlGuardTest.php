<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Tests\Unit\MachineTranslation;

use InvalidArgumentException;
use Nowo\TranslationYamlToolsBundle\MachineTranslation\LibreTranslateBaseUrlGuard;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(LibreTranslateBaseUrlGuard::class)]
final class LibreTranslateBaseUrlGuardTest extends TestCase
{
    public function testAllowsDefaultHost(): void
    {
        $guard = new LibreTranslateBaseUrlGuard(['libretranslate.com']);
        $guard->assertAllowed('https://libretranslate.com');
        $guard->assertAllowed('https://api.libretranslate.com');
        $this->addToAssertionCount(1);
    }

    public function testRejectsUnknownHost(): void
    {
        $guard = new LibreTranslateBaseUrlGuard(['libretranslate.com']);
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('not in libretranslate_allowed_hosts');
        $guard->assertAllowed('https://evil.example');
    }

    public function testRejectsHttpByDefault(): void
    {
        $guard = new LibreTranslateBaseUrlGuard(['libretranslate.com']);
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('must use https');
        $guard->assertAllowed('http://libretranslate.com');
    }

    public function testAllowsHttpWhenEnabled(): void
    {
        // The configured URL (non-strict, 1.19 checks): any port, any path.
        $guard = new LibreTranslateBaseUrlGuard(['localhost'], true);
        $guard->assertAllowed('http://localhost:5000');
        $guard->assertAllowed('http://localhost:5000/libre?x=1');

        // A database / provider URL (strict) needs the port switch.
        (new LibreTranslateBaseUrlGuard(['localhost'], true, true))->assertAllowed('http://localhost:5000/libre/', true);
        $this->addToAssertionCount(1);
    }

    public function testAllowsAPlainPathAndTheDefaultPort(): void
    {
        $guard = new LibreTranslateBaseUrlGuard(['libretranslate.com']);
        $guard->assertAllowed('https://libretranslate.com/', true);
        $guard->assertAllowed('https://libretranslate.com:443/api/v1', true);
        $guard->assertAllowed('https://xn--bcher-kva.libretranslate.com', true);
        $this->addToAssertionCount(1);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function refusedShapes(): iterable
    {
        yield 'query' => ['https://libretranslate.com/?x=1', 'origin plus an optional path'];
        yield 'empty query' => ['https://libretranslate.com/?', 'origin plus an optional path'];
        yield 'fragment' => ['https://libretranslate.com#z', 'origin plus an optional path'];
        yield 'audit probe' => ['https://libretranslate.com:22/x?y=#z', 'origin plus an optional path'];
        yield 'custom port' => ['https://libretranslate.com:22/x', 'only the default port'];
        yield 'http port on https' => ['https://libretranslate.com:80', 'only the default port'];
        yield 'percent host' => ['https://127.0.0.1%23.libretranslate.com', 'origin plus an optional path'];
        yield 'tab in host' => ["https://evil.com\t.libretranslate.com", 'origin plus an optional path'];
        yield 'backslash' => ['https://evil.com\\@libretranslate.com', 'userinfo'];
        yield 'backslash path' => ['https://libretranslate.com/a\\b', 'origin plus an optional path'];
        yield 'non ascii' => ['https://bücher.libretranslate.com', 'origin plus an optional path'];
        yield 'underscore host' => ['https://evil_.libretranslate.com', 'Invalid LibreTranslate host'];
        yield 'dash label' => ['https://-x.libretranslate.com', 'Invalid LibreTranslate host'];
        yield 'dot segment' => ['https://libretranslate.com/a/../b', 'plain segments'];
        yield 'odd path char' => ['https://libretranslate.com/a;b', 'plain segments'];
        yield 'double slash' => ['https://libretranslate.com//evil.example', 'plain segments'];
    }

    #[DataProvider('refusedShapes')]
    public function testRefusesUrlShapesOtherThanAnOriginWithAPath(string $url, string $message): void
    {
        $guard = new LibreTranslateBaseUrlGuard(['libretranslate.com']);
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        $guard->assertAllowed($url, true);
    }

    public function testCredentialsAreCheckedFirstAndTheUrlIsNeverQuoted(): void
    {
        $guard = new LibreTranslateBaseUrlGuard(['libretranslate.com']);
        foreach (['http://user:fixture-pass@libretranslate.com', 'ftp://user:fixture-pass@libretranslate.com/x'] as $url) {
            foreach ([false, true] as $strict) {
                try {
                    $guard->assertAllowed($url, $strict);
                    self::fail('userinfo must be refused');
                } catch (InvalidArgumentException $e) {
                    self::assertSame('LibreTranslate base URL must not contain userinfo.', $e->getMessage());
                }
            }
        }
        foreach (['http://libretranslate.com/secret-path', 'https://evil..example/secret-path', 'not-a-url-secret-path'] as $url) {
            try {
                $guard->assertAllowed($url);
                self::fail('must be refused');
            } catch (InvalidArgumentException $e) {
                self::assertStringNotContainsString('secret-path', $e->getMessage());
            }
        }
    }

    public function testRejectsUserinfo(): void
    {
        $guard = new LibreTranslateBaseUrlGuard(['libretranslate.com']);
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('userinfo');
        $guard->assertAllowed('https://user:pass@libretranslate.com');
    }

    public function testRejectsInvalidUrl(): void
    {
        $guard = new LibreTranslateBaseUrlGuard(['libretranslate.com']);
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid LibreTranslate base URL');
        $guard->assertAllowed('not-a-url');
    }

    public function testRejectsEmptyOrDotDotHost(): void
    {
        $guard = new LibreTranslateBaseUrlGuard(['libretranslate.com']);
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid LibreTranslate host');
        $guard->assertAllowed('https://evil..example');
    }

    public function testRejectsWhenAllowedHostsEmpty(): void
    {
        $guard = new LibreTranslateBaseUrlGuard([]);
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('libretranslate_allowed_hosts is empty');
        $guard->assertAllowed('https://libretranslate.com');
    }
}
