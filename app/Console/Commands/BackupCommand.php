<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Events\System\DatabaseBackedUpEvent;
use App\Services\System\BackupService;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Günlük veritabanı yedeği (routes/console.php): `storage/app/private/backups`
 * altına SQL dosyası; en yeni `turaservis.backup.keep` yedek tutulur.
 * `TURASERVIS_BACKUP_DISK` tanımlıysa kopyası sunucu dışına da gönderilir.
 * Yedek alınamazsa hata raporlanır (canlıda hata bildirimi e-postası gider).
 */
final class BackupCommand extends Command
{
    protected $signature = 'turaservis:backup {--keep= : Tutulacak yedek sayısı (varsayılan: TURASERVIS_BACKUP_KEEP, 14)}';

    protected $description = 'Veritabanının yedeğini alır ve eski yedekleri temizler.';

    public function handle(BackupService $backups): int
    {
        $file = $backups->database();

        if ($file === null) {
            $message = __('Veritabanı yedeği alınamadı: sunucuda mysqldump yok ya da çalışmadı. Yedeği hosting panelinden alın ya da mysqldump kurun.');

            report(new RuntimeException($message));
            $this->error($message);

            return self::FAILURE;
        }

        if (filled(config('turaservis.backup.disk'))) {
            $remote = $backups->offsite($file);

            if ($remote === null) {
                $message = __('Yedek alındı ama sunucu dışına gönderilemedi (TURASERVIS_BACKUP_DISK ayarını kontrol edin).');
                report(new RuntimeException($message));
                $this->warn($message);
            } else {
                $this->info(__('Yedeğin kopyası gönderildi: :remote', ['remote' => $remote]));
            }
        }

        // Yedeğin e-postayla gönderimi (Genel Ayarlar › Yedekleme): SendDatabaseBackupMail.
        event(new DatabaseBackedUpEvent(base_path($file)));

        $keep = (int) ($this->option('keep') ?? config('turaservis.backup.keep', 14));
        $deleted = $backups->prune($keep);

        $this->info(__('Veritabanı yedeği alındı: :file', ['file' => $file]));

        if ($deleted > 0) {
            $this->line(__(':count eski yedek silindi.', ['count' => $deleted]));
        }

        return self::SUCCESS;
    }
}
