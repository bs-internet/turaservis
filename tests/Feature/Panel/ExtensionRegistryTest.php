<?php

declare(strict_types=1);

use App\Enums\UserType;
use App\Events\Panel\Service\ServiceDeliveredEvent;
use App\Events\Panel\Service\ServiceItemAddedEvent;
use App\Events\Panel\Service\ServiceItemRemovedEvent;
use App\Events\Panel\Service\ServiceItemUpdatedEvent;
use App\Events\Panel\Service\ServiceRecordCreatedEvent;
use App\Models\Account;
use App\Models\Equipment;
use App\Models\Permission;
use App\Models\ServiceItem;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use App\Support\Registry\ExtensionRegistry;
use App\Support\Service\ServiceTrackingLink;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\PermissionRegistrar;

/*
 * Modüllerin servis / müşteri / cihaz ekranlarına çekirdeğe dokunmadan
 * eklediği parçalar (ExtensionRegistry) ve form kancaları.
 */

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
});

function extCustomer(string $name = 'Ayşe Yılmaz'): Account
{
    $member = User::factory()->member()->create(['name' => $name, 'phone' => '0532 111 22 33']);

    /** @var Account $account */
    $account = app(AccountProvisioner::class)->ensureForUser($member);
    $account->update(['title' => $name]);

    return $account;
}

function extRecord(User $admin, ?Account $customer = null, array $extra = []): ServiceRecord
{
    $equipment = Equipment::factory()->create(['account_id' => ($customer ?? extCustomer())->id]);

    test()->actingAs($admin)
        ->post(route('panel.service.store'), ['equipment_id' => $equipment->id, 'complaint' => 'Arıza', ...$extra])
        ->assertSessionHasNoErrors();

    return ServiceRecord::query()->latest('received_at')->latest('number')->firstOrFail();
}

function extensions(callable $register): void
{
    hooks()->action(ExtensionRegistry::HOOK, $register);
}

test('modules add a tab and data to every service record page', function () {
    extensions(function (ExtensionRegistry $ext): void {
        $ext->tab('service', 'quotes', 'Teklifler', 'panel.service.history', icon: 'fileText', order: 25, count: fn (ServiceRecord $record) => 3);
        $ext->detail('service', 'quotes', fn (ServiceRecord $record) => ['total' => 42, 'number' => $record->number]);
    });

    $record = extRecord($this->admin);

    foreach (['show', 'charges', 'notes', 'history'] as $page) {
        $this->get(route("panel.service.{$page}", $record))
            ->assertInertia(fn (Assert $inertia) => $inertia
                ->where('extensionTabs.0.title', 'Teklifler')
                ->where('extensionTabs.0.href', route('panel.service.history', $record))
                ->where('extensionTabs.0.count', 3)
                ->where('extensionTabs.0.order', 25)
                ->where('extensions.quotes.total', 42)
                ->where('extensions.quotes.number', $record->number)
            );
    }
});

test('a module tab is hidden from users without its route permission', function () {
    extensions(function (ExtensionRegistry $ext): void {
        $ext->tab('service', 'history', 'Geçmiş 2', 'panel.service.history');
        // Kaydı olmayan rota (modül kapalı) sayfayı bozmaz.
        $ext->tab('service', 'missing', 'Yok', 'panel.module.missing');
    });

    $record = extRecord($this->admin);

    foreach (['panel.service.show', 'panel.service.history'] as $name) {
        Permission::findOrCreate($name, 'web');
    }

    $technician = User::factory()->create(['user_type' => UserType::Admin]);
    $technician->givePermissionTo('panel.service.show');

    $this->actingAs($technician)->get(route('panel.service.show', $record))
        ->assertInertia(fn (Assert $inertia) => $inertia->where('extensionTabs', []));

    $technician->givePermissionTo('panel.service.history');
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $this->actingAs($technician->fresh())->get(route('panel.service.show', $record))
        ->assertInertia(fn (Assert $inertia) => $inertia->has('extensionTabs', 1)->where('extensionTabs.0.key', 'history'));
});

test('page tabs are only for service records', function () {
    app(ExtensionRegistry::class)->tab('customer', 'x', 'X', 'panel.dashboard');
})->throws(InvalidArgumentException::class);

