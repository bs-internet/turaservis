<?php

declare(strict_types=1);

use App\Models\Activity;
use App\Models\City;
use App\Models\Country;
use App\Models\Currency;
use App\Models\District;
use App\Models\Language;
use App\Models\Setting;
use App\Models\Tax;
use App\Models\User;
use App\Support\BusinessProfile;
use App\Support\Service\ServiceNumberGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('admin can view general settings with definition options', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('panel.settings.general.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/settings/general/index')
            ->has('settings')
            ->has('countries.data')
            ->has('currencies.data')
            ->has('taxes.data')
            ->has('languages.data')
            ->has('timezones')
        );
});

test('settings seeder stores turkiye defaults', function () {
    $country = Country::query()->where('code', 'TR')->firstOrFail();
    $currency = Currency::query()->where('code', 'TRY')->firstOrFail();
    $tax = Tax::query()->where('name', 'KDV %20')->firstOrFail();

    expect(Setting::get('app_name'))->toBe('Tura Servis')
        ->and(Setting::get('default_country_id'))->toBe($country->id)
        ->and(Setting::get('default_currency_id'))->toBe($currency->id)
        ->and(Setting::get('default_tax_id'))->toBe($tax->id)
        ->and(Setting::get('default_language_code'))->toBe('tr')
        ->and(Setting::get('default_timezone'))->toBe('Europe/Istanbul');
});

test('admin can update general settings and upload branding images', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $country = Country::query()->active()->firstOrFail();
    $currency = Currency::query()->active()->firstOrFail();
    $tax = Tax::query()->active()->firstOrFail();
    $language = Language::query()->active()->firstOrFail();

    $this->actingAs($admin)
        ->post(route('panel.settings.general.update'), [
            'app_name' => 'Panel App',
            'app_slogan' => 'Operasyon merkezi',
            'logo_path' => UploadedFile::fake()->image('logo.jpg'),
            'logo_dark_path' => UploadedFile::fake()->image('logo-dark.jpeg'),
            'favicon_path' => UploadedFile::fake()->image('favicon.png'),
            'default_country_id' => $country->id,
            'default_currency_id' => $currency->id,
            'default_tax_id' => $tax->id,
            'default_language_code' => $language->code,
            'default_timezone' => 'Europe/Istanbul',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect()
        ->assertSessionHas('toast.type', 'success');

    foreach ([
        'app_name' => 'Panel App',
        'app_slogan' => 'Operasyon merkezi',
        'default_country_id' => $country->id,
        'default_currency_id' => $currency->id,
        'default_tax_id' => $tax->id,
        'default_language_code' => $language->code,
        'default_timezone' => 'Europe/Istanbul',
    ] as $key => $value) {
        $this->assertDatabaseHas('settings', [
            'key' => $key,
            'value' => $value,
        ]);
    }

    foreach (['logo_path', 'logo_dark_path', 'favicon_path'] as $key) {
        $path = Setting::query()->where('key', $key)->value('value');

        expect($path)->toBeString()->toStartWith('media/');
        Storage::disk('public')->assertExists($path);
    }

    $this->assertDatabaseHas('activity_log', [
        'log_name' => 'settings',
        'event' => 'updated',
        'causer_id' => $admin->id,
    ]);
});

test('admin can upload a branding asset immediately', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('panel.settings.general.asset.upload'), [
            'key' => 'logo_path',
            'file' => UploadedFile::fake()->image('logo.png'),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $path = Setting::get('logo_path');

    expect($path)->toBeString()->toStartWith('media/');
    Storage::disk('public')->assertExists($path);
});

test('admin can remove a branding asset immediately', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();

    Setting::updateOrCreate(
        ['key' => 'logo_path'],
        ['value' => 'media/logo-existing.png', 'group' => 'branding'],
    );
    Storage::disk('public')->put('media/logo-existing.png', 'binary');

    $this->actingAs($admin)
        ->delete(route('panel.settings.general.asset.destroy'), [
            'key' => 'logo_path',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(Setting::get('logo_path'))->toBeNull();
    Storage::disk('public')->assertMissing('media/logo-existing.png');
});

test('asset upload rejects unknown keys', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('panel.settings.general.asset.upload'), [
            'key' => 'app_name',
            'file' => UploadedFile::fake()->image('x.png'),
        ])
        ->assertSessionHasErrors('key');
});

test('branding uploads are limited to jpg jpeg and png', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('panel.settings.general.update'), [
            'logo_path' => UploadedFile::fake()->image('logo.gif'),
        ])
        ->assertSessionHasErrors('logo_path');
});

