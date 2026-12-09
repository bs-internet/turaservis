<?php

declare(strict_types=1);

namespace App\Listeners\System;

use App\Events\System\DatabaseBackedUpEvent;
use App\Notifications\System\DatabaseBackupNotification;
use App\Services\System\BackupService;
use App\Support\System\BackupMail;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Throwable;

/**
 * Alınan yedeği Genel Ayarlar › Yedekleme'deki adreslere (yoksa .env
 * TURASERVIS_BACKUP_MAIL_TO) şifreli (AES-256 zip) ek olarak gönderir. Şifre
 * yoksa yedek e-postayla hiç gönderilmez. Gönderim hatası yedeği bozmaz, yalnız raporlanır.
 */
class SendDatabaseBackupMail
{
    /** E-posta sunucularının ek sınırının güvenli altı. */
    public const MAX_ATTACHMENT_BYTES = 20 * 1024 * 1024;

    public function __construct(private readonly BackupService $backups) {}

    public function handle(DatabaseBackedUpEvent $event): void
    {
        $addresses = BackupMail::addresses();

        if ($addresses === []) {
            return;
        }

        $password = BackupMail::password();

        if ($password === '') {
            report(new RuntimeException(__('Yedek e-postası gönderilmedi: zip şifresi boş (yedek şifresiz gönderilmez).')));

            return;
        }

        $archive = $this->backups->archive($event->path, $password);

        if ($archive === null) {
            report(new RuntimeException(__('Yedek e-postası gönderilmedi: yedek sıkıştırılamadı.')));

            return;
        }

        try {
            $attach = filesize($archive) <= self::MAX_ATTACHMENT_BYTES;

            Notification::route('mail', $addresses)->notify(
                new DatabaseBackupNotification(basename($event->path), (int) filesize($archive), $attach ? $archive : null),
            );
        } catch (Throwable $e) {
            report($e);
        } finally {
            @unlink($archive);
        }
    }
}
