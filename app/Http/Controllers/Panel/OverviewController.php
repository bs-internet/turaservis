<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Carrier;
use App\Models\City;
use App\Models\Country;
use App\Models\Currency;
use App\Models\CustomField;
use App\Models\FaultDefinition;
use App\Models\InstalledModule;
use App\Models\Integration;
use App\Models\Language;
use App\Models\PriceItem;
use App\Models\ServiceStatus;
use App\Models\Setting;
use App\Models\Tax;
use App\Services\System\BackupService;
use App\Support\Branding;
use App\Support\Integrations\IntegrationRegistry;
use App\Support\Service\ServiceNumberGenerator;
use App\Support\Service\ServiceTransitions;
use App\Support\System\BackupMail;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Bölüm giriş sayfaları (Genel Ayarlar, Servis Tanımları, Tanımlamalar, Sistem Araçları): bölümün
 * alt sayfaları kart olarak listelenir. Kartlar `navigation`'dan (yetkiye göre
 * süzülmüş) kurulur; modülün `child()` ile eklediği sayfa kendiliğinden kart
 * olur. Her kartın durum satırı menü anahtarıyla eşlenen `summaries`'ten gelir.
 *
 * Modüller kendi kartlarına durum satırı yazmak için
 * `panel.settings.general.summaries` / `panel.settings.service.summaries` / `panel.definitions.summaries` /
 * `panel.tools.summaries` filtrelerine
 * `[menü anahtarı => ['text' => string, 'warning' => bool]]` ekler.
 */
class OverviewController extends Controller
{
    public function general(IntegrationRegistry $integrations): Response
    {
        $businessName = Setting::get('business_name');
        $taxNumber = Setting::get('business_tax_number');
        $notifications = collect(['notify_service_received', 'notify_service_ready', 'notify_service_delivered'])
            ->filter(fn (string $key): bool => Setting::get($key) !== '0')
            ->count();
        $activeIntegrations = Integration::query()
            ->where('is_active', true)
            ->pluck('key')
            ->filter(fn (string $key): bool => $integrations->has($key))
            ->count();

        $summaries = [
            'panel.settings.general.edit' => [
                'text' => Branding::name(),
            ],
            'panel.settings.general.business.edit' => blank($businessName) || blank($taxNumber)
                ? ['text' => blank($businessName) ? 'Firma adı girilmedi; belgelerde panel adı çıkar' : 'Vergi bilgisi girilmedi; fişte eksik çıkar', 'warning' => true]
                : ['text' => (string) $businessName],
            'panel.settings.general.notifications.edit' => [
                'text' => $notifications === 0 ? 'Müşteriye e-posta gitmiyor' : "3 e-postanın {$notifications} tanesi açık",
                'warning' => $notifications === 0,
            ],
            'panel.settings.general.integrations.index' => [
                'text' => $activeIntegrations === 0 ? 'Etkin entegrasyon yok' : "{$activeIntegrations} etkin entegrasyon",
            ],
            'panel.settings.general.backup.edit' => self::backupSummary(),
        ];

        return Inertia::render('panel/settings/general/overview', [
            'summaries' => self::normalize(hooks()->apply('panel.settings.general.summaries', $summaries)),
        ]);
    }

    public function service(): Response
    {
        $summaries = [
            'panel.settings.service.settings.edit' => [
                'text' => ServiceNumberGenerator::format(
                    ServiceNumberGenerator::prefix(),
                    ServiceNumberGenerator::yearly() ? (int) now()->format('Y') : null,
                    1,
                    ServiceNumberGenerator::digits(),
                ).' · '.(ServiceTransitions::requiresDiagnosis() ? 'tespit zorunlu' : 'tespit isteğe bağlı'),
            ],
            'panel.settings.service.prices.index' => [
                'text' => ($priceCount = PriceItem::query()->count()) === 0
                    ? 'Fiyat listesi boş'
                    : self::counts($priceCount, PriceItem::query()->where('status', 'active')->count(), 'kalem'),
            ],
            'panel.settings.service.faults.index' => [
                'text' => self::counts(FaultDefinition::query()->where('kind', FaultDefinition::FAULT)->count(), FaultDefinition::query()->where('kind', FaultDefinition::FAULT)->where('status', 'active')->count(), 'arıza'),
            ],
            'panel.settings.service.damages.index' => [
                'text' => self::counts(FaultDefinition::query()->where('kind', FaultDefinition::DAMAGE)->count(), FaultDefinition::query()->where('kind', FaultDefinition::DAMAGE)->where('status', 'active')->count(), 'hasar'),
            ],
            'panel.settings.service.checks.index' => [
                'text' => ($checkCount = FaultDefinition::query()->where('kind', FaultDefinition::CHECK)->count()) === 0
                    ? 'Kontrol maddesi yok; Hazır\'a geçerken bir şey sorulmaz'
                    : self::counts($checkCount, FaultDefinition::query()->where('kind', FaultDefinition::CHECK)->where('status', 'active')->count(), 'madde'),
            ],
            'panel.settings.service.fields.index' => [
                'text' => ($fieldCount = CustomField::query()->count()) === 0 ? 'Özel alan yok' : "{$fieldCount} alan",
            ],
            'panel.settings.service.statuses.index' => [
                'text' => ServiceStatus::query()->count().' durum',
            ],
        ];

        return Inertia::render('panel/settings/service/overview', [
            'summaries' => self::normalize(hooks()->apply('panel.settings.service.summaries', $summaries)),
        ]);
    }

