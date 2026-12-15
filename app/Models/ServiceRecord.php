<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\HasMedia;
use App\Concerns\NormalizesPhoneNumbers;
use App\Enums\ServiceStatusCode;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Servis kaydı: bir cihazın kabulden teslime yolculuğu.
 *
 * Tutarlar kuruştur. `subtotal` / `tax_total` / `total` kalemlerden,
 * `paid_total` tahsilatlardan hesaplanır ve yalnız `ServiceTotals` yazar.
 *
 * @property string $id
 * @property string $number
 * @property string $equipment_id
 * @property string $service_status_id
 * @property string $account_id
 * @property string|null $received_by
 * @property string $complaint
 * @property list<string>|null $faults
 * @property list<string>|null $damages
 * @property string|null $dropoff_name
 * @property string|null $dropoff_phone
 * @property string|null $dropoff_relation
 * @property bool $arrived_by_cargo
 * @property string|null $arrival_carrier_id
 * @property string|null $arrival_carrier_name
 * @property string|null $arrival_tracking_number
 * @property string|null $tracking_code
 * @property list<string>|null $accessories
 * @property string|null $intake_note
 * @property CarbonImmutable $received_at
 * @property CarbonImmutable|null $delivered_at
 * @property CarbonImmutable|null $cancelled_at
 * @property string|null $cancel_reason
 * @property int $subtotal
 * @property int $tax_total
 * @property int $total
 * @property int|null $payable_amount
 * @property int $paid_total
 * @property CarbonImmutable $created_at
 */
#[Fillable([
    'number',
    'account_id',
    'equipment_id',
    'service_status_id',
    'received_by',
    'complaint',
    'faults',
    'damages',
    'dropoff_name',
    'dropoff_phone',
    'dropoff_relation',
    'arrived_by_cargo',
    'arrival_carrier_id',
    'arrival_carrier_name',
    'arrival_tracking_number',
    'accessories',
    'tracking_code',
    'intake_note',
    'received_at',
])]
class ServiceRecord extends Model
{
    use HasMedia, HasUuids, NormalizesPhoneNumbers, SoftDeletes;

    /** Servis fotoğraflarının medya koleksiyonu. */
    public const PHOTOS = 'photos';

    /** @return list<string> */
    protected function phoneAttributes(): array
    {
        return ['dropoff_phone'];
    }

    protected function casts(): array
    {
        return [
            'accessories' => 'array',
            'faults' => 'array',
            'damages' => 'array',
            'arrived_by_cargo' => 'boolean',
            'tracking_code' => 'encrypted',
            'received_at' => 'immutable_datetime',
            'delivered_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'subtotal' => 'integer',
            'tax_total' => 'integer',
            'total' => 'integer',
            'payable_amount' => 'integer',
            'paid_total' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    /** Fotoğraflar müşterinin klasörüne (`{hesap kodu}/`) yazılır. */
    protected function mediaAccountCode(): ?string
    {
        return $this->customer?->code;
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class)->withTrashed();
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(ServiceStatus::class, 'service_status_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /** Cihaz kargoyla geldiyse firması (silinmiş olsa da). */
    public function arrivalCarrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class, 'arrival_carrier_id')->withTrashed();
    }

    /** Geliş kargosunun takip bağlantısı (firma ve numara varsa). */
    public function arrivalTrackingLink(): ?string
    {
        return $this->arrived_by_cargo ? $this->arrivalCarrier?->trackingLink($this->arrival_tracking_number) : null;
    }

    /** @return HasMany<ServiceItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ServiceItem::class)->orderBy('sort_order')->orderBy('created_at');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('paid_at');
    }

    /** @return HasMany<ServiceNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(ServiceNote::class)->latest();
    }

    /**
     * Arıza tespitleri, en yenisi önce (ilki geçerli tespit).
     *
     * @return HasMany<ServiceDiagnosis, $this>
     */
    public function diagnoses(): HasMany
    {
        return $this->hasMany(ServiceDiagnosis::class)->orderByDesc('revision');
    }

    /**
     * Teslim öncesi kontroller, en yenisi önce.
     *
     * @return HasMany<ServiceCheck, $this>
     */
    public function checks(): HasMany
    {
        return $this->hasMany(ServiceCheck::class)->latest()->latest('id');
    }

    /**
     * Geçerli arıza tespiti (en son sürüm).
     *
     * @return HasOne<ServiceDiagnosis, $this>
     */
    public function diagnosis(): HasOne
    {
        return $this->hasOne(ServiceDiagnosis::class)->ofMany('revision', 'max');
    }

    /** @return HasMany<ServiceStatusChange, $this> */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(ServiceStatusChange::class)->orderBy('changed_at');
    }

