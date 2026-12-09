<?php

declare(strict_types=1);

namespace App\Services\Panel\Settings\Service;

use App\Events\Panel\Settings\Service\CustomFieldCreatedEvent;
use App\Events\Panel\Settings\Service\CustomFieldDeletedEvent;
use App\Events\Panel\Settings\Service\CustomFieldUpdatedEvent;
use App\Exceptions\DefinitionGuardException;
use App\Models\CustomField;
use App\Models\User;
use App\Support\Activity\AttributeChanges;
use Illuminate\Support\Facades\DB;

/**
 * Özel alan tanımları (Servis Tanımları → Özel Alanlar).
 */
class CustomFieldService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $causer): CustomField
    {
        return DB::transaction(function () use ($data, $causer): CustomField {
            $field = CustomField::query()->create($data);
            CustomFieldCreatedEvent::dispatch($field, $causer);

            return $field;
        });
    }

    /**
     * Varlığı değişmez; değer girilmiş alanın türü de değişmez (eski değerler
     * yeni türe uymayabilir).
     *
     * @param  array<string, mixed>  $data
     */
    public function update(CustomField $field, array $data, User $causer): void
    {
        unset($data['entity']);

        if (($data['type'] ?? $field->type) !== $field->type && $field->values()->exists()) {
            throw new DefinitionGuardException('Değer girilmiş alanın türü değiştirilemez; yeni bir alan ekleyin.');
        }

        DB::transaction(function () use ($field, $data, $causer): void {
            $field->fill($data);

            if ($field->isDirty()) {
                $changes = AttributeChanges::pending($field);
                $field->save();
                CustomFieldUpdatedEvent::dispatch($field, $causer, $changes);
            }
        });
    }

    /** Silinen alan formlardan ve görüntüden kalkar; değerleri de silinir. */
    public function delete(CustomField $field, User $causer): void
    {
        DB::transaction(function () use ($field, $causer): void {
            $field->values()->delete();
            $field->delete();
            CustomFieldDeletedEvent::dispatch($field, $causer);
        });
    }
}
