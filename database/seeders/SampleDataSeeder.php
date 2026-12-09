<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Örnek veriler (sihirbazda "Örnek verileri yükle" seçilirse, geliştirmede
 * her zaman): cihaz kategorileri, markalar, müşteriler ve farklı aşamalarda
 * servis kayıtları. Ardından `database.seed.sample` kancası çalışır: kurulu
 * modüller kendi örnek verisini çekirdeğin örnek kayıtlarının üstüne ekler.
 */
class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SampleServiceSeeder::class);

        hooks()->do('database.seed.sample');
    }
}