    public function definitions(): Response
    {
        $defaultCurrency = Currency::query()->whereKey(Setting::get('default_currency_id'))->value('code');
        $defaultLanguage = Language::query()->where('code', Setting::get('default_language_code'))->value('native_name');

        $summaries = [
            'panel.tools.definitions.countries.index' => [
                'text' => Country::query()->count().' ülke · '.City::query()->count().' il',
            ],
            'panel.tools.definitions.languages.index' => [
                'text' => self::counts(Language::query()->count(), Language::query()->where('status', 'active')->count(), 'dil')
                    .($defaultLanguage ? " · varsayılan {$defaultLanguage}" : ''),
            ],
            'panel.tools.definitions.currencies.index' => [
                'text' => self::counts(Currency::query()->count(), Currency::query()->where('status', 'active')->count(), 'para birimi')
                    .($defaultCurrency ? " · varsayılan {$defaultCurrency}" : ''),
            ],
            'panel.tools.definitions.taxes.index' => [
                'text' => self::counts(Tax::query()->count(), Tax::query()->where('status', 'active')->count(), 'oran'),
            ],
            'panel.tools.definitions.carriers.index' => [
                'text' => self::counts(Carrier::query()->count(), Carrier::query()->where('status', 'active')->count(), 'firma'),
            ],
        ];

        return Inertia::render('panel/tools/definitions/overview', [
            'summaries' => self::normalize(hooks()->apply('panel.definitions.summaries', $summaries)),
        ]);
    }

    public function tools(): Response
    {
        $modules = InstalledModule::query()->count();

        $summaries = [
            'panel.tools.activity' => [
                'text' => 'Son 24 saatte '.Activity::query()->where('created_at', '>=', now()->subDay())->count().' kayıt',
            ],
            'panel.tools.cache' => [
                'text' => 'Sürücü: '.config('cache.default'),
            ],
            'panel.tools.extensions' => [
                'text' => $modules === 0 ? 'Kurulu eklenti yok' : "{$modules} eklenti kurulu",
            ],
        ];

        return Inertia::render('panel/tools/overview', [
            'summaries' => self::normalize(hooks()->apply('panel.tools.summaries', $summaries)),
        ]);
    }

    /** "12 birim · 10 aktif" biçimi. */
    public static function counts(int $total, int $active, string $noun): string
    {
        return $total === $active ? "{$total} {$noun}" : "{$total} {$noun} · {$active} aktif";
    }

    /**
     * Son yedek ve e-posta gönderimi.
     *
     * @return array{text: string, warning: bool}
     */
    private static function backupSummary(): array
    {
        $files = glob(storage_path(BackupService::DIRECTORY).DIRECTORY_SEPARATOR.'*.sql') ?: [];
        $last = $files === [] ? null : max(array_map(fn (string $file): int => (int) filemtime($file), $files));
        $lastText = $last === null ? 'Henüz yedek alınmadı' : 'Son yedek: '.CarbonImmutable::createFromTimestamp($last)->setTimezone(config('app.timezone'))->format('d.m.Y H:i');

        if (! BackupMail::active()) {
            return ['text' => $lastText.' · e-postayla gönderilmiyor', 'warning' => true];
        }

        return ['text' => $lastText, 'warning' => false];
    }

    /**
     * @param  array<string, mixed>  $summaries
     * @return array<string, array{text: string, warning: bool}>
     */
    private static function normalize(mixed $summaries): array
    {
        return collect(is_array($summaries) ? $summaries : [])
            ->filter(fn (mixed $summary): bool => is_array($summary))
            ->map(fn (array $summary): array => [
                'text' => (string) ($summary['text'] ?? ''),
                'warning' => (bool) ($summary['warning'] ?? false),
            ])
            ->all();
    }
}
