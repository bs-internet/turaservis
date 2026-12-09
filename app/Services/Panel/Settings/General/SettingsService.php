<?php

declare(strict_types=1);

namespace App\Services\Panel\Settings\General;

use App\Events\Panel\Settings\General\SettingsUpdatedEvent;
use App\Models\Setting;
use App\Models\User;
use App\Services\Support\FileService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SettingsService
{
    public const GROUP_GENERAL = 'general';

    public const GROUP_BRANDING = 'branding';

    public const GROUP_DEFAULTS = 'defaults';

    public const ADMIN_DIRECTORY = 'media';

    public const KEYS = [
        'app_name' => self::GROUP_GENERAL,
        'app_slogan' => self::GROUP_GENERAL,
        // Kurumsal bilgiler (BusinessProfile): fişte, takip sayfasında, e-postalarda ve belgelerde.
        'business_name' => self::GROUP_GENERAL,
        'business_title' => self::GROUP_GENERAL,
        'business_phone' => self::GROUP_GENERAL,
        'business_email' => self::GROUP_GENERAL,
        'business_website' => self::GROUP_GENERAL,
        'business_address' => self::GROUP_GENERAL,
        'business_city_id' => self::GROUP_GENERAL,
        'business_district_id' => self::GROUP_GENERAL,
        'business_postal_code' => self::GROUP_GENERAL,
        'business_tax_office' => self::GROUP_GENERAL,
        'business_tax_number' => self::GROUP_GENERAL,
        'receipt_terms' => self::GROUP_GENERAL,
        // Servis numarası biçimi (ServiceNumberGenerator): önek, yıl ('0' = yazılmaz), hane sayısı.
        'service_number_prefix' => self::GROUP_GENERAL,
        'service_number_year' => self::GROUP_GENERAL,
        'service_number_digits' => self::GROUP_GENERAL,
        // '1' = tespiti girilmemiş kayıt "Hazır"a geçmez (ServiceTransitions).
        'require_diagnosis' => self::GROUP_GENERAL,
        // Müşteri e-posta bildirimleri ('0' = kapalı, boş = açık).
        'notify_service_received' => self::GROUP_GENERAL,
        'notify_service_ready' => self::GROUP_GENERAL,
        'notify_service_delivered' => self::GROUP_GENERAL,
        'logo_path' => self::GROUP_BRANDING,
        'logo_dark_path' => self::GROUP_BRANDING,
        'favicon_path' => self::GROUP_BRANDING,
        'default_country_id' => self::GROUP_DEFAULTS,
        'default_currency_id' => self::GROUP_DEFAULTS,
        'default_tax_id' => self::GROUP_DEFAULTS,
        'default_language_code' => self::GROUP_DEFAULTS,
        'default_timezone' => self::GROUP_DEFAULTS,
    ];

    public const FILE_KEYS = [
        'logo_path' => 'logo',
        'logo_dark_path' => 'logo-dark',
        'favicon_path' => 'favicon',
    ];

    public function __construct(
        private readonly FileService $files,
    ) {}

    /**
     * @return array<string, string|null>
     */
    public function all(): array
    {
        $values = Setting::allCached();

        $result = [];
        foreach (array_keys(self::KEYS) as $key) {
            $result[$key] = $values[$key] ?? null;
        }

        foreach (array_keys(self::FILE_KEYS) as $key) {
            $result[str_replace('_path', '_url', $key)] = $this->files->publicUrl($result[$key]);
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function update(array $values, User $causer): void
    {
        $values = $this->storeUploadedFiles($values);
        $current = Setting::allCached();
        // Değişen ayarların adları; değişmeyen yazılmaz, iz bırakmaz.
        $fields = [];

        DB::transaction(function () use ($values, $current, &$fields) {
            foreach ($values as $key => $value) {
                if (! array_key_exists($key, self::KEYS)) {
                    continue;
                }

                if ((string) ($current[$key] ?? '') === (string) ($value ?? '')) {
                    continue;
                }

                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $value, 'group' => self::KEYS[$key]],
                );
                $fields[] = $key;
            }
        });

        if ($fields !== []) {
            SettingsUpdatedEvent::dispatch($causer, $fields);
        }
    }

    /**
     * Bir marka görselini (logo/favicon) anında yükler ve eskisini siler.
     */
    public function setAsset(string $key, UploadedFile $file, User $causer): void
    {
        $current = Setting::allCached();

        $path = $this->files->storePublicImage(
            $file,
            self::ADMIN_DIRECTORY,
            $current[$key] ?? null,
            self::FILE_KEYS[$key],
        );

        Setting::updateOrCreate(
            ['key' => $key],
            ['value' => $path, 'group' => self::KEYS[$key]],
        );

        SettingsUpdatedEvent::dispatch($causer);
    }

    /**
     * Bir marka görselini anında siler ve ayarı null'a çeker.
     */
    public function removeAsset(string $key, User $causer): void
    {
        $current = Setting::allCached();

        $this->files->deletePublicFile($current[$key] ?? null);

        Setting::updateOrCreate(
            ['key' => $key],
            ['value' => null, 'group' => self::KEYS[$key]],
        );

        SettingsUpdatedEvent::dispatch($causer);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, string|null>
     */
    private function storeUploadedFiles(array $values): array
    {
        $current = Setting::allCached();

        foreach (self::FILE_KEYS as $key => $prefix) {
            if (! ($values[$key] ?? null) instanceof UploadedFile) {
                unset($values[$key]);

                continue;
            }

            $values[$key] = $this->files->storePublicImage(
                $values[$key],
                self::ADMIN_DIRECTORY,
                $current[$key] ?? null,
                $prefix,
            );
        }

        return $values;
    }
}
