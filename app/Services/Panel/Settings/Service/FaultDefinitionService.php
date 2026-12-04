<?php

declare(strict_types=1);

namespace App\Services\Panel\Settings\Service;

use App\Events\Panel\Settings\Service\FaultDefinitionCreatedEvent;
use App\Events\Panel\Settings\Service\FaultDefinitionDeletedEvent;
use App\Events\Panel\Settings\Service\FaultDefinitionUpdatedEvent;
use App\Models\FaultDefinition;
use App\Models\User;
use App\Support\Activity\AttributeChanges;
use Illuminate\Support\Facades\DB;

/**
 * Tanımlı arızalar (Servis Tanımları → Tanımlı Arızalar). Kayıtta ad saklanır:
 * ad değişse ya da tanım silinse de geçmiş kayıtlar değişmez.
 */
class FaultDefinitionService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $causer): FaultDefinition
    {
        return DB::transaction(function () use ($data, $causer): FaultDefinition {
            $fault = FaultDefinition::query()->create($data);
            FaultDefinitionCreatedEvent::dispatch($fault, $causer);

            return $fault;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(FaultDefinition $fault, array $data, User $causer): void
    {
        DB::transaction(function () use ($fault, $data, $causer): void {
            $fault->fill($data);

            if ($fault->isDirty()) {
                $changes = AttributeChanges::pending($fault);
                $fault->save();
                FaultDefinitionUpdatedEvent::dispatch($fault, $causer, $changes);
            }
        });
    }

    public function delete(FaultDefinition $fault, User $causer): void
    {
        DB::transaction(function () use ($fault, $causer): void {
            $fault->delete();
            FaultDefinitionDeletedEvent::dispatch($fault, $causer);
        });
    }
}
