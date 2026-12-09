<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\HasMedia;
use App\Enums\CustomerType;
use App\Enums\UserType;
use App\Support\Phone\PhoneNumber;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Müşteri hesabı (cari kart). Panelde "Müşteri" olarak görünür.
 *
 * Her müşteri bir hesap + o hesabın member kullanıcısıdır: ad, telefon ve
 * e-posta kullanıcıda; tür, vergi bilgisi ve not burada; adres `addresses`
 * tablosunda. Cihazlar ve servis kayıtları müşteriye `account_id` ile bağlanır,
 * böylece üye alanı (`bind_account`) aynı kapsamı kullanır.
 *
 * Üyelik (üye alanına giriş) ayrı bir karardır: kullanıcının `app_access_at`
 * alanı doluysa açıktır (bkz. MemberService::grantAccess()).
 *
 * @property string $id
 * @property string $code
 * @property string|null $title
 * @property string|null $legal_name
 * @property CustomerType $type
 * @property string|null $tax_number
 * @property string|null $tax_office
 * @property string|null $notes
 * @property CarbonImmutable|null $anonymized_at
 */
#[Fillable([
    'code',
    'title',
    'legal_name',
    'type',
    'tax_number',
    'tax_office',
    'notes',
])]
class Account extends Model
{
    use HasFactory, HasMedia, HasUuids;

    protected function casts(): array
    {
        return [
            'type' => CustomerType::class,
            'anonymized_at' => 'immutable_datetime',
        ];
    }

    /** Kişisel verileri silinmiş (KVKK) müşteri. */
    public function isAnonymized(): bool
    {
        return $this->anonymized_at !== null;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Hesabın müşteri kullanıcısı (bir hesap = bir müşteri). */
    public function member(): HasOne
    {
        return $this->hasOne(User::class)->where('user_type', UserType::Member->value)->withTrashed();
    }

    public function address(): HasOne
    {
        return $this->hasOne(Address::class);
    }

    /**
     * Kurumsal müşterinin yetkili kişileri.
     *
     * @return HasMany<AccountContact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(AccountContact::class)->orderBy('sort_order');
    }

    /** @return HasMany<Equipment, $this> */
    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

    /** @return HasMany<ServiceRecord, $this> */
    public function serviceRecords(): HasMany
    {
        return $this->hasMany(ServiceRecord::class);
    }

    /**
     * Müşteri araması: ünvan / vergi no, müşteri kullanıcısının ya da
     * yetkili kişilerin adı, e-postası, telefonu. Telefon gibi görünen terim saklanan E.164 biçimine
     * göre de aranır ("0532 123" → "532123").
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';
        $digits = PhoneNumber::searchDigits($term);

        $query->where(function (Builder $q) use ($like, $digits): void {
            $q->where('title', 'like', $like)
                ->orWhere('legal_name', 'like', $like)
                ->orWhere('tax_number', 'like', $like)
                ->orWhereHas('users', function (Builder $u) use ($like, $digits): void {
                    $u->where(function (Builder $w) use ($like, $digits): void {
                        $w->where('name', 'like', $like)->orWhere('email', 'like', $like);

                        if ($digits !== null) {
                            $w->orWhere('phone', 'like', "%{$digits}%");
                        }
                    });
                })
                ->orWhereHas('contacts', function (Builder $c) use ($like, $digits): void {
                    $c->where(function (Builder $w) use ($like, $digits): void {
                        $w->where('name', 'like', $like)->orWhere('email', 'like', $like);

                        if ($digits !== null) {
                            $w->orWhere('phone', 'like', "%{$digits}%");
                        }
                    });
                });
        });
    }

    /**
     * Member media lives directly under the account code on each disk
     * (e.g. public/{code}, private/{code}).
     */
    protected function mediaAccountCode(): ?string
    {
        return (string) $this->code;
    }
}
