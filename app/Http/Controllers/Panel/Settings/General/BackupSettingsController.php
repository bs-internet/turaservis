<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Settings\General;

use App\Events\Panel\Settings\General\SettingsUpdatedEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Settings\General\UpdateBackupSettingsRequest;
use App\Support\Permissions\UserHierarchy;
use App\Support\System\BackupMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Genel Ayarlar › Yedekleme: günlük veritabanı yedeğinin şifreli zip olarak
 * gönderileceği adresler ({@see BackupMail}). Şifre gizli ayardır; ekrana
 * yalnız tanımlı olup olmadığı gelir.
 */
class BackupSettingsController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('panel/settings/general/backup', [
            'mailTo' => BackupMail::storedAddresses(),
            'passwordSet' => BackupMail::hasStoredPassword(),
            // .env'de tanımlıysa ayar boşken o kullanılır.
            'envMailTo' => (string) config('turaservis.backup.mail_to', ''),
            'envPasswordSet' => (string) config('turaservis.backup.mail_password', '') !== '',
            'active' => BackupMail::active(),
            'keep' => (int) config('turaservis.backup.keep', 14),
            'canEdit' => $request->user()?->hasRole(UserHierarchy::SUPER_ADMIN) === true,
        ]);
    }

    public function update(UpdateBackupSettingsRequest $request): RedirectResponse
    {
        BackupMail::save(
            (string) $request->validated('backup_mail_to'),
            $request->validated('backup_mail_password') !== null ? (string) $request->validated('backup_mail_password') : null,
        );

        SettingsUpdatedEvent::dispatch($request->user());

        return back()->with('toast', ['type' => 'success', 'message' => __('Yedekleme ayarları kaydedildi.')]);
    }
}
