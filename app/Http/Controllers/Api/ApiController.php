<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * API denetleyicilerinin ortak yanıt biçimi:
 *
 * - tek kayıt / veri: `{ "data": … }`
 * - liste: `{ "data": [ … ], "meta": { current_page, last_page, per_page, total, from, to, … } }`
 * - işlem: `{ "message": "…", "data": … }` (oluşturmada 201)
 * - hata: `{ "message": "…", "errors": { alan: [ … ] } }` (401 / 403 / 404 / 422 / 429)
 *
 * Denetleyiciler panelle aynı servisleri, form isteklerini ve kaynakları
 * kullanır; iş kuralı burada yazılmaz.
 */
abstract class ApiController extends Controller
{
    protected function causer(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }

    protected function data(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $data], $status);
    }

    protected function done(string $message, mixed $data = null, int $status = 200): JsonResponse
    {
        return response()->json($data === null ? ['message' => $message] : ['message' => $message, 'data' => $data], $status);
    }

    /**
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @param  class-string|null  $resource  öğeleri dönüştüren JsonResource (null: öğeler olduğu gibi)
     * @param  array<string, mixed>  $meta  listeye eşlik eden ek bilgi (durum sayıları vb.)
     */
    protected function paginated(LengthAwarePaginator $paginator, ?string $resource, Request $request, array $meta = []): JsonResponse
    {
        $items = collect($paginator->items())
            ->map(fn (mixed $item): mixed => $resource === null ? $item : $resource::make($item)->resolve($request))
            ->values()
            ->all();

        return response()->json([
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                ...$meta,
            ],
        ]);
    }

    /**
     * @param  class-string  $resource
     * @param  iterable<mixed>  $items
     * @return list<mixed>
     */
    protected function collection(string $resource, iterable $items, Request $request): array
    {
        return collect($items)->map(fn (mixed $item): mixed => $resource::make($item)->resolve($request))->values()->all();
    }
}
