<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\Equipment;

use App\Models\Equipment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Equipment
 */
class EquipmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label(),
            'account_id' => $this->account_id,
            'customer' => $this->whenLoaded('customer', fn () => $this->customer === null ? null : [
                'id' => $this->customer->id,
                'name' => (string) $this->customer->title,
                'member_id' => $this->customer->relationLoaded('member') ? $this->customer->member?->id : null,
            ]),
            'equipment_category_id' => $this->equipment_category_id,
            'equipment_brand_id' => $this->equipment_brand_id,
            'category' => $this->whenLoaded('category', fn () => $this->category?->fullName()),
            'brand' => $this->whenLoaded('brand', fn () => $this->brand?->name),
            'model' => $this->model,
            'serial_no' => $this->serial_no,
            'notes' => $this->notes,
            'service_records_count' => $this->whenCounted('serviceRecords'),
            // Son servis kaydı (yalnız Cihazlar listesinde seçilir).
            'latest_service_id' => $this->when(array_key_exists('latest_service_id', $this->resource->getAttributes()), fn () => $this->resource->getAttribute('latest_service_id')),
            'created_at' => $this->created_at,
            'deleted_at' => $this->deleted_at,
        ];
    }
}
