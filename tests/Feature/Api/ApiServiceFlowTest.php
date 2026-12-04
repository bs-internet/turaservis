<?php

declare(strict_types=1);

use App\Models\EquipmentBrand;
use App\Models\EquipmentCategory;
use App\Models\ServiceRecord;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

/*
 * Servis akışı baştan sona API ile: müşteri → kabul → işleme alma → kalem →
 * hazır → tahsilat → teslim; iş kuralları API'de de geçerli.
 */

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
    $this->withToken($this->admin->createToken('test', ['read', 'write'])->plainTextToken);
});

test('a full service flow works through the API', function () {
    $category = EquipmentCategory::query()->create(['name' => 'Klima', 'status' => 'active']);
    $brand = EquipmentBrand::query()->create(['name' => 'Arçelik', 'status' => 'active']);

    $customer = $this->postJson('/api/v1/members', [
        'type' => 'individual',
        'name' => 'Ayşe Yılmaz',
        'phone' => '0532 111 22 33',
    ])->assertCreated()->assertJsonPath('data.name', 'Ayşe Yılmaz')->json('data');

    $accountId = $customer['account_id'];
    expect($accountId)->not->toBeNull();

    $this->getJson('/api/v1/service/options?serial=KL-1')->assertOk()->assertJsonPath('data.equipment_results', []);

    $record = $this->postJson('/api/v1/service', [
        'account_id' => $accountId,
        'equipment' => ['equipment_category_id' => $category->id, 'equipment_brand_id' => $brand->id, 'model' => 'X1', 'serial_no' => 'kl-1'],
        'complaint' => 'Soğutmuyor',
        'accessories' => ['Kumanda'],
    ])->assertCreated()->json('data');

    expect($record['status']['code'])->toBe('open')
        ->and($record['equipment']['serial_no'])->toBe('KL-1')
        ->and($record['tracking_url'])->toBeString();

    $id = $record['id'];

    // Kabul edilmiş kayda kalem girilmez: iş kuralı 422 döner.
    $this->postJson("/api/v1/service/{$id}/items", ['type' => 'part', 'description' => 'Gaz', 'quantity' => 1, 'unit_price' => '500', 'tax_rate' => 20])
        ->assertUnprocessable();

    $this->postJson("/api/v1/service/{$id}/start")->assertOk()->assertJsonPath('data.status.code', 'in_progress');

    $this->postJson("/api/v1/service/{$id}/diagnosis", ['finding' => 'Gaz kaçağı', 'work' => 'Gaz dolumu'])->assertCreated();
    $this->postJson("/api/v1/service/{$id}/notes", ['text' => 'Parça istendi'])->assertCreated();

    $this->postJson("/api/v1/service/{$id}/items", ['type' => 'part', 'description' => 'Gaz', 'quantity' => 1, 'unit_price' => '500', 'tax_rate' => 20])
        ->assertCreated()
        ->assertJsonPath('data.total', 60000);

    $this->patchJson("/api/v1/service/{$id}/status", ['status' => 'ready'])->assertOk()->assertJsonPath('data.status.code', 'ready');

    $this->postJson("/api/v1/service/{$id}/payments", ['amount' => '200', 'method' => 'cash'])
        ->assertCreated()
        ->assertJsonPath('data.paid_total', 20000);

    // Kalan borç var: ödeme ya da "sonra ödenecek" olmadan teslim edilmez.
    $this->postJson("/api/v1/service/{$id}/deliver", ['recipient_name' => 'Ayşe Yılmaz'])->assertUnprocessable();

    $this->postJson("/api/v1/service/{$id}/deliver", ['recipient_name' => 'Ayşe Yılmaz', 'payment_amount' => '400', 'payment_method' => 'card'])
        ->assertOk()
        ->assertJsonPath('data.status.code', 'delivered')
        ->assertJsonPath('data.balance', 0);

    $this->getJson("/api/v1/service/{$id}")->assertOk()->assertJsonCount(2, 'data.payments')->assertJsonPath('data.transitions', []);
    $this->getJson("/api/v1/service/{$id}/history")->assertOk();
    $this->getJson('/api/v1/service?status=delivered')->assertOk()->assertJsonPath('meta.total', 1);
    $this->getJson("/api/v1/service/{$id}/receipt/delivery")->assertOk()->assertHeader('Content-Type', 'application/pdf');

    expect(ServiceRecord::query()->sole()->delivered_at)->not->toBeNull();
});

test('lists, cards and definitions are readable through the API', function () {
    $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonStructure(['data' => ['stats', 'ready', 'waiting', 'recent']]);
    $this->getJson('/api/v1/search?q=ay')->assertOk();
    $this->getJson('/api/v1/members')->assertOk()->assertJsonStructure(['data', 'meta' => ['total', 'counts']]);
    $this->getJson('/api/v1/equipment')->assertOk();
    $this->getJson('/api/v1/equipment/categories')->assertOk();
    $this->getJson('/api/v1/settings/service/statuses')->assertOk()->assertJsonStructure(['data', 'meta' => ['colors']]);
    $this->getJson('/api/v1/settings/service/faults')->assertOk();
    $this->getJson('/api/v1/settings/general')->assertOk();
    $this->getJson('/api/v1/settings/general/business')->assertOk();
    $this->getJson('/api/v1/settings/general/integrations')->assertOk();
    $this->getJson('/api/v1/settings/users')->assertOk();
    $this->getJson('/api/v1/settings/roles')->assertOk();
    $this->getJson('/api/v1/settings/permissions')->assertOk();
    $this->getJson('/api/v1/tools/activity')->assertOk();
    $this->getJson('/api/v1/tools/definitions/taxes')->assertOk();
    $this->getJson('/api/v1/profile/notifications')->assertOk();
});

test('definitions can be managed through the API', function () {
    $tax = $this->postJson('/api/v1/tools/definitions/taxes', ['name' => 'KDV %10', 'rate' => 10, 'status' => 'passive'])->assertCreated()->json('data');

    $this->patchJson("/api/v1/tools/definitions/taxes/{$tax['id']}/status")->assertOk()->assertJsonPath('data.status', 'active');
    $this->putJson("/api/v1/tools/definitions/taxes/{$tax['id']}", ['name' => 'KDV %10 (indirimli)', 'rate' => 10, 'status' => 'active'])
        ->assertOk()
        ->assertJsonPath('data.name', 'KDV %10 (indirimli)');
    $this->deleteJson("/api/v1/tools/definitions/taxes/{$tax['id']}")->assertOk();
    $this->getJson('/api/v1/tools/definitions/taxes/deleted')->assertOk()->assertJsonPath('meta.total', 1);
    $this->patchJson("/api/v1/tools/definitions/taxes/deleted/{$tax['id']}")->assertOk();
});
