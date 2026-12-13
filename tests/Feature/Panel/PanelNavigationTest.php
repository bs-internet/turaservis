<?php

declare(strict_types=1);

use App\Enums\UserType;
use App\Models\Role;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Support\Permissions\OwnerRole;
use App\Support\Registry\MenuRegistry;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Panel menüsünün düzeni ve servis kaydının sekme sayfaları.
 */

function panelMenu(User $user): array
{
    // Sidebar'da görünen ağaç: sidebar => false öğeler ve görünür öğesi olmayan gruplar düşer.
    $visible = fn (array $items) => collect($items)->filter(fn (array $item): bool => $item['sidebar']);

    return collect(app(MenuRegistry::class)->forArea('panel', $user))
        ->filter(fn (array $group): bool => $visible($group['items'])->isNotEmpty())
        ->mapWithKeys(fn (array $group): array => [
            $group['key'] => [
                'label' => $group['label'],
                'items' => $visible($group['items'])->mapWithKeys(fn (array $item): array => [
                    $item['title'] => $visible($item['items'])->pluck('title')->values()->all(),
                ])->all(),
            ],
        ])
        ->all();
}

test('the panel menu has a lone dashboard, a devices group and grouped tools', function () {
    OwnerRole::sync();
    $owner = User::factory()->state(['user_type' => UserType::Admin])->withRole(OwnerRole::NAME)->create();

    // Yalnız çekirdeğin grupları: kurulu bir modül kendi grubunu araya ekleyebilir.
    $menu = array_intersect_key(panelMenu($owner), array_flip(['home', 'platform', 'equipment', 'settings']));

    expect(array_keys($menu))->toBe(['home', 'platform', 'equipment', 'settings'])
        ->and($menu['home'])->toBe(['label' => '', 'items' => ['Başlangıç' => []]])
        // Kurulu bir modül Servis grubuna kendi öğesini ekleyebilir: çekirdeğinkiler sırasıyla durur.
        ->and(array_values(array_intersect(array_keys($menu['platform']['items']), $platform = ['Servis Kayıt', 'Servisler', 'Müşteriler', 'Raporlar'])))->toBe($platform)
        ->and($menu['equipment']['label'])->toBe('Cihazlar')
        ->and(array_keys($menu['equipment']['items']))->toBe(['Cihazlar', 'Kategoriler', 'Markalar', 'Aksesuarlar'])
        ->and($menu['settings']['items']['Tanımlamalar'])->toBe(['Genel Bakış', 'Bölgeler', 'Diller', 'Para Birimleri', 'Vergi Oranları', 'Kargo Firmaları'])
        // Kurulu bir modül Servis Tanımları'na kendi sayfasını ekleyebilir: çekirdeğinkiler sırasıyla durur.
        ->and(array_values(array_intersect($menu['settings']['items']['Servis Tanımları'], $core = ['Genel Bakış', 'Servis Ayarları', 'Tanımlı Arızalar', 'Tanımlı Hasarlar', 'Özel Alanlar', 'Servis Durumları'])))->toBe($core)
        ->and($menu['settings']['items']['Sistem Araçları'])->toBe(['Genel Bakış', 'Etkinlik Kayıtları', 'Önbellek Yönetimi', 'Eklentiler'])
        ->and(array_keys($menu['settings']['items']))->not->toContain('Eklentiler');
});

test('the mobile bar items come from the menu registry and follow permissions', function () {
    OwnerRole::sync();
    $owner = User::factory()->state(['user_type' => UserType::Admin])->withRole(OwnerRole::NAME)->create();
    Role::query()->create(['name' => 'Kabul', 'guard_name' => 'web']);
    $staff = User::factory()->state(['user_type' => UserType::Admin])->withRole('Kabul')->create();

    $mobile = fn (User $user): array => collect(app(MenuRegistry::class)->forArea('panel', $user))
        ->flatMap(fn (array $group): array => $group['items'])
        ->filter(fn (array $item): bool => $item['mobile'] !== null)
        // Kurulu bir modül kendi sekmesini ekleyebilir; burada çekirdeğinkiler denetlenir.
        ->filter(fn (array $item): bool => in_array($item['key'], ['panel.dashboard', 'panel.service.create', 'panel.service.index', 'panel.members.index'], true))
        ->mapWithKeys(fn (array $item): array => [$item['key'] => $item['mobile']])
        ->all();

    expect($mobile($owner))->toBe([
        'panel.dashboard' => 'tab',
        'panel.service.create' => 'primary',
        'panel.service.index' => 'tab',
        'panel.members.index' => 'tab',
    ])->and($mobile($staff))->toBe(['panel.dashboard' => 'tab']);
});

test('a menu group whose children are all hidden is not shown', function () {
    Role::query()->create(['name' => 'Kabul', 'guard_name' => 'web']);
    $staff = User::factory()->state(['user_type' => UserType::Admin])->withRole('Kabul')->create();

    $menu = panelMenu($staff);

    expect(array_keys($menu))->toBe(['home']);
});

test('every service record tab is its own page with the shared header', function (string $route, string $component) {
    Notification::fake();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('panel.service.store'), [
        'customer' => ['type' => 'individual', 'name' => 'Deneme Kişi', 'phone' => '0533 000 11 22', 'email' => ''],
        'equipment' => ['equipment_category_id' => '', 'equipment_brand_id' => '', 'model' => 'X1', 'serial_no' => ''],
        'complaint' => 'Çalışmıyor',
    ])->assertSessionHasNoErrors();
    $record = ServiceRecord::query()->sole();

    $this->actingAs($admin)
        ->get(route($route, $record))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('record.data.number', $record->number)
            ->has('transitions')
            ->has('closing')
            ->has('trackingUrl'));
})->with([
    'genel' => ['panel.service.show', 'panel/service/show'],
    'işlem ve tahsilat' => ['panel.service.charges', 'panel/service/charges'],
    'notlar' => ['panel.service.notes', 'panel/service/notes'],
    'geçmiş' => ['panel.service.history', 'panel/service/history'],
]);

test('categories, brands and service statuses open at their new addresses', function (string $route, string $url, string $component) {
    $admin = User::factory()->admin()->create();

    expect(route($route, absolute: false))->toBe($url);

    $this->actingAs($admin)
        ->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    'kategoriler' => ['panel.equipment.categories.index', '/panel/equipment/categories', 'panel/equipment/categories'],
    'markalar' => ['panel.equipment.brands.index', '/panel/equipment/brands', 'panel/equipment/brands'],
    'servis durumları' => ['panel.settings.service.statuses.index', '/panel/settings/service/statuses', 'panel/settings/service/statuses'],
]);
