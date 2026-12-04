<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\UserType;
use App\Models\Equipment;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Support\Registry\ExtensionRegistry;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Modül kapsamı (ExtensionRegistry::query, ör. Ekip: "teknisyen yalnız
 * kendisine atanan kayıtları görür") yalnız listeyi değil, kaydın kendi
 * sayfalarını da kapsar: kapsam dışındaki servis kaydı / cihaz / müşteri
 * adresle açılamaz (404).
 */
class EnsureRecordInScope
{
    /** Rota parametresi → liste hedefi. */
    private const TARGETS = [
        'record' => 'service',
        'equipment' => 'equipment',
        'user' => 'customer',
    ];

    public function __construct(private readonly ExtensionRegistry $extensions) {}

    public function handle(Request $request, Closure $next): Response
    {
        foreach (self::TARGETS as $parameter => $target) {
            $model = $request->route($parameter);

            if (! $model instanceof Model || ! $this->extensions->hasScope($target) || ! $this->matchesTarget($model, $target)) {
                continue;
            }

            $query = $model->newQuery()->whereKey($model->getKey());

            // Müşteri rotaları kullanıcıyı bağlar; kapsam müşteri kartı (hesap) üzerindendir.
            if ($target === 'customer') {
                $query = $model->newQuery()->whereKey($model->getKey())->whereHas('account', fn ($account) => $this->extensions->applyScope('customer', $account, $request));
            } else {
                $this->extensions->applyScope($target, $query, $request);
            }

            abort_unless($query->exists(), 404);
        }

        return $next($request);
    }

    private function matchesTarget(Model $model, string $target): bool
    {
        return match ($target) {
            'service' => $model instanceof ServiceRecord,
            'equipment' => $model instanceof Equipment,
            'customer' => $model instanceof User && $model->user_type === UserType::Member,
            default => false,
        };
    }
}
