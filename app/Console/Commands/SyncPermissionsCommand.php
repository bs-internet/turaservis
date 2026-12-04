<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Permissions\OwnerRole;
use Illuminate\Console\Command;

/**
 * Panel rotalarından ve modül registry'sinden eksik yetkileri açar, hepsini
 * "Sahip" görevine verir. Kurulumda, modül kurulunca ve güncellemede çalışır.
 */
final class SyncPermissionsCommand extends Command
{
    protected $signature = 'turaservis:permissions';

    protected $description = 'Eksik panel yetkilerini oluşturur ve hepsini Sahip görevine verir.';

    public function handle(): int
    {
        $result = OwnerRole::sync();

        $this->info("Yeni yetki: {$result['created']} · Sahip rolündeki yetki: {$result['granted']}");

        return self::SUCCESS;
    }
}
