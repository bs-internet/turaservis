<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\Members;

use App\Enums\CustomerType;
use App\Models\AccountContact;
use App\Models\User;
use App\Support\Phone\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Müşteri (member kullanıcı + hesap kartı + adres).
 *
 * @mixin User
 */
class MemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $account = $this->account;
        $address = $account?->address;
        $type = $account->type ?? CustomerType::Individual;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'phone_display' => PhoneNumber::format($this->phone),
            'user_type' => $this->user_type,
            'status' => $this->status,
            'email_verified_at' => $this->email_verified_at,
            'last_login_at' => $this->last_login_at,
            'app_access_at' => $this->app_access_at,
            'media_directory' => $this->media_directory,
            'created_at' => $this->created_at,
            // Müşteri kartı
            'account_id' => $account?->id,
            'type' => $type->value,
            'type_label' => $type->label(),
            'legal_name' => $account?->legal_name,
            'tax_number' => $account?->tax_number,
            'tax_office' => $account?->tax_office,
            'notes' => $account?->notes,
            'anonymized_at' => $account?->anonymized_at,
            'city_id' => $address?->city_id,
            'district_id' => $address?->district_id,
            'city' => $address?->city?->name,
            'district' => $address?->district?->name,
            'address' => $address?->address,
            'postal_code' => $address?->postal_code,
            // Kurumsal müşterinin yetkilileri (yalnız yüklendiyse: kart ve form).
            'contacts' => $this->when(
                $account !== null && $account->relationLoaded('contacts'),
                fn () => $account?->contacts->map(fn (AccountContact $contact): array => [
                    'id' => $contact->id,
                    'name' => $contact->name,
                    'position' => $contact->position,
                    'email' => $contact->email,
                    'phone' => $contact->phone,
                    'phone_display' => PhoneNumber::format($contact->phone),
                ])->all(),
            ),
        ];
    }
}
