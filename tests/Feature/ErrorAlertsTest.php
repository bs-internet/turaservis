<?php

declare(strict_types=1);

use App\Models\User;
use App\Notifications\System\ErrorReportedNotification;
use App\Support\Permissions\OwnerRole;
use App\Support\System\ErrorAlerts;
use Illuminate\Support\Facades\Notification;

/*
 * Hata bildirimi: açıkken işletme sahibine (adres verilmemişse) gider, aynı hata
 * seyreltilir; kapalıyken hiç gitmez.
 */

beforeEach(fn () => Notification::fake());

test('an error is reported to the owner once per throttle window', function () {
    config(['turaservis.error_alerts.enabled' => true, 'turaservis.error_alerts.to' => '']);
    $owner = User::factory()->admin()->create();
    $owner->syncRoles([OwnerRole::NAME]);

    $error = new RuntimeException('Bir şey bozuldu');
    ErrorAlerts::capture($error);
    ErrorAlerts::capture($error);

    Notification::assertSentToTimes($owner, ErrorReportedNotification::class, 1);
});

test('configured addresses receive the alert instead of users', function () {
    config(['turaservis.error_alerts.enabled' => true, 'turaservis.error_alerts.to' => 'destek@ornek.com']);

    ErrorAlerts::capture(new LogicException('Adrese giden hata'));

    Notification::assertSentOnDemand(ErrorReportedNotification::class);
});

test('alerts are off unless enabled outside production', function () {
    config(['turaservis.error_alerts.enabled' => null]);
    $owner = User::factory()->admin()->create();
    $owner->syncRoles([OwnerRole::NAME]);

    ErrorAlerts::capture(new RuntimeException('Yerelde sessiz'));

    Notification::assertNothingSent();
});
