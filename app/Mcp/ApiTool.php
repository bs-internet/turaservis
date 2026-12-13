<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Models\PersonalAccessToken;
use App\Models\User;
use App\Support\Api\ApiPermission;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route as Router;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use RuntimeException;

/**
 * Bir REST API uç noktasını MCP aracı olarak sunar. Araç, adı verilen API
 * rotasına (ör. `api.service.index`) iç istek yapar (ApiDispatcher):
 *
 * - Yol parametreleri (`{record}`) rotadan okunur ve zorunlu girdi olur.
 * - Diğer girdiler GET'te sorgu, değiştiren isteklerde JSON gövde olur.
 * - Araç yalnız izni olan kullanıcıya listelenir (panelle aynı izin); okuma
 *   anahtarına yalnız okuyan araçlar listelenir.
 *
 * Modüller kendi API rotaları için araç ekler:
 *
 * ```php
 * hooks()->filter('mcp.tools', fn (array $tools) => [...$tools,
 *     new ApiTool('list_quotes', 'api.teklif.index', 'Teklifler', 'Servis tekliflerini listeler.', [
 *         'q' => ToolParam::string('Arama'),
 *     ]),
 * ]);
 * ```
 */
final class ApiTool extends Tool
{
    /** Yol parametrelerinin varsayılan açıklamaları (araç kendi açıklamasıyla ezebilir). */
    private const PATH_PARAMS = [
        'record' => 'Servis kaydının kimliği (UUID, servis listesindeki `id`).',
        'item' => 'Kalemin kimliği (UUID, kaydın `items` listesindeki `id`).',
        'payment' => 'Tahsilatın kimliği (UUID, kaydın `payments` listesindeki `id`).',
        'photo' => 'Fotoğrafın kimliği (kaydın `photos` listesindeki `id`).',
        'equipment' => 'Cihazın kimliği (UUID).',
        'category' => 'Kategorinin kimliği (UUID).',
        'brand' => 'Markanın kimliği (UUID).',
        'accessory' => 'Aksesuarın kimliği (UUID).',
        'user' => 'Kullanıcının kimliği (UUID).',
        'contact' => 'Yetkilinin kimliği (UUID).',
        'notification' => 'Bildirimin kimliği (UUID).',
        'field' => 'Özel alanın kimliği (UUID).',
        'definition' => 'Tanımın kimliği (UUID).',
        'status' => 'Durumun kimliği (UUID).',
        'integration' => 'Entegrasyonun anahtarı (ör. `smtp`).',
        'role' => 'Görevin kimliği (UUID, `uuid`).',
        'permission' => 'İznin kimliği (UUID, `uuid`).',
        'country' => 'Ülkenin kimliği (UUID).',
        'city' => 'İlin kimliği (UUID).',
        'district' => 'İlçenin kimliği (UUID).',
        'language' => 'Dilin kimliği (UUID).',
        'currency' => 'Para biriminin kimliği (UUID).',
        'tax' => 'Vergi oranının kimliği (UUID).',
        'carrier' => 'Kargo firmasının kimliği (UUID).',
        'type' => 'Tür.',
    ];

    /**
     * @param  array<string, ToolParam>  $params  sorgu / gövde alanları; yol parametresinin açıklamasını ezmek için de kullanılır
     */
    public function __construct(
        string $name,
        public readonly string $route,
        string $title,
        string $description,
        private readonly array $params = [],
        private readonly bool $destructive = false,
    ) {
        $this->name = $name;
        $this->title = $title;
        $this->description = $description;
    }

    public function method(): string
    {
        return $this->routeInstance()->methods()[0];
    }

    public function readsOnly(): bool
    {
        return in_array($this->method(), ['GET', 'HEAD'], true);
    }

    /**
     * @return list<string>
     */
    public function pathParameters(): array
    {
        return $this->routeInstance()->parameterNames();
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        $properties = [];

        foreach ($this->pathParameters() as $parameter) {
            $param = $this->params[$parameter] ?? ToolParam::string(self::PATH_PARAMS[$parameter] ?? $parameter, true);
            $properties[$parameter] = ToolParam::string($param->description, true, $param->enum)->toSchema($schema);
        }

        foreach ($this->params as $key => $param) {
            if (! array_key_exists($key, $properties)) {
                $properties[$key] = $param->toSchema($schema);
            }
        }

        return $properties;
    }

    /**
     * @return array<string, mixed>
     */
    public function annotations(): array
    {
        $read = $this->readsOnly();

        return [
            'readOnlyHint' => $read,
            'destructiveHint' => ! $read && ($this->destructive || $this->method() === 'DELETE'),
            'idempotentHint' => $read || in_array($this->method(), ['PUT', 'DELETE'], true),
            'openWorldHint' => false,
        ];
    }

    /** Araç yalnız izni olan kullanıcıya (ve değiştiren araç yalnız yazma anahtarına) görünür. */
    public function shouldRegister(): bool
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return false;
        }

        if (! $this->readsOnly()) {
            $token = $user->currentAccessToken();

            if (! $token instanceof PersonalAccessToken || ! $token->can(PersonalAccessToken::WRITE)) {
                return false;
            }
        }

        $permission = ApiPermission::for($this->route);

        return $permission === null || $user->can($permission);
    }

    public function handle(Request $request, ApiDispatcher $api): Response
    {
        $input = $request->all();
        $path = [];

        foreach ($this->pathParameters() as $parameter) {
            $value = $input[$parameter] ?? null;

            if (! is_scalar($value) || (string) $value === '') {
                return Response::error("`{$parameter}` gerekli.");
            }

            $path[$parameter] = (string) $value;
            unset($input[$parameter]);
        }

        $result = $api->call($this->method(), route($this->route, $path, false), $input);

        if ($result['status'] >= 400) {
            return Response::error($this->error($result['status'], $result['body']));
        }

        return Response::json($result['body'] ?? ['message' => 'Tamam.']);
    }

    private function error(int $status, mixed $body): string
    {
        $message = is_array($body) && is_string($body['message'] ?? null) ? $body['message'] : "İstek başarısız ({$status}).";

        if (is_array($body) && is_array($body['errors'] ?? null)) {
            $message .= "\n".json_encode($body['errors'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }

        return "[{$status}] {$message}";
    }

    private function routeInstance(): Route
    {
        return Router::getRoutes()->getByName($this->route)
            ?? throw new RuntimeException("MCP aracı {$this->name}: API rotası yok ({$this->route}).");
    }
}
