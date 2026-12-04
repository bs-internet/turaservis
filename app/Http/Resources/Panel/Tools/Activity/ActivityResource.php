<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\Tools\Activity;

use App\Support\Activity\ActivityFieldLabels;
use App\Support\Activity\AttributeChanges;
use App\Support\ActivitySubjectLabels;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\Activitylog\Models\Activity;

/**
 * @mixin Activity
 */
class ActivityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'log_name' => $this->log_name,
            'description' => $this->description,
            'event' => $this->event,
            'subject_type' => $this->subject_type ? class_basename($this->subject_type) : null,
            'subject_label' => ActivitySubjectLabels::for($this->subject_type),
            'subject_id' => $this->subject_id,
            'causer_type' => $this->causer_type ? class_basename($this->causer_type) : null,
            'causer_id' => $this->causer_id,
            'causer' => $this->whenLoaded('causer', function () {
                if (! $this->causer) {
                    return null;
                }

                return [
                    'id' => $this->causer->id,
                    'name' => $this->causer->name ?? null,
                    'email' => $this->causer->email ?? null,
                ];
            }),
            'properties' => $this->properties,
            // Güncellemenin ne değiştirdiği. Kişisel veri taşıyan kayıtta değer
            // hiç yazılmaz, yalnız alan adı ({@see AttributeChanges}).
            'changes' => $this->changeLines(),
            'changed_fields' => $this->changedFieldLabels(),
            'created_at' => $this->created_at,
        ];
    }

    /**
     * @return list<array{field: string, label: string, from: string|int|float|bool|null, to: string|int|float|bool|null}>
     */
    private function changeLines(): array
    {
        $changes = $this->getProperty('changes');

        if (! is_array($changes)) {
            return [];
        }

        $lines = [];

        foreach ($changes as $field => $change) {
            if (! is_string($field) || ! is_array($change)) {
                continue;
            }

            $lines[] = [
                'field' => $field,
                'label' => ActivityFieldLabels::for($field),
                'from' => self::scalar($change['from'] ?? null),
                'to' => self::scalar($change['to'] ?? null),
            ];
        }

        return $lines;
    }

    /**
     * @return list<string>
     */
    private function changedFieldLabels(): array
    {
        $fields = $this->getProperty('fields');

        if (! is_array($fields)) {
            return [];
        }

        return array_values(array_unique(array_map(
            fn (string $field): string => ActivityFieldLabels::for($field),
            array_filter($fields, 'is_string'),
        )));
    }

    private static function scalar(mixed $value): string|int|float|bool|null
    {
        return match (true) {
            $value === null, is_string($value), is_int($value), is_float($value), is_bool($value) => $value,
            is_array($value) => implode(', ', array_map('strval', array_filter($value, 'is_scalar'))),
            default => null,
        };
    }
}
