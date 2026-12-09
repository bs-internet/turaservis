<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\Equipment;
use App\Models\ServiceRecord;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\Panel\Service\ServiceCustomerNotification;
use App\Notifications\Panel\Service\ServiceDocumentNotification;
use App\Services\Account\AccountProvisioner;
use App\Services\Panel\Service\ServiceRecordService;
use App\Support\Permissions\OwnerRole;
use App\Support\Service\ServiceAppLink;
use App\Support\Service\ServiceTrackingLink;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

/*
 * Fiş, takip sayfası, müşteri bildirimleri, üye alanı ve Sahip rolü.
 */

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

function documentCustomer(array $attributes = []): User
{
    $member = User::factory()->member()->create(array_merge([
        'phone' => '0532 111 22 33',
        'email' => fake()->unique()->safeEmail(),
    ], $attributes));

    /** @var Account $account */
    $account = app(AccountProvisioner::class)->ensureForUser($member);
    $account->update(['title' => $member->name]);

    return $member->refresh();
}

function documentRecord(User $admin, User $member): ServiceRecord
{
    $equipment = Equipment::factory()->create(['account_id' => $member->account_id]);

    return app(ServiceRecordService::class)->intake(['equipment_id' => $equipment->id, 'complaint' => 'Arıza'], $admin);
}

test('the intake receipt prints with a tracking qr code', function () {
    $record = documentRecord($this->admin, documentCustomer());

    $this->actingAs($this->admin)
        ->get(route('panel.service.receipt', [$record, 'intake']))
        ->assertOk()
        ->assertSee($record->number)
        ->assertSee('<svg', false)
        ->assertSee('Servis Kayıt Fişi')
        // QR ile açılan takip sayfası fişteki şifreyi ister.
        ->assertSee($record->refresh()->tracking_code);
});

test('the delivery receipt is refused before delivery', function () {
    $record = documentRecord($this->admin, documentCustomer());

    $this->actingAs($this->admin)
        ->get(route('panel.service.receipt', [$record, 'delivery']))
        ->assertRedirect()
        ->assertSessionHas('toast.type', 'warning');
});

test('the tracking page needs the signed link and the receipt code, is not indexed, and masks the phone', function () {
    $record = documentRecord($this->admin, documentCustomer())->refresh();
    $url = ServiceTrackingLink::url($record);

    expect($record->tracking_code)->toMatch('/^\d{6}$/');

    // Şifresiz: kilit ekranı, arama motorlarına kapalı.
    $this->get($url)
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
        ->assertInertia(fn (Assert $page) => $page->component('tracking/unlock')->missing('doc'));

    $this->post($url, ['code' => $record->tracking_code === '000000' ? '111111' : '000000'])->assertSessionHasErrors('code');
    $this->post($url, ['code' => $record->tracking_code])->assertRedirect($url);

    $this->get($url)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tracking/show')
            ->where('doc.number', $record->number)
            ->where('doc.customer.phone', '••• ••• 22 33')
            ->has('history', 1)
        );

    $this->get(route('tracking.show', $record))->assertForbidden();
});

test('the tracking link stops working some time after the record is closed', function () {
    $record = documentRecord($this->admin, documentCustomer());
    $url = ServiceTrackingLink::url($record);
    $this->post($url, ['code' => $record->refresh()->tracking_code]);

    $record->forceFill(['delivered_at' => now()->subDays(ServiceTrackingLink::DAYS_AFTER_CLOSE - 1)])->save();
    $this->get($url)->assertOk();

    $record->forceFill(['delivered_at' => now()->subDays(ServiceTrackingLink::DAYS_AFTER_CLOSE + 1)])->save();
    $this->get($url)
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('error')->where('title', 'Bağlantı geçersiz'));
});

test('modules can add receipt and tracking sections', function () {
    hooks()->filter('service.tracking.sections', fn (array $sections) => [...$sections, ['title' => 'Garanti', 'rows' => [['Bitiş', '2027-01-01']]]]);
    $record = documentRecord($this->admin, documentCustomer())->refresh();
    $this->post(ServiceTrackingLink::url($record), ['code' => $record->tracking_code]);

    $this->get(ServiceTrackingLink::url($record))
        ->assertInertia(fn (Assert $page) => $page->where('doc.sections.0.title', 'Garanti'));
});

test('a receipt section may carry an embedded image, never a remote one', function () {
    $png = 'data:image/png;base64,'.base64_encode('png');
    hooks()->filter('service.receipt.sections', fn (array $sections) => [
        ...$sections,
        ['title' => 'Müşteri imzası', 'rows' => [], 'image' => ['src' => $png, 'alt' => 'İmza']],
        ['title' => 'Dış görsel', 'rows' => [], 'image' => ['src' => 'https://example.com/x.png']],
    ]);
    $record = documentRecord($this->admin, documentCustomer());

    $this->actingAs($this->admin)
        ->get(route('panel.service.receipt', [$record, 'intake']))
        ->assertOk()
        ->assertSee('src="'.$png.'"', false)
        ->assertDontSee('https://example.com/x.png', false);
});

test('the customer is notified on intake, ready and delivery', function () {
    Notification::fake();
    // Üyeliği kapalı müşteri: yalnız e-posta (uygulama içi bildirim yok).
    $member = documentCustomer(['app_access_at' => null]);
    $record = documentRecord($this->admin, $member);
    $service = app(ServiceRecordService::class);

    $service->changeStatus($record, 'in_progress', null, $this->admin);
    $service->changeStatus($record->refresh(), 'ready', null, $this->admin);
    $service->deliver($record->refresh(), ['recipient_name' => 'Ayşe'], $this->admin);

    $kinds = Notification::sent($member, ServiceCustomerNotification::class)->pluck('kind')->all();
    expect($kinds)->toBe(['received', 'ready', 'delivered']);

    Notification::assertSentTo($member, ServiceCustomerNotification::class, fn ($notification) => $notification->via($member) === ['mail']);
});

