<?php

declare(strict_types=1);

use App\Events\Panel\Service\ServicePhotosAddedEvent;
use App\Models\Account;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use App\Support\Service\Accessories;
use App\Support\Service\ServiceTransitions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Servis akışı: kabul (cihaz üzerinden) → kalem → tahsilat → durum → teslim /
 * iptal, ve modüllerin bağlandığı geçiş/kapatma engelleri.
 */

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
});

function serviceCustomer(array $attributes = []): Account
{
    $member = User::factory()->member()->create(array_merge(['phone' => '0532 111 22 33'], $attributes));

    /** @var Account $account */
    $account = app(AccountProvisioner::class)->ensureForUser($member);
    $account->update(['title' => $member->name]);

    return $account;
}

function intakeRecord(User $admin, array $data): ServiceRecord
{
    test()->actingAs($admin)->post(route('panel.service.store'), $data)->assertSessionHasNoErrors();

    return ServiceRecord::query()->latest('received_at')->latest('number')->firstOrFail();
}

test('intake with a new device and a new customer creates both and numbers the record', function () {
    $category = EquipmentCategory::query()->create(['name' => 'Klima', 'status' => 'active']);

    $this->actingAs($this->admin)
        ->post(route('panel.service.store'), [
            'customer' => ['type' => 'individual', 'name' => 'Deneme Kişi', 'phone' => '0533 000 11 22', 'email' => ''],
            'equipment' => ['equipment_category_id' => $category->id, 'equipment_brand_id' => '', 'model' => 'X1', 'serial_no' => 'abc-1'],
            'complaint' => 'Çalışmıyor',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $record = ServiceRecord::query()->with(['equipment', 'customer.member', 'status'])->sole();

    expect($record->number)->toMatch('/^TS-\d{4}-\d{6}$/')
        ->and($record->status->code)->toBe('open')
        ->and($record->equipment->serial_no)->toBe('ABC-1')
        ->and($record->customer->title)->toBe('Deneme Kişi')
        // Kabulde açılan müşterinin üyeliği kapalıdır.
        ->and($record->customer->member->app_access_at)->toBeNull();
});

test('intake with a registered device takes the customer from the device', function () {
    $account = serviceCustomer();
    $equipment = Equipment::factory()->create(['account_id' => $account->id]);

    $record = intakeRecord($this->admin, ['equipment_id' => $equipment->id, 'complaint' => 'Ses yok']);

    expect($record->account_id)->toBe($account->id)
        ->and($record->equipment_id)->toBe($equipment->id);
});

test('a scanned serial number starts the intake from the top bar', function () {
    $account = serviceCustomer();
    Equipment::factory()->create(['account_id' => $account->id, 'serial_no' => 'TB-500']);

    // Kayıtlı cihaz: tam eşleşme gelir, sayfa onu seçili başlatır.
    $this->actingAs($this->admin)->withoutVite()->get(route('panel.service.create', ['serial' => 'tb-500']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('initialSerial', 'TB-500')
            ->where('equipmentResults.0.exact', true)
        );

    // Kayıtlı değil: sonuç yok, sayfa yeni cihaz formunu seri noyla açar.
    $this->get(route('panel.service.create', ['serial' => 'yeni-1']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('initialSerial', 'YENI-1')
            ->has('equipmentResults', 0)
            ->where('inService', null)
        );

    $this->get(route('panel.service.create'))
        ->assertInertia(fn (Assert $page) => $page->where('initialSerial', null));
});

test('a device already in service cannot get a second record', function () {
    $account = serviceCustomer();
    $equipment = Equipment::factory()->create(['account_id' => $account->id, 'serial_no' => 'AR9-100']);
    $record = intakeRecord($this->admin, ['equipment_id' => $equipment->id, 'complaint' => 'Ses yok']);

    $this->post(route('panel.service.store'), ['equipment_id' => $equipment->id, 'complaint' => 'Tekrar'])
        ->assertSessionHas('toast.type', 'warning');
    expect(ServiceRecord::query()->where('equipment_id', $equipment->id)->count())->toBe(1);

    // Serviste olan cihaz aramada çıkmaz; tam seri no okutulursa açık kayıt bildirilir.
    $this->withoutVite()->get(route('panel.service.create', ['serial' => 'ar9']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('equipmentResults', 0)
            ->where('inService', null)
        );
    $this->get(route('panel.service.create', ['serial' => 'ar9-100']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('equipmentResults', 0)
            ->where('inService.number', $record->number)
        );
    // Cihaz kartından gelince açık kayda gidilir.
    $this->get(route('panel.service.create', ['equipment' => $equipment->id]))
        ->assertRedirect(route('panel.service.show', $record));

    // Kayıt kapanınca yeni kayıt açılabilir.
    $this->post(route('panel.service.cancel', $record), ['text' => 'Vazgeçti']);
    intakeRecord($this->admin, ['equipment_id' => $equipment->id, 'complaint' => 'Yeniden arıza']);
    expect(ServiceRecord::query()->where('equipment_id', $equipment->id)->count())->toBe(2);
});

test('a registered device cannot be combined with another customer', function () {
    $equipment = Equipment::factory()->create(['account_id' => serviceCustomer()->id]);
    $other = serviceCustomer();

    $this->actingAs($this->admin)
        ->post(route('panel.service.store'), [
            'equipment_id' => $equipment->id,
            'account_id' => $other->id,
            'complaint' => 'x',
        ])
        ->assertSessionHasErrors('account_id');

    expect(ServiceRecord::query()->count())->toBe(0);
});

test('a registered serial number cannot be entered as a new device', function () {
    Equipment::factory()->create(['account_id' => serviceCustomer()->id, 'serial_no' => 'SN-1']);

    $this->actingAs($this->admin)
        ->post(route('panel.service.store'), [
            'account_id' => serviceCustomer()->id,
            'equipment' => ['equipment_category_id' => '', 'equipment_brand_id' => '', 'model' => '', 'serial_no' => 'sn-1'],
            'complaint' => 'x',
        ])
        ->assertSessionHasErrors('equipment.serial_no');
});

test('a new device needs at least one identifying field', function () {
    $this->actingAs($this->admin)
        ->post(route('panel.service.store'), [
            'account_id' => serviceCustomer()->id,
            'equipment' => ['equipment_category_id' => '', 'equipment_brand_id' => '', 'model' => '', 'serial_no' => ''],
            'complaint' => 'x',
        ])
        ->assertSessionHasErrors('equipment.model');
});

test('the serial search returns the device with its customer, exact match first', function () {
    $account = serviceCustomer(['name' => 'Ayşe Yılmaz']);
    Equipment::factory()->create(['account_id' => $account->id, 'serial_no' => 'AR9K-4471']);
    Equipment::factory()->create(['account_id' => $account->id, 'serial_no' => 'AR9K']);

    $this->actingAs($this->admin)
        ->get(route('panel.service.create', ['serial' => 'ar9k']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/service/create')
            ->has('equipmentResults', 2)
            ->where('equipmentResults.0.serial_no', 'AR9K')
            ->where('equipmentResults.0.exact', true)
            ->where('equipmentResults.0.customer.name', 'Ayşe Yılmaz')
        );
});

test('items, payments and delivery close the record with frozen totals', function () {
    $equipment = Equipment::factory()->create(['account_id' => serviceCustomer()->id]);
    $record = intakeRecord($this->admin, ['equipment_id' => $equipment->id, 'complaint' => 'Arıza']);

    $this->actingAs($this->admin);

    // Kalem yalnız iş sürerken girilir: önce işleme alınır.
    $this->post(route('panel.service.items.store', $record), [
        'type' => 'labor', 'description' => 'x', 'quantity' => '1', 'unit_price' => '1', 'tax_rate' => '20',
    ])->assertSessionHas('toast.type', 'warning');
    $this->post(route('panel.service.start', $record));

    $this->post(route('panel.service.items.store', $record), [
        'type' => 'labor', 'description' => 'İşçilik', 'quantity' => '1', 'unit_price' => '750,00', 'tax_rate' => '20',
    ])->assertSessionHasNoErrors();
    $this->post(route('panel.service.items.store', $record), [
        'type' => 'part', 'description' => 'Parça', 'quantity' => '2', 'unit_price' => '625,25', 'tax_rate' => '20',
    ])->assertSessionHasNoErrors();

    $record->refresh();
    // 750 + 1250,50 = 2000,50; %20 KDV = 400,10; toplam 2400,60.
    expect($record->subtotal)->toBe(200050)
        ->and($record->tax_total)->toBe(40010)
        ->and($record->total)->toBe(240060);

    // Tahsilat iş sürerken girilmez; teslime hazır olunca girilir.
    $this->post(route('panel.service.payments.store', $record), ['amount' => '1000', 'method' => 'cash'])
        ->assertSessionHas('toast.type', 'warning');
    expect($record->refresh()->paid_total)->toBe(0);

    $this->patch(route('panel.service.status', $record), ['status' => 'ready'])->assertSessionHasNoErrors();
    $this->post(route('panel.service.payments.store', $record), ['amount' => '1000', 'method' => 'cash'])->assertSessionHasNoErrors();
    expect($record->refresh()->balance())->toBe(140060);

    // Kalan borç teslimde sorulur: ödeme girilmeden ya da "sonra alınacak" işaretlenmeden teslim edilmez.
    $this->post(route('panel.service.deliver', $record), ['recipient_name' => 'Ayşe'])->assertSessionHasErrors('payment_amount');
    $this->post(route('panel.service.deliver', $record), ['recipient_name' => 'Ayşe', 'payment_amount' => '400', 'payment_method' => 'cash'])
        ->assertSessionHasErrors('payment_amount');
    expect($record->refresh()->paid_total)->toBe(100000);

    $this->post(route('panel.service.deliver', $record), [
        'recipient_name' => 'Ayşe', 'payment_amount' => '400', 'payment_method' => 'cash', 'unpaid' => true,
    ])->assertSessionHasNoErrors();
    expect($record->refresh()->balance())->toBe(100060);

    $record->refresh()->load('status', 'delivery', 'statusChanges');
    expect($record->status->code)->toBe('delivered')
        ->and($record->delivered_at)->not->toBeNull()
        ->and($record->delivery->recipient_name)->toBe('Ayşe')
        ->and($record->statusChanges->pluck('to_code')->all())->toBe(['open', 'in_progress', 'ready', 'delivered']);

    // Kapanmış kayda kalem eklenemez, tahsilat girilebilir.
    $this->post(route('panel.service.items.store', $record), [
        'type' => 'labor', 'description' => 'Geç', 'quantity' => '1', 'unit_price' => '1', 'tax_rate' => '20',
    ])->assertSessionHas('toast.type', 'warning');
    $this->post(route('panel.service.payments.store', $record), ['amount' => '1000,60', 'method' => 'card'])->assertSessionHasNoErrors();
    expect($record->refresh()->balance())->toBe(0);

    // Fazla tahsilat alınmaz; kapanmış kayıtta tahsilat silinemez.
    $this->post(route('panel.service.payments.store', $record), ['amount' => '10', 'method' => 'cash'])
        ->assertSessionHas('toast.message', 'Bu servisin ödenecek borcu yok.');
    $payment = $record->payments()->latest('paid_at')->firstOrFail();
    $this->delete(route('panel.service.payments.destroy', ['record' => $record, 'payment' => $payment]))
        ->assertSessionHas('toast.type', 'warning');
    expect($record->payments()->count())->toBe(3);
});

test('a payment on a ready record can be removed', function () {
    $record = intakeRecord($this->admin, [
        'equipment_id' => Equipment::factory()->create(['account_id' => serviceCustomer()->id])->id,
        'complaint' => 'x',
    ]);

    $this->actingAs($this->admin)->post(route('panel.service.start', $record));
    $this->post(route('panel.service.items.store', $record), [
        'type' => 'labor', 'description' => 'İşçilik', 'quantity' => '1', 'unit_price' => '100', 'tax_rate' => '0',
    ]);
    $this->patch(route('panel.service.status', $record), ['status' => 'ready'])->assertSessionHasNoErrors();

    $this->post(route('panel.service.payments.store', $record), ['amount' => '100', 'method' => 'cash'])
        ->assertSessionHas('toast.type', 'success');

    $payment = $record->payments()->firstOrFail();
    $this->delete(route('panel.service.payments.destroy', ['record' => $record, 'payment' => $payment]))
        ->assertSessionHas('toast.type', 'success');
    expect($record->refresh()->paid_total)->toBe(0);
});

test('closing statuses are only reachable through deliver and cancel', function () {
    $record = intakeRecord($this->admin, [
        'equipment_id' => Equipment::factory()->create(['account_id' => serviceCustomer()->id])->id,
        'complaint' => 'x',
    ]);

    $this->actingAs($this->admin)
        ->patch(route('panel.service.status', $record), ['status' => 'delivered'])
        ->assertSessionHas('toast.type', 'warning');

    $this->post(route('panel.service.cancel', $record), ['text' => 'Müşteri vazgeçti'])->assertSessionHasNoErrors();

    expect($record->refresh()->load('status')->status->code)->toBe('cancelled')
        ->and($record->cancel_reason)->toBe('Müşteri vazgeçti');
});

test('modules can block a transition and the delivery through hooks', function () {
    hooks()->filter('service.transition.blockers', fn (array $value, ServiceRecord $record, string $to) => $to === 'ready'
        ? [...$value, 'Teknisyen atanmadan hazır yapılamaz.'] : $value);
    hooks()->filter('service.closing.blockers', fn (array $value) => [...$value, 'Açık parça talebi var.']);

    $record = intakeRecord($this->admin, [
        'equipment_id' => Equipment::factory()->create(['account_id' => serviceCustomer()->id])->id,
        'complaint' => 'x',
    ]);
    $this->post(route('panel.service.start', $record));

    $this->actingAs($this->admin)
        ->get(route('panel.service.show', $record))
        ->assertInertia(fn (Assert $page) => $page
            // Çekirdek kuralı önce: teslim yalnız "Hazır" kayıtta.
            ->where('closing.deliver', 'Teslim için önce kaydı "Hazır" durumuna alın.')
            ->where('closing.cancel', 'Açık parça talebi var.')
            ->where('transitions', fn ($transitions) => collect($transitions)->firstWhere('code', 'ready')['blocked'] === 'Teknisyen atanmadan hazır yapılamaz.')
        );

    $this->patch(route('panel.service.status', $record), ['status' => 'ready'])
        ->assertSessionHas('toast.message', 'Teknisyen atanmadan hazır yapılamaz.');
    $this->post(route('panel.service.cancel', $record), ['text' => 'Vazgeçti'])
        ->assertSessionHas('toast.message', 'Açık parça talebi var.');

    expect($record->refresh()->load('status')->status->code)->toBe('in_progress');
});

test('modules can add intake rules through the filter', function () {
    hooks()->filter('service.intake.rules', fn (array $value) => [...$value, 'warranty_no' => ['required', 'string']]);

    $this->actingAs($this->admin)
        ->post(route('panel.service.store'), [
            'equipment_id' => Equipment::factory()->create(['account_id' => serviceCustomer()->id])->id,
            'complaint' => 'x',
        ])
        ->assertSessionHasErrors('warranty_no');
});

test('the service list filters by status and searches by serial number', function () {
    $equipment = Equipment::factory()->create(['account_id' => serviceCustomer()->id, 'serial_no' => 'FIND-ME']);
    intakeRecord($this->admin, ['equipment_id' => $equipment->id, 'complaint' => 'x']);
    intakeRecord($this->admin, ['equipment_id' => Equipment::factory()->create(['account_id' => serviceCustomer()->id])->id, 'complaint' => 'y']);

    $this->actingAs($this->admin)
        ->get(route('panel.service.index', ['status' => 'all', 'q' => 'find']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/service/index')
            ->has('records.data', 1)
            ->where('openCount', 2)
        );
});

test('saving a record stores accessories and photos and opens the service list; take-in opens the record', function () {
    Storage::fake('private');
    $equipment = Equipment::factory()->create(['account_id' => serviceCustomer()->id]);

    $response = $this->actingAs($this->admin)->post(route('panel.service.store'), [
        'equipment_id' => $equipment->id,
        'complaint' => 'Açılmıyor',
        'accessories' => ['Şarj aleti', ' Saat  kordonu ', '', 'şarj aleti'],
        'photos' => [UploadedFile::fake()->image('on.jpg')],
    ]);

    $record = ServiceRecord::query()->where('equipment_id', $equipment->id)->sole();
    // Kaydet: Servisler sayfası açılır.
    $response->assertRedirect(route('panel.service.index'))
        ->assertSessionHas('toast.message', "{$record->number} numaralı servis kaydı açıldı.");

    // Yeni yazılan aksesuar Aksesuarlar listesine girer ve bir sonraki kayıtta önerilir.
    $this->withoutVite()->get(route('panel.service.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('accessoryOptions', fn ($options) => collect($options)->contains('Saat kordonu'))
        );

    expect($record->accessories)->toBe(['Şarj aleti', 'Saat kordonu'])
        ->and($record->media()->count())->toBe(1);

    // Teslim yalnız "Hazır" kayıtta.
    $this->post(route('panel.service.deliver', $record), ['recipient_name' => 'X'])
        ->assertSessionHas('toast.type', 'warning');

    $this->post(route('panel.service.start', $record))->assertRedirect(route('panel.service.show', $record));
    expect($record->refresh()->load('status')->status->code)->toBe('in_progress');
});

test('the "serviste" tab lists every unclosed record, the status tab only its own', function () {
    $first = intakeRecord($this->admin, ['equipment_id' => Equipment::factory()->create(['account_id' => serviceCustomer()->id])->id, 'complaint' => 'a']);
    intakeRecord($this->admin, ['equipment_id' => Equipment::factory()->create(['account_id' => serviceCustomer()->id])->id, 'complaint' => 'b']);
    $this->post(route('panel.service.start', $first));

    $this->withoutVite()->get(route('panel.service.index'))
        ->assertInertia(fn (Assert $page) => $page->where('filters.status', 'active')->has('records.data', 2));
    $this->get(route('panel.service.index', ['status' => 'open']))
        ->assertInertia(fn (Assert $page) => $page->has('records.data', 1));
});

test('an accepted record only moves to in progress; modules can lock items', function () {
    $record = intakeRecord($this->admin, ['equipment_id' => Equipment::factory()->create(['account_id' => serviceCustomer()->id])->id, 'complaint' => 'x']);
    $transitions = app(ServiceTransitions::class);

    expect($transitions->blockers($record, 'ready'))->toBe(['Önce kaydı işleme alın.'])
        ->and(collect($transitions->options($record->refresh()))->pluck('code'))->not->toContain('open');

    $this->post(route('panel.service.start', $record));
    hooks()->filter('service.item.blockers', fn (array $value) => [...$value, 'Teklif onay bekliyor.']);

    $this->post(route('panel.service.items.store', $record), ['type' => 'labor', 'description' => 'x', 'quantity' => '1', 'unit_price' => '1', 'tax_rate' => '20'])
        ->assertSessionHas('toast.message', 'Teklif onay bekliyor.');
});

test('the record survives when its intake photos cannot be saved', function () {
    Storage::fake('private');
    // Fotoğraf adımı patlar (ör. disk dolu).
    Event::listen(ServicePhotosAddedEvent::class, fn () => throw new RuntimeException('disk dolu'));
    $equipment = Equipment::factory()->create(['account_id' => serviceCustomer()->id]);

    $response = $this->actingAs($this->admin)->post(route('panel.service.store'), [
        'equipment_id' => $equipment->id,
        'complaint' => 'x',
        'photos' => [UploadedFile::fake()->image('on.jpg')],
    ]);

    ServiceRecord::query()->where('equipment_id', $equipment->id)->sole();
    $response->assertRedirect(route('panel.service.index'))
        ->assertSessionHas('toast.type', 'warning');
});

test('editing the intake without accessories keeps them; names fold the Turkish way', function () {
    $record = intakeRecord($this->admin, [
        'equipment_id' => Equipment::factory()->create(['account_id' => serviceCustomer()->id])->id,
        'complaint' => 'x',
        'accessories' => ['SIM kart', 'sım kart', 'İnce kılıf', 'ince kılıf'],
    ]);
    expect($record->accessories)->toBe(['SIM kart', 'İnce kılıf']);

    $this->patch(route('panel.service.update', $record), ['complaint' => 'y'])->assertSessionHasNoErrors();
    expect($record->refresh()->accessories)->toBe(['SIM kart', 'İnce kılıf'])
        ->and(Accessories::suggestions()[0])->toBe('Adaptör');
});

test('the intake is edited only while the record is accepted; once in work it is fixed', function () {
    $record = intakeRecord($this->admin, [
        'equipment_id' => Equipment::factory()->create(['account_id' => serviceCustomer()->id])->id,
        'complaint' => 'x',
    ]);
    $this->post(route('panel.service.start', $record));

    $this->patch(route('panel.service.update', $record), ['complaint' => 'değişti'])->assertSessionHas('toast.type', 'warning');

    expect($record->refresh()->complaint)->toBe('x');
    $this->get(route('panel.service.show', $record))
        ->assertInertia(fn (Assert $page) => $page->where('editBlocker', 'Kayıt bilgileri yalnız "Kabul edildi" durumunda düzenlenir; kayıt işleme alındı.'));
});

test('intake can open a corporate customer with trade name and the contact who brought the device', function () {
    $this->actingAs($this->admin)
        ->post(route('panel.service.store'), [
            'customer' => [
                'type' => 'corporate', 'name' => 'Tura', 'legal_name' => 'Tura Bilişim Ltd. Şti.', 'tax_number' => '1234567890',
                'phone' => '0212 000 11 22', 'email' => '',
                'contact_name' => 'Ayşe Yılmaz', 'contact_position' => 'Satın alma', 'contact_phone' => '0532 111 22 33',
            ],
            'equipment' => ['equipment_category_id' => '', 'equipment_brand_id' => '', 'model' => 'X1', 'serial_no' => 'kur-1'],
            'complaint' => 'Çalışmıyor',
        ])
        ->assertSessionHasNoErrors();

    $account = ServiceRecord::query()->with('customer.contacts')->sole()->customer;

    expect($account->title)->toBe('Tura')
        ->and($account->legal_name)->toBe('Tura Bilişim Ltd. Şti.')
        ->and($account->tax_number)->toBe('1234567890')
        ->and($account->contacts)->toHaveCount(1)
        ->and($account->contacts[0]->position)->toBe('Satın alma');
});

test('the payments tab is a separate page and the receipt prints the trade name', function () {
    $account = serviceCustomer();
    $account->update(['legal_name' => 'Tura Bilişim Ltd. Şti.']);
    $record = intakeRecord($this->admin, [
        'equipment_id' => Equipment::factory()->create(['account_id' => $account->id])->id,
        'complaint' => 'x',
    ]);

    $this->actingAs($this->admin)
        ->get(route('panel.service.payments', $record))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/service/payments')
            ->where('paymentBlocker', 'Tahsilat, cihaz teslime hazır olduğunda girilir.')
            ->has('paymentMethods')
        );

    $this->get(route('panel.service.receipt', ['record' => $record, 'type' => 'intake']))
        ->assertOk()
        ->assertSee('Tura Bilişim Ltd. Şti.');
});

test('the equipment list carries the service count and the latest record', function () {
    $equipment = Equipment::factory()->create(['account_id' => serviceCustomer()->id]);
    $record = intakeRecord($this->admin, ['equipment_id' => $equipment->id, 'complaint' => 'x']);

    $this->actingAs($this->admin)
        ->get(route('panel.equipment.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('equipment.data.0.id', $equipment->id)
            ->where('equipment.data.0.service_records_count', 1)
            ->where('equipment.data.0.latest_service_id', $record->id)
        );
});
