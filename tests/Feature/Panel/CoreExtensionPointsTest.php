<?php

declare(strict_types=1);

use App\Events\Panel\Equipment\EquipmentUpdatedEvent;
use App\Events\Panel\Members\MemberUpdatedEvent;
use App\Events\Panel\Service\ServiceStatusChangedEvent;
use App\Exceptions\ServiceGuardException;
use App\Models\Account;
use App\Models\Equipment;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use App\Services\Panel\Service\ServiceChargeService;
use App\Services\Panel\Service\ServiceRecordService;
use App\Support\Registry\ExtensionRegistry;
use App\Support\Registry\MenuRegistry;
use App\Support\Service\ServiceCustomerNotifier;
use App\Support\Service\ServiceStatusRegistry;
use App\Support\Service\ServiceTransitions;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Modüllerin çekirdeğe dokunmadan bağlandığı noktalar: iç menüler, durum
 * adımı formu, müşteri / cihaz formu alanları, kayıt kapsamı, sistem kalemi.
 */

beforeEach(function () {
    Notification::fake();
    $this->withoutVite();
    $this->admin = User::factory()->admin()->create();
});

function pointsRecord(User $admin, ?Account $account = null): ServiceRecord
{
    $account ??= app(AccountProvisioner::class)->ensureForUser(User::factory()->member()->create());
    $equipment = Equipment::factory()->create(['account_id' => $account->id]);
    test()->actingAs($admin)->post(route('panel.service.store'), ['equipment_id' => $equipment->id, 'complaint' => 'x']);

    return ServiceRecord::query()->where('equipment_id', $equipment->id)->sole();
}

test('modules add pages to inner menus, optionally only there', function () {
    hooks()->action('panel.menu.register', function (MenuRegistry $menu): void {
        $menu->child('panel', 'panel.tools.definitions', ['key' => 'kalite.items', 'title' => 'Kontrol Maddeleri', 'href' => '/panel/kalite']);
        // Cihazlar iç menüsü = Cihazlar menü grubu; sidebar => false yalnız iç menüde.
        $menu->add('panel', 'equipment', ['key' => 'katalog.models', 'title' => 'Modeller', 'href' => '/panel/katalog', 'sidebar' => false]);
    });

    $this->actingAs($this->admin)->get(route('panel.dashboard'))
        ->assertInertia(function (Assert $page) {
            $groups = collect($page->toArray()['props']['navigation']);
            $items = $groups->flatMap(fn (array $group) => $group['items']);

            $definitions = $items->firstWhere('key', 'panel.tools.definitions');
            $equipment = collect($groups->firstWhere('key', 'equipment')['items']);

            expect(collect($definitions['items'])->pluck('key'))->toContain('kalite.items')
                ->and($equipment->firstWhere('key', 'katalog.models')['sidebar'])->toBeFalse()
                ->and($equipment->firstWhere('key', 'panel.equipment.index')['sidebar'])->toBeTrue()
                // Profil bölümü sidebar'da görünmez, iç menüsü kayıttan.
                ->and($items->firstWhere('key', 'panel.profile')['sidebar'])->toBeFalse()
                ->and(collect($items->firstWhere('key', 'panel.settings.general')['items'])->pluck('key'))->toContain('panel.settings.general.integrations.index');
        });
});

test('a status step can ask for module fields, validated and handed to the module', function () {
    hooks()->filter('service.transition.fields', fn (bool $value, ServiceRecord $record, string $to) => $value || $to === 'ready');
    hooks()->filter('service.transition.rules', fn (array $rules, ServiceRecord $record, string $to) => $to === 'ready'
        ? [...$rules, 'extensions.kalite.ok' => ['accepted']] : $rules);

    $record = pointsRecord($this->admin);
    $this->post(route('panel.service.start', $record));

    $this->get(route('panel.service.show', $record))
        ->assertInertia(fn (Assert $page) => $page->where('transitions', fn ($transitions) => collect($transitions)->firstWhere('code', 'ready')['fields'] === true));

    $this->patch(route('panel.service.status', $record), ['status' => 'ready'])->assertSessionHasErrors('extensions.kalite.ok');

    Event::fake([ServiceStatusChangedEvent::class]);
    $this->patch(route('panel.service.status', $record), ['status' => 'ready', 'extensions' => ['kalite' => ['ok' => '1']]])->assertSessionHasNoErrors();
    Event::assertDispatched(ServiceStatusChangedEvent::class, fn ($event) => $event->input['extensions']['kalite']['ok'] === '1');
});

