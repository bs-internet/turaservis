<?php

declare(strict_types=1);

use App\Mail\Panel\Members\CustomerStatementMail;
use App\Models\Account;
use App\Models\Equipment;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Notifications\Panel\Members\CustomerStatementNotification;
use App\Services\Account\AccountProvisioner;
use App\Support\Customer\CustomerStatement;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

/*
 * Müşteri kartından servis dökümü (PDF): seçili, tümü, tarih aralığı,
 * ödenmiş / ödenmemiş servisler; e-postayla gönderilir ya da indirilir.
 */

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
    $this->member = User::factory()->member()->create(['name' => 'Döküm Müşterisi', 'email' => 'dokum@example.com']);
    /** @var Account $account */
    $account = app(AccountProvisioner::class)->ensureForUser($this->member);
    $account->update(['title' => 'Döküm Müşterisi']);
    $this->account = $account;
});

function statementRecord(User $admin, Account $account, string $receivedAt): ServiceRecord
{
    $equipment = Equipment::factory()->create(['account_id' => $account->id]);
    test()->actingAs($admin)->post(route('panel.service.store'), ['equipment_id' => $equipment->id, 'complaint' => 'Arıza'])->assertSessionHasNoErrors();

    $record = ServiceRecord::query()->where('equipment_id', $equipment->id)->sole();
    $record->forceFill(['received_at' => $receivedAt])->save();

    return $record;
}

test('the statement filters services by selection, date range and payment', function () {
    $old = statementRecord($this->admin, $this->account, '2026-01-10 10:00:00');
    $new = statementRecord($this->admin, $this->account, '2026-06-10 10:00:00');
    // Ödenmemiş: tutar var, ödeme yok.
    $new->forceFill(['total' => 50000, 'paid_total' => 0])->save();

    $ids = fn (array $filters) => CustomerStatement::recordIds($this->account, $filters);

    expect($ids(['scope' => 'all']))->toBe([$old->id, $new->id])
        ->and($ids(['scope' => 'selected', 'records' => [$new->id]]))->toBe([$new->id])
        ->and($ids(['scope' => 'range', 'from' => '2026-05-01', 'to' => '2026-07-01']))->toBe([$new->id])
        ->and($ids(['scope' => 'unpaid']))->toBe([$new->id])
        ->and($ids(['scope' => 'paid']))->toBe([$old->id]);

    // Başka müşterinin kaydı seçilse de dökümde yer almaz.
    $other = app(AccountProvisioner::class)->ensureForUser(User::factory()->member()->create());
    $foreign = statementRecord($this->admin, $other, '2026-03-01 10:00:00');
    expect($ids(['scope' => 'selected', 'records' => [$foreign->id]]))->toBe([]);
});

test('the statement is emailed as a pdf and can be previewed', function () {
    $record = statementRecord($this->admin, $this->account, '2026-02-01 10:00:00');

    $this->actingAs($this->admin)
        ->post(route('panel.members.statement.email', $this->member), ['scope' => 'selected', 'records' => [$record->id], 'email' => 'muhasebe@example.com'])
        ->assertSessionHas('toast.type', 'success');

    Notification::assertSentOnDemand(
        CustomerStatementNotification::class,
        function (CustomerStatementNotification $notification, array $channels, AnonymousNotifiable $notifiable) use ($record): bool {
            $mail = $notification->toMail($notifiable);

            return $notifiable->routes['mail'] === 'muhasebe@example.com'
                && $notification->recordIds === [$record->id]
                && $mail instanceof CustomerStatementMail
                && count($mail->attachments()) === 1;
        },
    );

    $this->assertDatabaseHas('activity_log', ['event' => 'statement_emailed', 'subject_id' => $this->member->id]);

    $this->get(route('panel.members.statement.download', ['user' => $this->member, 'scope' => 'all']))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    // Uyan servis yoksa gönderilmez; seçimsiz "seçili" doğrulamada durur.
    $this->post(route('panel.members.statement.email', $this->member), ['scope' => 'unpaid', 'email' => 'a@example.com'])
        ->assertSessionHas('toast.type', 'warning');
    $this->post(route('panel.members.statement.email', $this->member), ['scope' => 'selected', 'email' => 'a@example.com'])
        ->assertSessionHasErrors('records');
});
