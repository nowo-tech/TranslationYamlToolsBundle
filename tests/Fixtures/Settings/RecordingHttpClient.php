<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Tests\Fixtures\Settings;

use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Symfony\Contracts\HttpClient\ResponseStreamInterface;

/**
 * Fake DeepL / Google / LibreTranslate server: records every request (method, URL, headers) and answers a fixed
 * translation, or `$body` with `$status`. No real API is ever called.
 */
final class RecordingHttpClient implements HttpClientInterface
{
    /** @var list<array{method: string, url: string, options: array<string, mixed>}> */
    public array $requests = [];

    public int $status = 200;

    public string $body = '{"translations":[{"text":"Hola"}],"data":{"translations":[{"translatedText":"Hola"}]},"translatedText":"Hola"}';

    private MockHttpClient $inner;

    public function __construct()
    {
        $this->inner = new MockHttpClient(function (string $method, string $url, array $options): MockResponse {
            $this->requests[] = ['method' => $method, 'url' => $url, 'options' => $options];

            return new MockResponse($this->body, ['http_code' => $this->status]);
        });
    }

    public function request(string $method, string $url, array $options = []): ResponseInterface
    {
        return $this->inner->request($method, $url, $options);
    }

    public function stream(ResponseInterface|iterable $responses, ?float $timeout = null): ResponseStreamInterface
    {
        return $this->inner->stream($responses, $timeout);
    }

    public function withOptions(array $options): static
    {
        return $this;
    }

    /**
     * The DeepL `Authorization` header of request $i (normalized headers).
     */
    public function authorization(int $i): ?string
    {
        $headers = $this->requests[$i]['options']['normalized_headers']['authorization'] ?? null;

        return is_array($headers) && isset($headers[0]) && is_string($headers[0]) ? $headers[0] : null;
    }
}