test('customer and equipment forms take module fields', function () {
    hooks()->filter('customer.rules', fn (array $rules) => [...$rules, 'extensions.ozel.vergi_turu' => ['required', 'string']]);
    hooks()->filter('equipment.rules', fn (array $rules) => [...$rules, 'extensions.ozel.renk' => ['nullable', 'string']]);
    hooks()->filter('equipment.form.values', fn (array $values, ?Equipment $equipment) => ['ozel' => ['renk' => 'Beyaz']]);

    $member = User::factory()->member()->create(['name' => 'Ayşe']);
    $account = app(AccountProvisioner::class)->ensureForUser($member);
    $equipment = Equipment::factory()->create(['account_id' => $account->id]);

    $this->actingAs($this->admin)
        ->put(route('panel.members.update', $member), ['type' => 'individual', 'name' => 'Ayşe'])
        ->assertSessionHasErrors('extensions.ozel.vergi_turu');

    Event::fake([MemberUpdatedEvent::class, EquipmentUpdatedEvent::class]);

    $this->put(route('panel.members.update', $member), ['type' => 'individual', 'name' => 'Ayşe', 'extensions' => ['ozel' => ['vergi_turu' => 'Şahıs']]])
        ->assertSessionHasNoErrors();
    Event::assertDispatched(MemberUpdatedEvent::class, fn ($event) => $event->input['extensions']['ozel']['vergi_turu'] === 'Şahıs');

    $this->get(route('panel.equipment.edit', $equipment))
        ->assertInertia(fn (Assert $page) => $page->where('formExtensions.ozel.renk', 'Beyaz'));

    $this->put(route('panel.equipment.update', $equipment), [
        'account_id' => $account->id, 'model' => $equipment->model, 'serial_no' => $equipment->serial_no,
        'extensions' => ['ozel' => ['renk' => 'Gri']],
    ])->assertSessionHasNoErrors();
    Event::assertDispatched(EquipmentUpdatedEvent::class, fn ($event) => $event->input['extensions']['ozel']['renk'] === 'Gri');
});

