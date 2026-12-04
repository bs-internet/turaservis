<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

/*
 * Paylaşımlı hostingde ayrı işleyici olmadan e-postalar gitsin: zamanlayıcı
 * kuyruğu her dakika boşaltır (varsayılan açık).
 */

test('the scheduler drains the queue every minute by default', function () {
    expect(config('turaservis.queue_via_scheduler'))->toBeTrue();

    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event) => str_contains((string) $event->command, 'queue:work --stop-when-empty'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('* * * * *');
});
