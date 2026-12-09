<?php

declare(strict_types=1);

namespace App\Mcp;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Symfony\Component\HttpFoundation\Response;

/**
 * MCP aracını REST API'ye çevirir: aynı anahtarla, aynı adrese iç istek
 * yapılır. Böylece yetki, doğrulama, iş kuralı, kapsam ve olaylar API ile
 * birebir aynıdır; MCP ayrı bir iş mantığı taşımaz.
 */
final class ApiDispatcher
{
    public function __construct(private readonly Kernel $kernel) {}

    /**
     * @param  array<string, mixed>  $input  GET'te sorgu, diğerlerinde JSON gövde
     * @return array{status: int, body: mixed}
     */
    public function call(string $method, string $path, array $input): array
    {
        $current = request();
        $read = in_array($method, ['GET', 'HEAD'], true);

        $request = Request::create(
            $current->getSchemeAndHttpHost().$path,
            $method,
            $read ? $input : [],
            [],
            [],
            array_filter([
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_AUTHORIZATION' => $current->headers->get('Authorization'),
                'CONTENT_TYPE' => $read ? null : 'application/json',
                'REMOTE_ADDR' => $current->ip(),
            ], fn (?string $value): bool => $value !== null),
            $read ? null : (string) json_encode((object) $input),
        );

        try {
            $response = $this->kernel->handle($request);
        } finally {
            // İç istek bitti: kapsayıcıdaki istek MCP isteğine geri döner.
            app()->instance('request', $current);
            Facade::clearResolvedInstance('request');
        }

        return ['status' => $response->getStatusCode(), 'body' => $this->body($response)];
    }

    private function body(Response $response): mixed
    {
        $content = (string) $response->getContent();

        if ($content === '') {
            return null;
        }

        return json_decode($content, true) ?? $content;
    }
}