test('a disabled notification is not sent', function () {
    Notification::fake();
    Setting::query()->create(['key' => 'notify_service_received', 'value' => '0', 'group' => 'general']);
    Cache::flush();

    $member = documentCustomer();
    documentRecord($this->admin, $member);

    Notification::assertNothingSentTo($member);
});

test('the mail links a member with access to the member area, others to tracking', function () {
    $member = documentCustomer(['app_access_at' => now()]);
    $record = documentRecord($this->admin, $member);

    expect(ServiceAppLink::url($record, $member))->toBe(route('app.services.show', $record));

    $member->forceFill(['app_access_at' => null])->save();
    expect(ServiceAppLink::url($record, $member))->toContain('/takip/');
});

test('a member sees only their own services', function () {
    $member = documentCustomer(['app_access_at' => now(), 'email_verified_at' => now()]);
    $own = documentRecord($this->admin, $member);
    $other = documentRecord($this->admin, documentCustomer());

    $this->actingAs($member)
        ->get(route('app.services.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/services/index')
            ->has('records.data', 1)
            ->where('records.data.0.id', $own->id)
        );

    $this->actingAs($member)->get(route('app.services.show', $own))->assertOk();
    // Başka hesabın kaydı: geldiği sayfaya "bulunamadı" uyarısıyla döner (çıplak 404 yok).
    $this->actingAs($member)
        ->from(route('app.services.index'))
        ->get(route('app.services.show', $other))
        ->assertRedirect(route('app.services.index'))
        ->assertSessionHas('toast.type', 'warning');
    $this->actingAs($member)->get(route('app.equipment.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('equipment', 1));
});

test('the owner role holds every panel permission without being super admin', function () {
    $result = OwnerRole::sync();

    $owner = User::factory()->create(['user_type' => 'admin']);
    $owner->syncRoles([OwnerRole::NAME]);

    expect($result['granted'])->toBeGreaterThan(50)
        ->and($owner->hasRole('Super Admin'))->toBeFalse()
        ->and($owner->can('panel.service.create'))->toBeTrue();

    $this->actingAs($owner)->get(route('panel.service.index'))->assertOk();
    $this->actingAs($owner)->get(route('panel.equipment.index'))->assertOk();
});

test('the dashboard shows the service counts and the getting started steps', function () {
    documentRecord($this->admin, documentCustomer());

    $this->actingAs($this->admin)
        ->get(route('panel.dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/dashboard')
            ->where('stats.0.key', 'open')
            ->where('stats.0.value', '1')
            ->where('onboarding', fn ($steps) => collect($steps)->firstWhere('key', 'first_service')['done'] === true)
            ->has('recent', 1)
        );
});

test('a receipt is e-mailed with its pdf to any address and logged', function () {
    Notification::fake();
    $record = documentRecord($this->admin, documentCustomer());

    $this->actingAs($this->admin)
        ->post(route('panel.service.email', $record), ['type' => 'delivery', 'email' => 'x@example.com'])
        ->assertSessionHas('toast.type', 'warning');

    $this->post(route('panel.service.email', $record), ['type' => 'intake', 'email' => 'muhasebe@example.com'])
        ->assertSessionHas('toast.type', 'success');

    Notification::assertSentOnDemand(
        ServiceDocumentNotification::class,
        function ($notification, $channels, $notifiable) use ($record) {
            $mail = $notification->toMail($notifiable);
            $attachment = $mail->attachments()[0];

            return $notifiable->routes['mail'] === 'muhasebe@example.com'
                && $notification->record->is($record)
                && str_starts_with((string) $attachment->attachWith(fn ($path) => $path, fn ($data) => $data()), '%PDF');
        },
    );

    expect(Activity::query()->where('event', 'document_emailed')->exists())->toBeTrue();
});

test('the member sees their device detail and their payments', function () {
    $member = documentCustomer(['app_access_at' => now()]);
    $record = documentRecord($this->admin, $member);
    $other = documentRecord($this->admin, documentCustomer());

    // Teslime hazır kayıtta ödeme alınır; kalan borç Ödemelerim'de görünür.
    $this->actingAs($this->admin)->post(route('panel.service.start', $record));
    $this->post(route('panel.service.items.store', $record), ['type' => 'labor', 'description' => 'İşçilik', 'quantity' => '1', 'unit_price' => '100', 'tax_rate' => '20']);
    $this->patch(route('panel.service.status', $record), ['status' => 'ready']);
    $this->post(route('panel.service.payments.store', $record), ['amount' => '50', 'method' => 'cash'])->assertSessionHas('toast.type', 'success');

    $this->actingAs($member)
        ->get(route('app.equipment.show', $record->equipment_id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/equipment/show')
            ->has('services', 1)
            ->where('services.0.id', $record->id)
        );

    $this->actingAs($member)
        ->get(route('app.equipment.show', $other->equipment_id))
        ->assertRedirect();

    $this->actingAs($member)
        ->get(route('app.payments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/payments/index')
            ->has('payments.data', 1)
            ->where('payments.data.0.service.id', $record->id)
            ->where('summary.owed_count', 1)
            ->has('owed', 1)
        );
});