test('a module scope also hides records outside it from their pages, the dashboard and search', function () {
    $mine = pointsRecord($this->admin);
    $other = pointsRecord($this->admin);

    hooks()->action(ExtensionRegistry::HOOK, fn (ExtensionRegistry $ext) => $ext->query('service', fn ($query) => $query->whereKey($mine->id)));

    $this->get(route('panel.service.show', $mine))->assertOk();
    // Kapsam dışı kayıt "bulunamadı" sayılır (kullanıcıya anlamlı ileti, ham 404 değil).
    $this->from(route('panel.service.index'))->get(route('panel.service.show', $other))
        ->assertRedirect(route('panel.service.index'))
        ->assertSessionHas('toast.message', fn (string $message) => str_contains($message, 'bulunamadı'));
    $this->from(route('panel.service.index'))->get(route('panel.service.charges', $other))->assertRedirect(route('panel.service.index'));

    $this->get(route('panel.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->has('recent', 1)->where('recent.0.id', $mine->id));

    $this->getJson(route('panel.search', ['q' => $other->number]))->assertJsonPath('groups', []);
});

test('a module can add a system item while the record is not yet in progress', function () {
    $record = pointsRecord($this->admin);

    app(ServiceChargeService::class)->addItem($record, [
        'type' => 'labor', 'description' => 'Servis ücreti', 'quantity' => '1', 'unit_price' => '250', 'tax_rate' => '20',
    ], $this->admin, system: true);

    expect($record->refresh()->items()->count())->toBe(1)
        ->and($record->total)->toBe(30000);
});

test('modules rename, move or hide core menu items regardless of registration order', function () {
    // Modül çekirdekten önce kaydolur (paket sağlayıcıları önce çalışır); yine de etkili olur.
    hooks()->action('panel.menu.register', function (MenuRegistry $menu): void {
        $menu->update('panel', 'panel.tools.definitions.languages.index', ['title' => 'Diller ve Çeviri', 'order' => 1]);
        $menu->removeChild('panel', 'panel.tools.definitions', 'panel.tools.definitions.currencies.index');
        $menu->remove('panel', 'panel.tools.cache');
        $menu->child('panel', 'panel.tools.definitions', ['key' => 'panel.tools.definitions.taxes.index', 'title' => 'KDV Oranları', 'href' => '/panel/kdv']);
    }, 1);

    $this->actingAs($this->admin)->get(route('panel.dashboard'))
        ->assertInertia(function (Assert $page) {
            $items = collect($page->toArray()['props']['navigation'])->flatMap(fn (array $group) => $group['items']);
            $definitions = collect($items->firstWhere('key', 'panel.tools.definitions')['items']);
            $tools = collect($items->firstWhere('key', 'panel.tools')['items']);

            expect($definitions->firstWhere('key', '!=', 'panel.tools.definitions.overview')['title'])->toBe('Diller ve Çeviri')
                ->and($definitions->pluck('key'))->not->toContain('panel.tools.definitions.currencies.index')
                ->and($definitions->firstWhere('key', 'panel.tools.definitions.taxes.index')['title'])->toBe('KDV Oranları')
                ->and($tools->pluck('key'))->not->toContain('panel.tools.cache');
        });
});

test('modules add their sample data after the core sample records', function () {
    $seen = null;
    hooks()->action('database.seed.sample', function () use (&$seen): void {
        $seen = ServiceRecord::query()->count();
    }, priority: 1); // kurulu bir modülün örnek verisinden önce sayar

    $this->seed(SampleDataSeeder::class);

    expect($seen)->toBe(4);
});

test('a module status can be kept out of the manual list and entered by the module itself', function () {
    hooks()->action('service.statuses.register', fn (ServiceStatusRegistry $statuses) => $statuses
        ->add('module_hold', 'Modül bekletmesi', 'violet', 22, 'demo', manual: false));
    app(ServiceStatusRegistry::class)->sync();

    $record = pointsRecord($this->admin);
    $this->post(route('panel.service.start', $record))->assertSessionHasNoErrors();

    expect(collect(app(ServiceTransitions::class)->options($record->refresh()))->pluck('code'))->not->toContain('module_hold');

    app(ServiceRecordService::class)->changeStatus($record, 'module_hold', null, $this->admin);
    expect($record->refresh()->statusCode())->toBe('module_hold');
});

test('a module can remove an item while its own item lock is on', function () {
    $record = pointsRecord($this->admin);
    $this->post(route('panel.service.start', $record))->assertSessionHasNoErrors();
    $item = app(ServiceChargeService::class)->addItem($record, [
        'type' => 'part', 'description' => 'Pompa', 'quantity' => '1', 'unit_price' => '250', 'tax_rate' => '20',
    ], $this->admin);
    hooks()->filter('service.item.blockers', fn (array $blockers): array => [...$blockers, 'Teklif onay bekliyor.']);

    expect(fn () => app(ServiceChargeService::class)->removeItem($record, $item, $this->admin))->toThrow(ServiceGuardException::class);

    app(ServiceChargeService::class)->removeItem($record, $item, $this->admin, system: true);
    expect($record->refresh()->items()->count())->toBe(0)->and($record->total)->toBe(0);
});

test('modules reach the customer through the notifier recipient', function () {
    $member = User::factory()->member()->create();
    $account = app(AccountProvisioner::class)->ensureForUser($member);
    $record = pointsRecord($this->admin, $account);

    expect(ServiceCustomerNotifier::recipient($record)?->id)->toBe($member->id);
});