test('modules add columns, filters, a query scope and row actions to the service list', function () {
    $ayse = extCustomer('Ayşe Yılmaz');
    $mehmet = extCustomer('Mehmet Kaya');
    $first = extRecord($this->admin, $ayse);
    $second = extRecord($this->admin, $mehmet);
    extRecord($this->admin, extCustomer('Gizli Müşteri'));

    extensions(function (ExtensionRegistry $ext) use ($ayse, $mehmet): void {
        // Modülün "kapsamı": Gizli Müşteri'nin kaydı hiçbir listede görünmez.
        $ext->query('service', fn (Builder $query) => $query->whereIn('account_id', [$ayse->id, $mehmet->id]));
        $ext->column('service', 'owner', 'Sahibi', fn (ServiceRecord $record) => $record->customer?->title);
        $ext->filter('service', 'owner', 'Sahibi', [
            ['value' => $ayse->id, 'label' => 'Ayşe'],
            ['value' => $mehmet->id, 'label' => 'Mehmet'],
        ], fn (Builder $query, string $value) => $query->where('account_id', $value));
        $ext->action('service', 'history', 'Geçmiş', 'panel.service.history', icon: 'activity');
    });

    $this->get(route('panel.service.index', ['status' => 'all']))
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->has('records.data', 2)
            ->where('openCount', 2)
            ->where('extensions.columns', fn ($columns) => collect($columns)->contains(['key' => 'owner', 'title' => 'Sahibi']))
            // Kurulu modüllerin süzgeçleri de listede olabilir: anahtarla bakılır.
            ->where('extensions.filters', fn ($filters) => collect($filters)->firstWhere('key', 'owner')['value'] === '')
            ->where('extensions.hasActions', true)
            ->where("rowExtensions.{$first->id}.columns.owner", 'Ayşe Yılmaz')
            ->where("rowExtensions.{$first->id}.actions.0.href", route('panel.service.history', $first))
        );

    $this->get(route('panel.service.index', ['status' => 'all', 'x_owner' => $mehmet->id]))
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->has('records.data', 1)
            ->where('records.data.0.id', $second->id)
            ->where('extensions.filters', fn ($filters) => collect($filters)->firstWhere('key', 'owner')['value'] === $mehmet->id)
        );
});

test('customer and equipment lists and cards take module columns and data', function () {
    $customer = extCustomer('Ayşe Yılmaz');
    $record = extRecord($this->admin, $customer);
    $member = $customer->member;

    extensions(function (ExtensionRegistry $ext): void {
        $ext->column('customer', 'code', 'Kod', fn (Account $account) => $account->code);
        $ext->column('equipment', 'serial', 'Seri', fn (Equipment $equipment) => 'S-'.$equipment->id);
        $ext->detail('customer', 'balance', fn (Account $account) => ['title' => $account->title]);
        $ext->detail('equipment', 'warranty', fn (Equipment $equipment) => ['until' => '2027-01-01']);
        $ext->detail('tracking', 'quote', fn (ServiceRecord $record) => ['code' => 'ONAY-'.$record->number]);
        $ext->detail('app-service', 'quote', fn (ServiceRecord $record) => ['pending' => true]);
    });

    $this->get(route('panel.members.index'))
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->where('extensions.columns.0.key', 'code')
            ->where("rowExtensions.{$member->id}.columns.code", $customer->code)
        );

    $this->get(route('panel.members.show', $member))
        ->assertInertia(fn (Assert $inertia) => $inertia->where('extensions.balance.title', 'Ayşe Yılmaz'));

    $this->get(route('panel.equipment.index'))
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->where("rowExtensions.{$record->equipment_id}.columns.serial", 'S-'.$record->equipment_id));

    $this->get(route('panel.equipment.show', $record->equipment_id))
        ->assertInertia(fn (Assert $inertia) => $inertia->where('extensions.warranty.until', '2027-01-01'));

    auth()->logout();
    $this->post(ServiceTrackingLink::url($record), ['code' => $record->refresh()->tracking_code]);
    $this->get(ServiceTrackingLink::url($record))
        ->assertInertia(fn (Assert $inertia) => $inertia->where('extensions.quote.code', 'ONAY-'.$record->number));

    $member->forceFill(['app_access_at' => now()])->save();
    $this->actingAs($member)
        ->get(route('app.services.show', $record))
        ->assertInertia(fn (Assert $inertia) => $inertia->where('extensions.quote.pending', true));
});

