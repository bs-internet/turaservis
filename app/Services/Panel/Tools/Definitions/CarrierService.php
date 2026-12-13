<?php

declare(strict_types=1);

namespace App\Services\Panel\Tools\Definitions;

use App\Enums\Status;
use App\Events\Panel\Tools\Definitions\Carrier\CarrierActivatedEvent;
use App\Events\Panel\Tools\Definitions\Carrier\CarrierCreatedEvent;
use App\Events\Panel\Tools\Definitions\Carrier\CarrierDeactivatedEvent;
use App\Events\Panel\Tools\Definitions\Carrier\CarrierDeletedEvent;
use App\Events\Panel\Tools\Definitions\Carrier\CarrierForceDeletedEvent;
use App\Events\Panel\Tools\Definitions\Carrier\CarrierRestoredEvent;
use App\Events\Panel\Tools\Definitions\Carrier\CarrierUpdatedEvent;
use App\Models\Carrier;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Tanımlamalar → Kargo Firmaları: kargoyla gelen ve kargoyla gönderilen
 * cihazlarda seçilen firmalar ve takip bağlantısı şablonu. Kayıtlar firma
 * adını dondurur; firma silinse de geçmiş kayıtta adı kalır.
 */
class CarrierService
{
    public function create(array $data, User $causer): Carrier
    {
        return DB::transaction(function () use ($data, $causer) {
            $carrier = Carrier::create($data);

            CarrierCreatedEvent::dispatch($carrier, $causer);

            return $carrier;
        });
    }

    public function update(Carrier $carrier, array $data, User $causer): Carrier
    {
        return DB::transaction(function () use ($carrier, $data, $causer) {
            $carrier->update($data);

            CarrierUpdatedEvent::dispatch($carrier, $causer);

            return $carrier;
        });
    }

    public function deactivate(Carrier $carrier, User $causer): void
    {
        DB::transaction(function () use ($carrier, $causer) {
            $carrier->update(['status' => Status::Passive]);

            CarrierDeactivatedEvent::dispatch($carrier, $causer);
        });
    }

    public function activate(Carrier $carrier, User $causer): void
    {
        DB::transaction(function () use ($carrier, $causer) {
            $carrier->update(['status' => Status::Active]);

            CarrierActivatedEvent::dispatch($carrier, $causer);
        });
    }

    public function delete(Carrier $carrier, User $causer): void
    {
        DB::transaction(function () use ($carrier, $causer) {
            $carrier->delete();

            CarrierDeletedEvent::dispatch($carrier, $causer);
        });
    }

    public function restore(Carrier $carrier, User $causer): void
    {
        DB::transaction(function () use ($carrier, $causer) {
            $carrier->restore();

            CarrierRestoredEvent::dispatch($carrier, $causer);
        });
    }

    public function forceDelete(Carrier $carrier, User $causer): void
    {
        DB::transaction(function () use ($carrier, $causer) {
            $carrier->forceDelete();

            CarrierForceDeletedEvent::dispatch($carrier, $causer);
        });
    }
}
