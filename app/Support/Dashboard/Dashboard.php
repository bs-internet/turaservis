<?php

declare(strict_types=1);

namespace App\Support\Dashboard;

use App\Enums\ServiceStatusCode;
use App\Models\EquipmentBrand;
use App\Models\EquipmentCategory;
use App\Models\ServiceRecord;
use App\Models\Setting;
use App\Support\Money;
use App\Support\Phone\PhoneNumber;
use App\Support\Registry\ExtensionRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Servis panosu: sayılar, teslim bekleyenler, işleme alınmayı bekleyenler, son kabuller ve
 * ilk kurulumda "Başlarken" adımları.
 *
 * Modüller bağlanır:
 * - `panel.dashboard.stats` filtresi: sayı kartı ekler
 *   (`['key', 'title', 'value', 'href' => ?string, 'hint' => ?string]`).
 * - `panel.onboarding.steps` filtresi: Başlarken adımı ekler
 *   (`['key', 'title', 'description', 'href', 'done' => bool]`).
 * - Ön yüzde `panel.dashboard.widgets` yuvası (Slot) kendi bileşenleri için.
 */
final class Dashboard
{
    public function __construct(private readonly ExtensionRegistry $extensions) {}

    /**
     * Panonun verisi: panel (Inertia) ve API (`GET /api/v1/dashboard`) aynı veriyi kullanır.
     *
     * @return array<string, mixed>
     */
    public function data(Request $request): array
    {
        $extensions = $this->extensions;
        $today = now()->startOfDay();

        // Modül kapsamı (ör. Ekip: teknisyen yalnız kendi kayıtları) panoda da geçerli.
        $records = fn (): Builder => $extensions->applyScope('service', ServiceRecord::query(), $request);
        $openQuery = fn (): Builder => $records()->open();

        $stats = [
            [
                'key' => 'open',
                'title' => 'Açık servis',
                'value' => (string) $openQuery()->count(),
                'href' => route('panel.service.index', ['status' => 'active']),
                'hint' => null,
            ],
            [
                'key' => 'ready',
                'title' => 'Teslim bekleyen',
                'value' => (string) $records()->withStatusCode(ServiceStatusCode::Ready->value)->count(),
                'href' => route('panel.service.index', ['status' => ServiceStatusCode::Ready->value]),
                'hint' => 'Hazır, müşteri bekleniyor',
            ],
            [
                'key' => 'waiting',
                'title' => 'İşleme alınmayı bekleyen',
                'value' => (string) $records()->withStatusCode(ServiceStatusCode::Open->value)->count(),
                'href' => route('panel.service.index', ['status' => ServiceStatusCode::Open->value]),
                'hint' => 'Kabul edildi, işleme alınmadı',
            ],
            [
                'key' => 'today',
                'title' => 'Bugün',
                'value' => $records()->where('received_at', '>=', $today)->count()
                    .' / '.$records()->where('delivered_at', '>=', $today)->count(),
                'href' => null,
                'hint' => 'Kayıt / teslim',
            ],
            [
                'key' => 'receivable',
                'title' => 'Tahsil edilecek',
                'value' => Money::format($this->receivable($records())),
                'href' => null,
                'hint' => 'İptal dışı kayıtların kalan borcu',
            ],
        ];

        /** @var list<array<string, mixed>> $stats */
        $stats = hooks()->apply('panel.dashboard.stats', $stats, $request->user());

        $relations = ['status', 'cargoDelivery:id,service_record_id', 'customer.member', 'equipment.brand:id,name', 'equipment.category:id,name'];

        return [
            'stats' => array_values($stats),
            'ready' => $records()->with($relations)
                ->withStatusCode(ServiceStatusCode::Ready->value)
                ->oldest('received_at')->limit(8)->get()
                ->map(fn (ServiceRecord $record): array => $this->row($record))->values(),
            // En eski kabul önce: sırası gelen cihaz.
            'waiting' => $records()->with($relations)
                ->withStatusCode(ServiceStatusCode::Open->value)
                ->oldest('received_at')->limit(8)->get()
                ->map(fn (ServiceRecord $record): array => $this->row($record))->values(),
            'recent' => $records()->with($relations)
                ->latest('received_at')->limit(8)->get()
                ->map(fn (ServiceRecord $record): array => $this->row($record))->values(),
            'onboarding' => $this->onboarding($request),
        ];
    }

    /** İptal edilmemiş kayıtlarda kalan borç toplamı (kuruş). */
    /**
     * @param  Builder<ServiceRecord>  $query
     */
    private function receivable(Builder $query): int
    {
        return (int) $query
            ->whereNull('cancelled_at')
            ->selectRaw('coalesce(sum(coalesce(payable_amount, total) - paid_total), 0) as aggregate')
            ->whereRaw('coalesce(payable_amount, total) > paid_total')
            ->value('aggregate');
    }

    /**
     * @return array<string, mixed>
     */
    private function row(ServiceRecord $record): array
    {
        $member = $record->customer?->member;

        return [
            'id' => $record->id,
            'number' => $record->number,
            'status' => ['name' => $record->statusLabel(), 'color' => $record->status?->color],
            'customer' => (string) ($record->customer?->title ?? $member?->name),
            'phone' => PhoneNumber::format($member?->phone),
            'equipment' => $record->equipment?->label(),
            'received_at' => $record->received_at?->toIso8601String(),
            'balance' => $record->balance() > 0 ? Money::format($record->balance()) : null,
        ];
    }

    /**
     * Başlarken: ilk kurulumda yapılacaklar. Hepsi tamamlanınca pano bölümü
     * gizler.
     *
     * @return list<array<string, mixed>>
     */
    private function onboarding(Request $request): array
    {
        $settings = Setting::allCached();

        $steps = [
            [
                'key' => 'business',
                'title' => 'İşletme bilgilerini girin',
                'description' => 'Telefon ve adres fişte ve müşterinin takip sayfasında görünür.',
                'href' => route('panel.settings.general.business.edit'),
                'done' => filled($settings['business_phone'] ?? null) || filled($settings['business_address'] ?? null),
            ],
            [
                'key' => 'logo',
                'title' => 'Logonuzu yükleyin',
                'description' => 'Fişin, e-postaların ve takip sayfasının başında yer alır.',
                'href' => route('panel.settings.general.edit'),
                'done' => filled($settings['logo_path'] ?? null),
            ],
            [
                'key' => 'categories',
                'title' => 'Cihaz kategorilerini tanımlayın',
                'description' => 'Ör. Beyaz eşya › Buzdolabı. Kayıtta ve listelerde süzgeç olur.',
                'href' => route('panel.equipment.categories.index'),
                'done' => EquipmentCategory::query()->exists(),
            ],
            [
                'key' => 'brands',
                'title' => 'Markaları ekleyin',
                'description' => 'Servis verdiğiniz markalar.',
                'href' => route('panel.equipment.brands.index'),
                'done' => EquipmentBrand::query()->exists(),
            ],
            [
                'key' => 'first_service',
                'title' => 'İlk servis kaydını açın',
                'description' => 'Seri numarasını okutun, müşteriyi ekleyin, arızayı yazın.',
                'href' => route('panel.service.create'),
                'done' => ServiceRecord::query()->withTrashed()->exists(),
            ],
        ];

        /** @var list<array<string, mixed>> $steps */
        $steps = hooks()->apply('panel.onboarding.steps', $steps, $request->user());

        return array_values($steps);
    }
}
