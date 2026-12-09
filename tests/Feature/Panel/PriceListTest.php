<?php

declare(strict_types=1);

use App\Models\Equipment;
use App\Models\PriceItem;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Fiyat listesi (Servis Tanımları → Fiyat Listesi): parça ve işçilik
 * fiyatlarının tek kaynağı. Kalem formunda seçilince değerler kaleme
 * kopyalanır, kalem `price_item_id` ile bağı izler; fiyat sonradan değişse de
 * geçmiş kalem değişmez.
 */

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
});

function priceListRecord(User $admin): ServiceRecord
{
    $member = User::factory()->member()->create();
    $account = app(AccountProvisioner::class)->ensureForUser($member);

    test()->actingAs($admin)->post(route('panel.service.store'), [
        'equipment_id' => Equipment::factory()->create(['account_id' => $account->id])->id,
        'complaint' => 'Açılmıyor',
    ]);
    $record = ServiceRecord::query()->sole();
    test()->post(route('panel.service.start', $record));

    return $record;
}

function priceItem(array $attributes = []): PriceItem
{
    return PriceItem::query()->create([
        'type' => 'labor',
        'name' => 'Periyodik bakım',
        'code' => 'IS-002',
        'unit_price' => 60000,
        'tax_rate' => '20',
        'status' => 'active',
        ...$attributes,
    ]);
}

test('price items are managed from service definitions', function () {
    $this->actingAs($this->admin)
        ->post(route('panel.settings.service.prices.store'), [
            'type' => 'labor', 'name' => ' Periyodik   bakım ', 'code' => 'IS-002',
            'unit_price' => '1.250,50', 'tax_rate' => '20', 'status' => 'active',
        ])
        ->assertSessionHasNoErrors();

    $item = PriceItem::query()->sole();

    expect($item->name)->toBe('Periyodik bakım')
        ->and($item->unit_price)->toBe(125050);

    // Aynı ad aynı türde bir kez; kod tekil.
    $this->post(route('panel.settings.service.prices.store'), ['type' => 'labor', 'name' => 'Periyodik bakım', 'unit_price' => '1', 'tax_rate' => '20', 'status' => 'active'])
        ->assertSessionHasErrors('name');
    $this->post(route('panel.settings.service.prices.store'), ['type' => 'part', 'name' => 'Periyodik bakım', 'code' => 'IS-002', 'unit_price' => '1', 'tax_rate' => '20', 'status' => 'active'])
        ->assertSessionHasErrors('code');

    $this->put(route('panel.settings.service.prices.update', $item), [
        'type' => 'labor', 'name' => 'Periyodik bakım', 'code' => '', 'unit_price' => '700', 'tax_rate' => '10', 'status' => 'passive',
    ])->assertSessionHasNoErrors();

    expect($item->refresh()->unit_price)->toBe(70000)
        ->and($item->code)->toBeNull()
        ->and($item->status->value)->toBe('passive');

    $this->get(route('panel.settings.service.prices.index', ['q' => 'bakım']))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('panel/settings/service/prices')->has('items.data', 1));
    $this->get(route('panel.settings.service.prices.index', ['type' => 'part']))
        ->assertInertia(fn (Assert $page) => $page->has('items.data', 0));

    $this->delete(route('panel.settings.service.prices.destroy', $item))->assertSessionHasNoErrors();

    expect(PriceItem::query()->count())->toBe(0)
        ->and(PriceItem::withTrashed()->count())->toBe(1);
});

