<?php

declare(strict_types=1);

use App\Enums\CustomerType;
use App\Enums\UserStatus;
use App\Models\User;
use App\Notifications\Panel\Members\MemberEmailChangeRequestedNotification;
use App\Notifications\Panel\Members\MemberEmailVerifiedNotification;
use App\Notifications\Panel\Members\MemberStatusUpdatedNotification;
use App\Notifications\Panel\Members\MemberWelcomeNotification;
use App\Services\Account\AccountProvisioner;
use App\Services\Panel\Members\MemberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

test('panel members page lists only member users', function () {
    $viewer = User::factory()->admin()->create();
    $member = User::factory()->member()->create([
        'name' => 'Needle Member',
    ]);
    User::factory()->admin()->create([
        'name' => 'Needle Admin',
    ]);

    $this->actingAs($viewer)
        ->get(route('panel.members.index', ['q' => 'Needle']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/members/index')
            ->has('users.data', 1)
            ->where('users.data.0.id', $member->id)
            ->where('users.data.0.user_type', 'member')
        );
});

test('the customer list tabs carry counts like the service status tabs', function () {
    $viewer = User::factory()->admin()->create();
    $provisioner = app(AccountProvisioner::class);
    // Tohum verisindeki üyeler taban sayıyı oluşturur.
    $before = app(MemberService::class)->tabCounts();

    $individual = User::factory()->member()->create(['app_access_at' => now()]);
    $provisioner->ensureForUser($individual)->forceFill(['type' => CustomerType::Individual->value])->save();

    $corporate = User::factory()->member()->create(['app_access_at' => null]);
    $provisioner->ensureForUser($corporate)->forceFill(['type' => CustomerType::Corporate->value])->save();

    $this->actingAs($viewer)
        ->get(route('panel.members.index', ['type' => 'corporate']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', $before['corporate'] + 1)
            ->where('tabCounts.all', $before['all'] + 2)
            ->where('tabCounts.individual', $before['individual'] + 1)
            ->where('tabCounts.corporate', $before['corporate'] + 1)
            ->where('tabCounts.member', $before['member'] + 1)
        );
});

test('panel member detail includes activity and session logs', function () {
    $viewer = User::factory()->admin()->create();
    $member = User::factory()->member()->create();
    $userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36';

    activity('profile')
        ->causedBy($member)
        ->performedOn($member)
        ->event('updated')
        ->log('Profile updated');

    $member->authentications()->create([
        'ip_address' => '127.0.0.1',
        'user_agent' => $userAgent,
        'login_at' => now(),
    ]);

    $this->actingAs($viewer)
        ->get(route('panel.members.show', $member))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/members/show')
            ->where('user.data.id', $member->id)
            ->has('activities.data', 1)
            ->where('activities.data.0.event', 'updated')
            ->has('sessions.data', 1)
            ->where('sessions.data.0.ip_address', '127.0.0.1')
            ->where('sessions.data.0.browser', 'Google Chrome')
        );
});

test('panel member detail rejects admin users', function () {
    $viewer = User::factory()->admin()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($viewer)
        ->get(route('panel.members.show', $admin))
        ->assertNotFound();
});

test('panel admin can create a customer without membership', function () {
    Notification::fake();

    $viewer = User::factory()->admin()->create();

    $this->actingAs($viewer)
        ->post(route('panel.members.store'), [
            'type' => CustomerType::Corporate->value,
            'name' => 'Created Customer',
            'phone' => '0532 111 22 33',
            'tax_number' => '1234567890',
            'tax_office' => 'Kadıköy',
        ])
        ->assertRedirect();

    $created = User::query()->where('name', 'Created Customer')->firstOrFail();

    expect($created->user_type->isMember())->toBeTrue()
        ->and($created->email)->toBeNull()
        ->and($created->phone)->toBe('+905321112233')
        ->and($created->hasAppAccess())->toBeFalse()
        ->and($created->account->type)->toBe(CustomerType::Corporate)
        ->and($created->account->tax_office)->toBe('Kadıköy');

    Notification::assertNothingSent();

    $this->assertDatabaseHas('activity_log', [
        'subject_id' => $created->id,
        'causer_id' => $viewer->id,
        'event' => 'created',
    ]);
});

test('opening membership needs an email and sends the welcome mail', function () {
    Notification::fake();

    $viewer = User::factory()->admin()->create();
    $this->actingAs($viewer)->post(route('panel.members.store'), [
        'type' => CustomerType::Individual->value,
        'name' => 'No Mail',
    ]);
    $customer = User::query()->where('name', 'No Mail')->firstOrFail();

    $this->actingAs($viewer)
        ->post(route('panel.members.access.grant', $customer))
        ->assertSessionHas('toast.type', 'warning');

    expect($customer->fresh()->hasAppAccess())->toBeFalse();

    $customer->forceFill(['email' => 'no-mail@example.com'])->save();

    $this->actingAs($viewer)
        ->post(route('panel.members.access.grant', $customer))
        ->assertSessionHas('toast.type', 'success');

    expect($customer->fresh()->hasAppAccess())->toBeTrue();
    Notification::assertSentTo($customer, MemberWelcomeNotification::class);

    $this->actingAs($viewer)->delete(route('panel.members.access.revoke', $customer));

    expect($customer->fresh()->hasAppAccess())->toBeFalse();
});

test('a customer without membership cannot use the member area', function () {
    $customer = User::factory()->create(['app_access_at' => null]);

    $this->actingAs($customer)
        ->get(route('app.dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('panel member welcome link verifies email before password reset when needed', function () {
    Notification::fake();

    $viewer = User::factory()->admin()->create();

    $this->actingAs($viewer)
        ->post(route('panel.members.store'), [
            'type' => CustomerType::Individual->value,
            'name' => 'Unverified Member',
            'email' => 'unverified-member@example.com',
            'app_access' => true,
        ])
        ->assertRedirect();

    $created = User::query()
        ->where('email', 'unverified-member@example.com')
        ->firstOrFail();

    expect($created->email_verified_at)->toBeNull();

    $welcomeUrl = null;

    Notification::assertSentTo(
        $created,
        MemberWelcomeNotification::class,
        function (MemberWelcomeNotification $notification) use (&$welcomeUrl): bool {
            $welcomeUrl = $notification->welcomeUrl;

            return $notification->verifiesEmail === true;
        },
    );

    expect($welcomeUrl)->toBeString();

    $response = $this->get($welcomeUrl);

    $response->assertRedirect();

    expect($response->headers->get('Location'))->toContain('/reset-password/');

    expect($created->fresh()->email_verified_at)->not->toBeNull();

    $this->assertDatabaseHas('activity_log', [
        'subject_id' => $created->id,
        'causer_id' => $created->id,
        'event' => 'welcome_accepted',
    ]);
});

test('panel admin can verify a member email address', function () {
    Notification::fake();

    $viewer = User::factory()->admin()->create();
    $member = User::factory()->member()->unverified()->create();

    $this->actingAs($viewer)
        ->post(route('panel.members.email.verify', $member))
        ->assertRedirect();

    expect($member->fresh()->email_verified_at)->not->toBeNull();

    Notification::assertSentTo($member, MemberEmailVerifiedNotification::class);

    $this->assertDatabaseHas('activity_log', [
        'subject_id' => $member->id,
        'causer_id' => $viewer->id,
        'event' => 'email_verified',
    ]);
});

test('panel admin can request a member email change and close sessions', function () {
    config(['session.driver' => 'database']);
    Notification::fake();

    $viewer = User::factory()->admin()->create();
    $member = User::factory()->member()->create();
    $newEmail = 'new-member@example.com';

    DB::table('sessions')->insert([
        'id' => 'session-id',
        'user_id' => $member->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Feature Test',
        'payload' => 'payload',
        'last_activity' => now()->getTimestamp(),
    ]);

    $authentication = $member->authentications()->create([
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Feature Test',
        'login_at' => now(),
    ]);

    $this->actingAs($viewer)
        ->post(route('panel.members.email.change', $member), [
            'email' => $newEmail,
        ])
        ->assertRedirect();

    $this->assertDatabaseMissing('sessions', [
        'id' => 'session-id',
    ]);

    expect($authentication->fresh()->logout_at)->not->toBeNull();

    Notification::assertSentTo(
        $member,
        MemberEmailChangeRequestedNotification::class,
        fn (MemberEmailChangeRequestedNotification $notification): bool => $notification->email === $newEmail
            && str_contains($notification->confirmationUrl, 'email='),
    );

    $this->assertDatabaseHas('activity_log', [
        'subject_id' => $member->id,
        'causer_id' => $viewer->id,
        'event' => 'email_change_requested',
    ]);
});

test('panel member email change can be confirmed with a signed link', function () {
    config(['session.driver' => 'database']);

    $member = User::factory()->member()->create([
        'email' => 'old-member@example.com',
    ]);
    $newEmail = 'confirmed-member@example.com';

    DB::table('sessions')->insert([
        'id' => 'session-id',
        'user_id' => $member->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Feature Test',
        'payload' => 'payload',
        'last_activity' => now()->getTimestamp(),
    ]);

    $authentication = $member->authentications()->create([
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Feature Test',
        'login_at' => now(),
    ]);

    $url = URL::temporarySignedRoute(
        'panel.members.email.confirm',
        now()->addDay(),
        [
            'user' => $member->id,
            'email' => $newEmail,
        ],
    );

    $this->get($url)->assertRedirect(route('login'));

    $member->refresh();

    expect($member->email)->toBe($newEmail)
        ->and($member->email_verified_at)->not->toBeNull()
        ->and($authentication->fresh()->logout_at)->not->toBeNull();

    $this->assertDatabaseMissing('sessions', [
        'id' => 'session-id',
    ]);

    $this->assertDatabaseHas('activity_log', [
        'subject_id' => $member->id,
        'causer_id' => $member->id,
        'event' => 'email_changed',
    ]);
});

test('panel admin can update a member status', function () {
    Notification::fake();

    $viewer = User::factory()->admin()->create();
    $member = User::factory()->member()->create();

    $this->actingAs($viewer)
        ->patch(route('panel.members.status', $member), [
            'status' => UserStatus::Passive->value,
        ])
        ->assertRedirect();

    expect($member->fresh()->status)->toBe(UserStatus::Passive);

    Notification::assertSentTo(
        $member,
        MemberStatusUpdatedNotification::class,
        fn (MemberStatusUpdatedNotification $notification): bool => $notification->status === UserStatus::Passive,
    );

    $this->assertDatabaseHas('activity_log', [
        'subject_id' => $member->id,
        'causer_id' => $viewer->id,
        'event' => 'status_updated',
    ]);
});

test('a corporate customer keeps several contact people', function () {
    $viewer = User::factory()->admin()->create();

    $this->actingAs($viewer)
        ->post(route('panel.members.store'), [
            'type' => CustomerType::Corporate->value,
            'name' => 'Yetkili Firma',
            'tax_number' => '1234567890',
            'tax_office' => 'Kadıköy',
            'contacts' => [
                ['name' => 'Ayşe Yılmaz', 'email' => 'ayse@example.com', 'phone' => '0532 111 22 33'],
                ['name' => 'Mehmet Kaya', 'email' => '', 'phone' => ''],
            ],
        ])
        ->assertRedirect();

    $customer = User::query()->where('name', 'Yetkili Firma')->firstOrFail();
    $contacts = $customer->account->contacts;

    expect($contacts)->toHaveCount(2)
        ->and($contacts[0]->name)->toBe('Ayşe Yılmaz')
        ->and($contacts[0]->phone)->toBe('+905321112233')
        ->and($contacts[1]->email)->toBeNull();

    // Yetkilinin telefonuyla firma bulunur.
    $this->actingAs($viewer)
        ->get(route('panel.members.index', ['q' => '0532 111 22']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('users.data.0.id', $customer->id)
        );

    $this->actingAs($viewer)
        ->get(route('panel.members.show', $customer))
        ->assertInertia(fn (Assert $page) => $page
            ->has('user.data.contacts', 2)
            ->where('user.data.contacts.0.phone_display', '0532 111 22 33')
        );

    // Düzenlemede liste yeniden yazılır; bireysele dönen kartta silinir.
    $this->actingAs($viewer)
        ->put(route('panel.members.update', $customer), [
            'type' => CustomerType::Corporate->value,
            'name' => 'Yetkili Firma',
            'contacts' => [['name' => 'Mehmet Kaya', 'phone' => 'yanlış']],
        ])
        ->assertSessionHasErrors('contacts.0.phone');

    $this->actingAs($viewer)
        ->put(route('panel.members.update', $customer), [
            'type' => CustomerType::Corporate->value,
            'name' => 'Yetkili Firma',
            'contacts' => [['name' => 'Mehmet Kaya']],
        ]);

    expect($customer->account->contacts()->pluck('name')->all())->toBe(['Mehmet Kaya']);

    $this->actingAs($viewer)
        ->put(route('panel.members.update', $customer), [
            'type' => CustomerType::Individual->value,
            'name' => 'Yetkili Firma',
            'contacts' => [['name' => 'Mehmet Kaya']],
        ]);

    expect($customer->account->contacts()->count())->toBe(0);
});

test('the customer address keeps a postal code', function () {
    $viewer = User::factory()->admin()->create();

    $this->actingAs($viewer)
        ->post(route('panel.members.store'), [
            'type' => CustomerType::Individual->value,
            'name' => 'Posta Kodlu',
            'postal_code' => '3400',
        ])
        ->assertSessionHasErrors('postal_code');

    $this->actingAs($viewer)
        ->post(route('panel.members.store'), [
            'type' => CustomerType::Individual->value,
            'name' => 'Posta Kodlu',
            'postal_code' => '34710',
        ])
        ->assertRedirect();

    $customer = User::query()->where('name', 'Posta Kodlu')->firstOrFail();

    expect($customer->account->address->postal_code)->toBe('34710');
});

test('contact people are added, edited and removed from the customer card', function () {
    $viewer = User::factory()->admin()->create();
    $this->actingAs($viewer)->post(route('panel.members.store'), [
        'type' => CustomerType::Corporate->value,
        'name' => 'Kart Firma',
    ]);
    $customer = User::query()->where('name', 'Kart Firma')->firstOrFail();

    $this->actingAs($viewer)
        ->post(route('panel.members.contacts.store', $customer), ['name' => 'Ayşe', 'phone' => 'yanlış'])
        ->assertSessionHasErrors('phone');

    $this->actingAs($viewer)
        ->post(route('panel.members.contacts.store', $customer), ['name' => 'Ayşe', 'phone' => '0532 111 22 33'])
        ->assertSessionHas('toast.type', 'success');

    $contact = $customer->account->contacts()->firstOrFail();
    expect($contact->phone)->toBe('+905321112233');

    $this->actingAs($viewer)
        ->put(route('panel.members.contacts.update', [$customer, $contact]), ['name' => 'Ayşe Yılmaz', 'email' => 'ayse@example.com'])
        ->assertSessionHas('toast.type', 'success');

    expect($contact->fresh()->name)->toBe('Ayşe Yılmaz')
        ->and($contact->fresh()->phone)->toBeNull();

    // Başka müşterinin yetkilisi bu karttan değiştirilemez.
    $this->actingAs($viewer)->post(route('panel.members.store'), [
        'type' => CustomerType::Corporate->value,
        'name' => 'Başka Firma',
    ]);
    $other = User::query()->where('name', 'Başka Firma')->firstOrFail();

    $this->actingAs($viewer)
        ->delete(route('panel.members.contacts.destroy', [$other, $contact]))
        ->assertNotFound();

    $this->actingAs($viewer)
        ->delete(route('panel.members.contacts.destroy', [$customer, $contact]))
        ->assertSessionHas('toast.type', 'success');

    expect($customer->account->contacts()->count())->toBe(0);
});

test('an individual customer cannot get contact people', function () {
    $viewer = User::factory()->admin()->create();
    $this->actingAs($viewer)->post(route('panel.members.store'), [
        'type' => CustomerType::Individual->value,
        'name' => 'Bireysel Kişi',
    ]);
    $customer = User::query()->where('name', 'Bireysel Kişi')->firstOrFail();

    $this->actingAs($viewer)
        ->post(route('panel.members.contacts.store', $customer), ['name' => 'Ayşe'])
        ->assertSessionHas('toast.type', 'warning');

    expect($customer->account->contacts()->count())->toBe(0);
});

test('a corporate customer keeps a short name and a trade name', function () {
    $viewer = User::factory()->admin()->create();

    $this->actingAs($viewer)->post(route('panel.members.store'), [
        'type' => CustomerType::Corporate->value,
        'name' => 'Tura',
        'legal_name' => 'Tura Bilişim Ltd. Şti.',
        'contacts' => [['name' => 'Ayşe', 'position' => 'Satın alma']],
    ])->assertRedirect();

    $customer = User::query()->where('name', 'Tura')->firstOrFail();

    // Görünen ad (servis kaydı, listeler) firma adıdır; unvan ayrı durur ve aranır.
    expect($customer->account->title)->toBe('Tura')
        ->and($customer->account->legal_name)->toBe('Tura Bilişim Ltd. Şti.')
        ->and($customer->account->contacts()->first()->position)->toBe('Satın alma');

    $this->actingAs($viewer)
        ->get(route('panel.members.index', ['q' => 'Bilişim Ltd']))
        ->assertInertia(fn (Assert $page) => $page->where('users.data.0.id', $customer->id));

    $this->actingAs($viewer)
        ->get(route('panel.members.show', $customer))
        ->assertInertia(fn (Assert $page) => $page
            ->where('user.data.name', 'Tura')
            ->where('user.data.legal_name', 'Tura Bilişim Ltd. Şti.')
            ->where('user.data.contacts.0.position', 'Satın alma')
        );

    // Bireysele dönünce unvan silinir.
    $this->actingAs($viewer)->put(route('panel.members.update', $customer), [
        'type' => CustomerType::Individual->value,
        'name' => 'Tura',
        'legal_name' => 'Tura Bilişim Ltd. Şti.',
    ]);

    expect($customer->account->fresh()->legal_name)->toBeNull();
});
