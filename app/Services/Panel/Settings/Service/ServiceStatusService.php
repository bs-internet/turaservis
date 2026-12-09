<?php

declare(strict_types=1);

namespace App\Services\Panel\Settings\Service;

use App\Events\Panel\Settings\Service\ServiceStatusCreatedEvent;
use App\Events\Panel\Settings\Service\ServiceStatusDeletedEvent;
use App\Events\Panel\Settings\Service\ServiceStatusUpdatedEvent;
use App\Exceptions\DefinitionGuardException;
use App\Models\ServiceStatus;
use App\Models\ServiceStatusChange;
use App\Models\User;
use App\Support\Service\ServiceStatusRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Servis durumları (Servis Tanımları → Servis Durumları): ad / renk ve
 * işletmenin ara durumları.
 */
class ServiceStatusService
{
    public function __construct(private readonly ServiceStatusRegistry $registry) {}

    /**
     * İşletmenin ara durumu: İşlemde ile Hazır arasına, eklenme sırasıyla girer.
     *
     * @param  array{name: string, color: string}  $data
     */
    public function createStatus(array $data, User $causer): ServiceStatus
    {
        return DB::transaction(function () use ($data, $causer): ServiceStatus {
            $order = (int) ServiceStatus::query()->where('source', ServiceStatusRegistry::CUSTOM)->max('sort_order');
            $order = max(ServiceStatusRegistry::CUSTOM_ORDER_MIN, $order + 1);

            if ($order > ServiceStatusRegistry::CUSTOM_ORDER_MAX) {
                throw ValidationException::withMessages(['name' => 'En çok '.(ServiceStatusRegistry::CUSTOM_ORDER_MAX - ServiceStatusRegistry::CUSTOM_ORDER_MIN + 1).' ara durum eklenebilir.']);
            }

            $status = ServiceStatus::query()->create([
                'code' => ServiceStatusRegistry::CUSTOM.'_'.Str::lower((string) Str::ulid()),
                'name' => $data['name'],
                'color' => $data['color'],
                'source' => ServiceStatusRegistry::CUSTOM,
                'sort_order' => $order,
            ]);

            $this->registry->add($status->code, $status->name, $status->color, $order, ServiceStatusRegistry::CUSTOM);
            ServiceStatusCreatedEvent::dispatch($status, $causer);

            return $status;
        });
    }

    /** Yalnız işletmenin eklediği ve hiç kullanılmamış durum silinir. */
    public function deleteStatus(ServiceStatus $status, User $causer): void
    {
        if ($status->source !== ServiceStatusRegistry::CUSTOM) {
            throw new DefinitionGuardException('Sistemin ve eklentilerin durumları silinemez.');
        }

        if ($status->serviceRecords()->withTrashed()->exists() || ServiceStatusChange::query()->where('to_code', $status->code)->orWhere('from_code', $status->code)->exists()) {
            throw new DefinitionGuardException('Bu durum servis kayıtlarında kullanıldı; silinemez. Adını değiştirebilirsiniz.');
        }

        DB::transaction(function () use ($status, $causer): void {
            $status->delete();
            ServiceStatusDeletedEvent::dispatch($status, $causer);
        });
    }

    /**
     * Durumun yalnız adı ve rengi değişir; kod akış kurallarına bağlıdır.
     *
     * @param  array{name: string, color: string}  $data
     */
    public function updateStatus(ServiceStatus $status, array $data, User $causer): void
    {
        DB::transaction(function () use ($status, $data, $causer): void {
            $status->fill($data);

            if ($status->isDirty()) {
                $status->save();
                ServiceStatusUpdatedEvent::dispatch($status, $causer);
            }
        });
    }
}