test('module fields on intake, items and delivery are validated and reach the module', function () {
    hooks()->filter('service.intake.rules', fn (array $rules) => [...$rules, 'extensions.hasar.notu' => ['required', 'string', 'max:20']]);
    hooks()->filter('service.item.rules', fn (array $rules) => [...$rules, 'extensions.depo.urun' => ['nullable', 'string']]);
    hooks()->filter('service.deliver.rules', fn (array $rules) => [...$rules, 'extensions.aksesuar.tamam' => ['accepted']]);

    $equipment = Equipment::factory()->create(['account_id' => extCustomer()->id]);

    $this->actingAs($this->admin)
        ->post(route('panel.service.store'), ['equipment_id' => $equipment->id, 'complaint' => 'Arıza'])
        ->assertSessionHasErrors('extensions.hasar.notu');

    Event::fake([
        ServiceRecordCreatedEvent::class,
        ServiceItemAddedEvent::class,
        ServiceItemUpdatedEvent::class,
        ServiceDeliveredEvent::class,
    ]);

    $this->post(route('panel.service.store'), [
        'equipment_id' => $equipment->id,
        'complaint' => 'Arıza',
        'extensions' => ['hasar' => ['notu' => 'Ekran çizik']],
    ])->assertSessionHasNoErrors();

    Event::assertDispatched(ServiceRecordCreatedEvent::class, fn ($event) => $event->input['extensions']['hasar']['notu'] === 'Ekran çizik');

    $record = ServiceRecord::query()->latest('received_at')->firstOrFail();
    $this->post(route('panel.service.start', $record));
    $item = ['type' => 'labor', 'description' => 'İşçilik', 'quantity' => '1', 'unit_price' => '100', 'tax_rate' => '20'];

    $this->post(route('panel.service.items.store', $record), [...$item, 'extensions' => ['depo' => ['urun' => 'P-1']]])->assertSessionHasNoErrors();
    Event::assertDispatched(ServiceItemAddedEvent::class, fn ($event) => $event->input['extensions']['depo']['urun'] === 'P-1');

    // Kalemin kendisi değişmese de modül alanı değiştiyse bildirilir.
    $saved = $record->items()->firstOrFail();
    $this->put(route('panel.service.items.update', [$record, $saved]), [...$item, 'extensions' => ['depo' => ['urun' => 'P-2']]])->assertSessionHasNoErrors();
    Event::assertDispatched(ServiceItemUpdatedEvent::class, fn ($event) => $event->input['extensions']['depo']['urun'] === 'P-2');

    $this->patch(route('panel.service.status', $record), ['status' => 'ready']);

    $this->post(route('panel.service.deliver', $record), ['recipient_name' => 'Ayşe'])->assertSessionHasErrors('extensions.aksesuar.tamam');
    $this->post(route('panel.service.deliver', $record), ['recipient_name' => 'Ayşe', 'payment_amount' => '120', 'payment_method' => 'cash', 'extensions' => ['aksesuar' => ['tamam' => '1']]])->assertSessionHasNoErrors();
    Event::assertDispatched(ServiceDeliveredEvent::class, fn ($event) => $event->input['extensions']['aksesuar']['tamam'] === '1');
});

test('the item edit form gets module values per item and removal reports the removed item', function () {
    hooks()->filter('service.item.form.values', fn (array $values, ServiceItem $item) => [
        ...$values,
        'depo' => ['urun' => 'P-'.$item->description],
    ]);

    $record = extRecord($this->admin);
    $this->actingAs($this->admin)->post(route('panel.service.start', $record));
    $this->post(route('panel.service.items.store', $record), ['type' => 'part', 'description' => 'Ekran', 'quantity' => '2', 'unit_price' => '100', 'tax_rate' => '20'])
        ->assertSessionHasNoErrors();
    $item = $record->items()->firstOrFail();

    $this->get(route('panel.service.charges', $record))
        ->assertInertia(fn (Assert $page) => $page
            ->where("itemExtensions.{$item->id}.depo.urun", 'P-Ekran'));

    Event::fake([ServiceItemRemovedEvent::class]);

    $this->delete(route('panel.service.items.destroy', [$record, $item]))->assertSessionHasNoErrors();

    Event::assertDispatched(ServiceItemRemovedEvent::class, fn ($event) => $event->description === 'Ekran'
        && $event->item['id'] === $item->id
        && $event->item['type'] === 'part'
        && (float) $event->item['quantity'] === 2.0);
});

test('modules can register public routes through web.routes.register', function () {
    expect(file_get_contents(base_path('routes/web.php')))->toContain("hooks()->do('web.routes.register')");
});
