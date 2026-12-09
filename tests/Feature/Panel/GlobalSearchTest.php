<?php

declare(strict_types=1);

use App\Models\Equipment;
use App\Models\Permission;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use App\Support\Registry\SearchRegistry;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
});

test('the global search finds records, customers and devices', function () {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->member()->create(['name' => 'Ayşe Yılmaz', 'phone' => '0532 111 22 33']);
    $account = app(AccountProvisioner::class)->ensureForUser($member);
    $account->update(['title' => 'Ayşe Yılmaz']);
    $equipment = Equipment::factory()->create(['account_id' => $account->id, 'serial_no' => 'AR9K-4471']);
    $this->actingAs($admin)->post(route('panel.service.store'), ['equipment_id' => $equipment->id, 'complaint' => 'x']);

    $this->getJson(route('panel.search', ['q' => 'ar9k']))
        ->assertOk()
        ->assertJsonPath('groups.0.key', 'service')
        ->assertJsonPath('groups.1.key', 'equipment');

    $this->getJson(route('panel.search', ['q' => '0532 111']))
        ->assertJsonPath('groups.1.key', 'customers')
        ->assertJsonPath('groups.1.items.0.title', 'Ayşe Yılmaz');

    $this->getJson(route('panel.search', ['q' => 'a']))->assertJsonPath('groups', []);
});

test('sources follow permissions and modules can add their own', function () {
    $user = User::factory()->create(['user_type' => 'admin']);
    $user->givePermissionTo(Permission::findOrCreate('panel.equipment.show', 'web'));

    hooks()->action(SearchRegistry::HOOK, fn (SearchRegistry $search) => $search->add(
        'parts', 'Parçalar', 'panel.equipment.show',
        fn (string $term) => [['title' => "Parça {$term}", 'url' => '/panel/parts/1']],
        order: 5,
    ));
    Equipment::factory()->create(['serial_no' => 'XYZ-1']);

    $this->actingAs($user)->getJson(route('panel.search', ['q' => 'xyz']))
        ->assertOk()
        ->assertJsonPath('groups.0.key', 'parts')
        ->assertJsonPath('groups.1.key', 'equipment')
        ->assertJsonCount(2, 'groups');
});
