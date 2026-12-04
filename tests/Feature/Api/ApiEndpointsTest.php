<?php

declare(strict_types=1);

use App\Models\Country;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

/*
 * Uç noktaların geri kalanı: parametresiz her GET uç noktası açılır; müşteri,
 * cihaz, ekip ve ayar işlemleri API ile yapılır.
 */

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
    $this->withToken($this->admin->createToken('test', ['read', 'write'])->plainTextToken);
});

test('every parameterless GET endpoint answers', function () {
    $routes = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with((string) $route->getName(), 'api.')
            && in_array('GET', $route->methods(), true)
            && $route->parameterNames() === []);

    expect($routes->count())->toBeGreaterThan(30);

    foreach ($routes as $route) {
        $this->getJson('/'.$route->uri())->assertOk();
    }
});

test('customers, contacts and equipment are managed through the API', function () {
    $customer = $this->postJson('/api/v1/members', ['type' => 'corporate', 'name' => 'Kaya Elektrik', 'tax_number' => '1234567890'])
        ->assertCreated()
        ->json('data');

    $this->putJson("/api/v1/members/{$customer['id']}", ['type' => 'corporate', 'name' => 'Kaya Elektrik Ltd.', 'tax_number' => '1234567890'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Kaya Elektrik Ltd.');

    $contact = $this->postJson("/api/v1/members/{$customer['id']}/contacts", ['name' => 'Ali Kaya', 'position' => 'Müdür'])
        ->assertCreated()
        ->json('data');
    $this->deleteJson("/api/v1/members/{$customer['id']}/contacts/{$contact['id']}")->assertOk();

    $accountId = $this->getJson("/api/v1/members/{$customer['id']}")->assertOk()->json('data.account_id');

    $equipment = $this->postJson('/api/v1/equipment', ['account_id' => $accountId, 'model' => 'Split 12', 'serial_no' => 'sp-12'])
        ->assertCreated()
        ->json('data');

    $this->putJson("/api/v1/equipment/{$equipment['id']}", ['model' => 'Split 18', 'serial_no' => 'SP-12'])
        ->assertOk()
        ->assertJsonPath('data.model', 'Split 18');

    $this->getJson("/api/v1/members/{$customer['id']}")->assertJsonCount(1, 'data.equipment');
    $this->deleteJson("/api/v1/equipment/{$equipment['id']}")->assertOk();

    // Panel kullanıcısı müşteri adresinden açılmaz.
    $this->getJson("/api/v1/members/{$this->admin->id}")->assertNotFound();
});

test('team and settings are managed through the API', function () {
    $role = $this->postJson('/api/v1/settings/roles', ['name' => 'Teknisyen', 'permissions' => []])->assertCreated()->json('data');

    $user = $this->postJson('/api/v1/settings/users', ['name' => 'Mehmet Usta', 'email' => 'usta@example.com', 'status' => 'active', 'role' => 'Teknisyen'])
        ->assertCreated()
        ->json('data');

    $this->getJson("/api/v1/settings/users/{$user['id']}")->assertOk()->assertJsonPath('data.email', 'usta@example.com');
    $this->patchJson("/api/v1/settings/users/{$user['id']}/status", ['status' => 'passive'])->assertOk();
    $this->getJson("/api/v1/settings/roles/{$role['uuid']}")->assertOk();

    // Super Admin görevi API'de de görünmez.
    $super = Role::query()->where('name', 'Super Admin')->sole();
    $this->getJson("/api/v1/settings/roles/{$super->getKey()}")->assertNotFound();

    $this->putJson('/api/v1/settings/service/settings', ['service_number_prefix' => 'KS', 'service_number_year' => '0', 'service_number_digits' => 5, 'require_diagnosis' => '1'])
        ->assertOk()
        ->assertJsonPath('data.service_number_prefix', 'KS');

    $this->putJson('/api/v1/settings/general/notifications', ['notify_service_received' => '0', 'notify_service_ready' => '1', 'notify_service_delivered' => '1'])
        ->assertOk()
        ->assertJsonPath('data.notify_service_received', '0');

    $status = $this->postJson('/api/v1/settings/service/statuses', ['name' => 'Parça bekleniyor', 'color' => 'amber'])->assertCreated()->json('data');
    $this->deleteJson("/api/v1/settings/service/statuses/{$status['id']}")->assertOk();

    $fault = $this->postJson('/api/v1/settings/service/faults', ['name' => 'Ekran kırık', 'status' => 'active'])->assertCreated()->json('data');
    $this->deleteJson("/api/v1/settings/service/damages/{$fault['id']}")->assertNotFound();
    $this->deleteJson("/api/v1/settings/service/faults/{$fault['id']}")->assertOk();
});

test('nested definitions (cities, districts) work through the API', function () {
    $country = Country::query()->firstOrCreate(['slug' => 'turkiye'], ['code' => 'TR', 'name' => 'Türkiye', 'status' => 'active']);

    $city = $this->postJson('/api/v1/tools/definitions/countries/turkiye/cities', ['country_id' => $country->id, 'code' => '99', 'name' => 'Deneme İli', 'status' => 'active'])
        ->assertCreated()
        ->json('data');

    $this->postJson('/api/v1/tools/definitions/countries/turkiye/cities/99/districts', ['city_id' => $city['id'], 'name' => 'Deneme İlçesi', 'status' => 'active'])
        ->assertCreated();

    $this->getJson('/api/v1/tools/definitions/countries/turkiye/cities/99/districts')->assertOk()->assertJsonPath('meta.total', 1);
});
