<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Günlük veritabanı yedeği (storage/app/private/backups, en yeni TURASERVIS_BACKUP_KEEP adet).
Schedule::command('turaservis:backup')->dailyAt('03:30')->withoutOverlapping(60);

// Paylaşımlı hosting: kuyruk ayrı bir süreç yöneticisi olmadan da işlensin. Zamanlayıcı her
// dakika kuyruğu boşaltır; en sonda tanımlıdır ki diğer görevleri bekletmesin. Kilit 2 dakikada
// düşer (yarıda kesilen işleyici kuyruğu bir gün kilitli bırakmasın).
if (config('turaservis.queue_via_scheduler')) {
    Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping(2);
}