test('an item picked from the price list copies its values and keeps the link', function () {
    $price = priceItem();
    $passive = priceItem(['name' => 'Eski fiyat', 'code' => null, 'status' => 'passive']);
    $record = priceListRecord($this->admin);

    // Kalem formunda yalnız kullanımdaki kalemler çıkar.
    $this->get(route('panel.service.charges', $record))
        ->assertInertia(fn (Assert $page) => $page
            ->has('priceItems', 1)
            ->where('priceItems.0.value', $price->id)
            ->where('priceItems.0.unit_price', 60000));

    // Gönderilmeyen alanlar listeden dolar; gönderilen değer korunur.
    $this->post(route('panel.service.items.store', $record), ['price_item_id' => $price->id, 'quantity' => '2'])
        ->assertSessionHasNoErrors();

    $item = $record->items()->sole();

    expect($item->price_item_id)->toBe($price->id)
        ->and($item->description)->toBe('Periyodik bakım')
        ->and($item->unit_price)->toBe(60000)
        ->and($item->line_total)->toBe(144000);

    // Fiyat değişse de kalem değişmez.
    $price->update(['unit_price' => 99900]);
    expect($item->refresh()->unit_price)->toBe(60000);

    // Alanı bilmeyen istemcinin güncellemesi bağı korur; boş gönderilirse kalkar.
    $this->put(route('panel.service.items.update', ['record' => $record, 'item' => $item]), [
        'type' => 'labor', 'description' => 'Periyodik bakım', 'quantity' => '2', 'unit_price' => '600', 'tax_rate' => '20',
    ])->assertSessionHasNoErrors();
    expect($item->refresh()->price_item_id)->toBe($price->id);

    $this->put(route('panel.service.items.update', ['record' => $record, 'item' => $item]), [
        'price_item_id' => '', 'type' => 'labor', 'description' => 'Periyodik bakım', 'quantity' => '2', 'unit_price' => '600', 'tax_rate' => '20',
    ])->assertSessionHasNoErrors();
    expect($item->refresh()->price_item_id)->toBeNull();

    $this->put(route('panel.service.items.update', ['record' => $record, 'item' => $item]), [
        'price_item_id' => $price->id, 'type' => 'labor', 'description' => 'Periyodik bakım', 'quantity' => '2', 'unit_price' => '600', 'tax_rate' => '20',
    ])->assertSessionHasNoErrors();

    // Pasif ya da silinmiş kalem yeni kaleme seçilemez, düzenlenen kalemin bağı ise korunur.
    $this->post(route('panel.service.items.store', $record), ['price_item_id' => $passive->id, 'quantity' => '1'])
        ->assertSessionHasErrors('price_item_id');

    $price->delete();

    $this->post(route('panel.service.items.store', $record), ['price_item_id' => $price->id, 'quantity' => '1'])
        ->assertSessionHasErrors('price_item_id');

    $this->put(route('panel.service.items.update', ['record' => $record, 'item' => $item]), [
        'price_item_id' => $price->id, 'type' => 'labor', 'description' => 'Periyodik bakım', 'quantity' => '1', 'unit_price' => '600', 'tax_rate' => '20',
    ])->assertSessionHasNoErrors();

    expect($item->refresh()->price_item_id)->toBe($price->id)
        ->and((float) $item->quantity)->toBe(1.0);

    // Elle girilen kalemin bağı yok.
    $this->post(route('panel.service.items.store', $record), ['type' => 'part', 'description' => 'Conta', 'quantity' => '1', 'unit_price' => '50', 'tax_rate' => '20'])
        ->assertSessionHasNoErrors();

    expect($record->items()->where('description', 'Conta')->value('price_item_id'))->toBeNull();
});

test('the price list is available over the api', function () {
    $token = $this->admin->createToken('test', ['read', 'write'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/v1/settings/service/prices', [
            'type' => 'part', 'name' => 'Kombi filtre seti', 'code' => 'PR-101', 'unit_price' => '320.00', 'tax_rate' => 20, 'status' => 'active',
        ])
        ->assertCreated()
        ->assertJsonPath('data.unit_price', 32000);

    $this->withToken($token)
        ->getJson('/api/v1/settings/service/prices?q=filtre')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.code', 'PR-101');

    $this->withToken($token)
        ->getJson('/api/v1/service/options')
        ->assertOk()
        ->assertJsonPath('data.price_items.0.name', 'Kombi filtre seti');
});
