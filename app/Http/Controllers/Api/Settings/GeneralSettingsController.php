<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Settings;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Panel\Settings\General\UpdateBusinessSettingsRequest;
use App\Http\Requests\Panel\Settings\General\UpdateNotificationSettingsRequest;
use App\Http\Requests\Panel\Settings\General\UpdateSettingsRequest;
use App\Http\Requests\Panel\Settings\General\UploadSettingAssetRequest;
use App\Services\Panel\Settings\General\SettingsService;
use App\Services\Panel\Settings\Integrations\IntegrationService;
use App\Support\Branding;
use App\Support\BusinessProfile;
use DateTimeZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Genel Ayarlar: uygulama adı / görseller / varsayılanlar, kurumsal bilgiler,
 * müşteri bildirimleri ve entegrasyonlar. Yedekleme ayarları güvenlik gereği
 * yalnız panelden (Super Admin) değiştirilir.
 */
class GeneralSettingsController extends ApiController
{
    private const GENERAL_KEYS = [
        'app_name', 'app_slogan', 'logo_url', 'logo_dark_url', 'favicon_url',
        'default_country_id', 'default_currency_id', 'default_tax_id', 'default_language_code', 'default_timezone',
    ];

    private const NOTIFICATION_KEYS = ['notify_service_received', 'notify_service_ready', 'notify_service_delivered'];

    public function __construct(private readonly SettingsService $settings) {}

    public function general(): JsonResponse
    {
        return response()->json([
            'data' => $this->only(self::GENERAL_KEYS),
            'meta' => ['timezones' => DateTimeZone::listIdentifiers()],
        ]);
    }

    public function updateGeneral(UpdateSettingsRequest $request): JsonResponse
    {
        $this->settings->update($request->validated(), $this->causer($request));

        return $this->done(__('Ayarlar güncellendi.'), $this->only(self::GENERAL_KEYS));
    }

    /** Logo / koyu logo / favicon yükler (multipart: `key`, `file`). */
    public function uploadAsset(UploadSettingAssetRequest $request): JsonResponse
    {
        $this->settings->setAsset($request->validated('key'), $request->file('file'), $this->causer($request));

        return $this->done(__('Görsel güncellendi.'), $this->only(self::GENERAL_KEYS));
    }

    public function destroyAsset(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'string', Rule::in(array_keys(SettingsService::FILE_KEYS))],
        ]);

        $this->settings->removeAsset($validated['key'], $this->causer($request));

        return $this->done(__('Görsel kaldırıldı.'), $this->only(self::GENERAL_KEYS));
    }

    /** Kurumsal bilgiler (fiş, takip sayfası, e-posta ve belgelerde). */
    public function business(): JsonResponse
    {
        return response()->json([
            'data' => $this->only($this->businessKeys()),
            'meta' => ['fallback_name' => Branding::name()],
        ]);
    }

    public function updateBusiness(UpdateBusinessSettingsRequest $request): JsonResponse
    {
        $this->settings->update($request->validated(), $this->causer($request));

        return $this->done(__('Kurumsal bilgiler güncellendi.'), $this->only($this->businessKeys()));
    }

    /** Müşteriye giden e-postalar: "0" kapalı, boş / null açık. */
    public function notifications(): JsonResponse
    {
        return $this->data($this->only(self::NOTIFICATION_KEYS));
    }

    public function updateNotifications(UpdateNotificationSettingsRequest $request): JsonResponse
    {
        $this->settings->update($request->validated(), $this->causer($request));

        return $this->done(__('Bildirim ayarları güncellendi.'), $this->only(self::NOTIFICATION_KEYS));
    }

    /** Entegrasyonlar; gizli alanların değeri dönmez (`saved` yalnız kayıtlı olup olmadığını söyler). */
    public function integrations(IntegrationService $service): JsonResponse
    {
        return $this->data($service->list());
    }

    /** Entegrasyon ayarları: `config.{alan}`. */
    public function updateIntegration(Request $request, string $integration, IntegrationService $service): JsonResponse
    {
        /** @var array{config?: array<string, mixed>} $data */
        $data = $request->validate($service->rules($integration), [], $service->attributes($integration));

        $saved = $service->save($integration, $data['config'] ?? [], $this->causer($request));

        return $this->done(__(':name ayarları kaydedildi.', ['name' => $saved->name]), $this->integration($service, $integration));
    }

    /** Entegrasyonu açar / kapatır (`active`: true | false). */
    public function integrationStatus(Request $request, string $integration, IntegrationService $service): JsonResponse
    {
        $active = $request->validate(['active' => ['required', 'boolean']])['active'];

        $saved = $service->setActive($integration, (bool) $active, $this->causer($request));

        return $this->done(
            $saved->is_active ? __(':name açıldı.', ['name' => $saved->name]) : __(':name kapatıldı.', ['name' => $saved->name]),
            $this->integration($service, $integration),
        );
    }

    /** Bağlantıyı dener; başarısızsa 422 ve hata mesajı. */
    public function testIntegration(string $integration, IntegrationService $service): JsonResponse
    {
        $error = $service->test($integration);

        return $error === null
            ? $this->done(__('Bağlantı başarılı.'))
            : response()->json(['message' => $error], 422);
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, ?string>
     */
    private function only(array $keys): array
    {
        $all = $this->settings->all();

        return collect($keys)->mapWithKeys(fn (string $key): array => [$key => $all[$key] ?? null])->all();
    }

    /**
     * @return list<string>
     */
    private function businessKeys(): array
    {
        return [...array_keys(BusinessProfile::KEYS), ...BusinessProfile::LOCATION_KEYS, 'receipt_terms'];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function integration(IntegrationService $service, string $key): ?array
    {
        return collect($service->list())->firstWhere('key', $key);
    }
}