test('business details are edited on their own page', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('panel.settings.general.business.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('panel/settings/general/business'));

    $this->actingAs($admin)
        ->put(route('panel.settings.general.business.update'), [
            'business_name' => 'Örnek Teknik',
            'business_title' => 'Örnek Teknik Servis Ltd. Şti.',
            'business_phone' => '0212 000 00 00',
            'business_email' => 'servis@ornek.com',
            'business_website' => 'www.ornekteknik.com',
            'business_tax_office' => 'Kadıköy',
            'business_tax_number' => '123 456 7890',
            'business_address' => 'Kadıköy / İstanbul',
            'receipt_terms' => '90 gün içinde teslim alınmayan cihazlardan sorumlu değiliz.',
        ])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('toast.type', 'success');

    expect(Setting::query()->where('key', 'business_email')->value('value'))->toBe('servis@ornek.com')
        ->and(Setting::query()->where('key', 'business_tax_number')->value('value'))->toBe('1234567890');

    $profile = BusinessProfile::toArray();

    expect($profile['name'])->toBe('Örnek Teknik')
        ->and($profile['website'])->toBe('www.ornekteknik.com')
        ->and(BusinessProfile::taxLine($profile))->toBe('Kadıköy V.D. · 1234567890');

    $this->actingAs($admin)
        ->put(route('panel.settings.general.business.update'), ['business_tax_number' => '12345', 'business_website' => 'olmaz'])
        ->assertSessionHasErrors(['business_tax_number', 'business_website']);
});

test('the business address carries province, district and postal code', function () {
    $admin = User::factory()->admin()->create();
    $city = City::factory()->create(['name' => 'İstanbul']);
    $district = District::factory()->create(['city_id' => $city->id, 'name' => 'Kadıköy']);
    $other = District::factory()->create(['name' => 'Başka İlçe']);

    $this->actingAs($admin)
        ->get(route('panel.settings.general.business.edit', ['city_id' => $city->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('districts', fn ($districts) => collect($districts)->pluck('value')->contains($district->id)));

    // Başka ilin ilçesi ve hatalı posta kodu reddedilir.
    $this->actingAs($admin)
        ->put(route('panel.settings.general.business.update'), [
            'business_city_id' => $city->id,
            'business_district_id' => $other->id,
            'business_postal_code' => '347',
        ])
        ->assertSessionHasErrors(['business_district_id', 'business_postal_code']);

    $this->actingAs($admin)
        ->put(route('panel.settings.general.business.update'), [
            'business_address' => 'Bağdat Cad. No: 5',
            'business_city_id' => $city->id,
            'business_district_id' => $district->id,
            'business_postal_code' => '34 710',
        ])
        ->assertSessionHasNoErrors();

    $profile = BusinessProfile::toArray();

    expect($profile['street'])->toBe('Bağdat Cad. No: 5')
        ->and($profile['city'])->toBe('İstanbul')
        ->and($profile['district'])->toBe('Kadıköy')
        ->and($profile['postal_code'])->toBe('34710')
        ->and($profile['address'])->toBe("Bağdat Cad. No: 5\n34710 Kadıköy / İstanbul");

    expect(BusinessProfile::fullAddress(null, null, null, null))->toBeNull()
        ->and(BusinessProfile::fullAddress(null, null, null, 'Ankara'))->toBe('Ankara');
});

test('customer notifications are switched on their own page', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('panel.settings.general.notifications.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/settings/general/notifications')
            ->where('settings.notify_service_ready', null));

    $this->actingAs($admin)
        ->put(route('panel.settings.general.notifications.update'), [
            'notify_service_received' => '1',
            'notify_service_ready' => '0',
            'notify_service_delivered' => '1',
        ])
        ->assertSessionHasNoErrors();

    expect(Setting::query()->where('key', 'notify_service_ready')->value('value'))->toBe('0');
});

test('modules give their service settings section data through settings.service.values', function () {
    hooks()->filter('settings.service.values', fn (array $values, ?User $user) => [
        ...$values,
        'garanti' => ['days' => '30', 'user' => $user?->id],
    ]);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('panel.settings.service.settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('extensions.garanti.days', '30')
            ->where('extensions.garanti.user', $admin->id));
});

test('the service number format comes from the service settings', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('panel.settings.service.settings.update'), [
            'service_number_prefix' => 'abc',
            'service_number_year' => '0',
            'service_number_digits' => '4',
        ])
        ->assertSessionHasNoErrors();

    expect(app(ServiceNumberGenerator::class)->next())->toBe('ABC-0001')
        ->and(app(ServiceNumberGenerator::class)->next())->toBe('ABC-0002');

    $this->put(route('panel.settings.service.settings.update'), ['service_number_prefix' => 'ÇA K'])
        ->assertSessionHasErrors('service_number_prefix');

    // Değişen ayarlar günlükte adıyla durur; değişmeyen kayıt iz bırakmaz.
    $this->assertDatabaseCount('activity_log', 1);
    expect(Activity::query()->sole()->getProperty('fields'))
        ->toEqualCanonicalizing(['service_number_prefix', 'service_number_year', 'service_number_digits']);
});