    /** Kargoyla teslim edilen kayıtta durum etiketi. */
    public const SHIPPED_LABEL = 'Kargolandı';

    /** @return HasOne<Delivery, $this> */
    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    /**
     * Kargoyla yapılmış teslim (yoksa null). Listeler durum etiketi için bunu
     * yükler; tam `delivery` yüklemek kaynağa teslim ayrıntısını da yazdırırdı.
     *
     * @return HasOne<Delivery, $this>
     */
    public function cargoDelivery(): HasOne
    {
        return $this->hasOne(Delivery::class)->where('method', Delivery::CARGO);
    }

    public function statusCode(): string
    {
        return (string) $this->status?->code;
    }

    public function isClosed(): bool
    {
        return ServiceStatusCode::isClosed($this->statusCode());
    }

    /**
     * Ekranda gösterilecek durum adı: kargoyla teslim edilen kayıt "Teslim
     * edildi" yerine "Kargolandı" görünür (durum kodu yine `delivered`; sekme
     * ve süzgeçler değişmez). `cargoDelivery` ya da `delivery` yüklenmemişse
     * durumun kendi adı.
     */
    public function statusLabel(): ?string
    {
        if ($this->statusCode() !== ServiceStatusCode::Delivered->value) {
            return $this->status?->name;
        }

        $byCargo = match (true) {
            $this->relationLoaded('cargoDelivery') => $this->cargoDelivery !== null,
            $this->relationLoaded('delivery') => $this->delivery?->byCargo() === true,
            default => false,
        };

        return $byCargo ? self::SHIPPED_LABEL : $this->status?->name;
    }

    /** Müşterinin borcu (kuruş): dondurulmuş tutar yoksa kalem toplamı. */
    public function payable(): int
    {
        return $this->payable_amount ?? $this->total;
    }

    /** Kalan borç (kuruş); fazla ödemede negatif olabilir. */
    public function balance(): int
    {
        return $this->payable() - $this->paid_total;
    }

    #[Scope]
    protected function withStatusCode(Builder $query, string ...$codes): void
    {
        $query->whereHas('status', fn (Builder $q) => $q->whereIn('code', $codes));
    }

    /** Kapanmamış (teslim edilmemiş, iptal edilmemiş) kayıtlar. */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereHas('status', fn (Builder $q) => $q->whereNotIn('code', [
            ServiceStatusCode::Delivered->value,
            ServiceStatusCode::Cancelled->value,
        ]));
    }

    /**
     * Servis no, seri no, telefon ya da müşteri adı. Pano ve liste araması
     * aynı kapıdan geçer.
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $q) use ($term): void {
            $q->where('number', 'like', '%'.mb_strtoupper($term, 'UTF-8').'%')
                ->orWhereHas('equipment', fn (Builder $e) => $e->withTrashed()
                    ->where('serial_no', 'like', '%'.mb_strtoupper($term, 'UTF-8').'%')
                    ->orWhere('model', 'like', "%{$term}%"))
                ->orWhereHas('customer', fn (Builder $c) => $c->search($term));
        });
    }
}
