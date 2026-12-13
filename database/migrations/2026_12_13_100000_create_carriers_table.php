<?php

declare(strict_types=1);

use App\Enums\Status;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Tanımlamalar → Kargo Firmaları. Kargo ücretiyle ilgilenilmez; firma
        // yalnız kargoyla gelen / giden cihazda seçilir ve takip bağlantısı verir.
        Schema::create('carriers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            // Takip bağlantısı şablonu; {code} yerine takip numarası yazılır.
            $table->string('tracking_url', 500)->nullable();
            $table->string('status')->default(Status::Active->value)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        // Sık kullanılan firmalar; kurulu sistemler de güncellemede alır.
        $now = now();
        $carriers = [
            ['Yurtiçi Kargo', 'https://www.yurticikargo.com/tr/online-servisler/gonderi-sorgula?code={code}'],
            ['Aras Kargo', 'https://kargotakip.araskargo.com.tr/mainpage.aspx?code={code}'],
            ['MNG Kargo', 'https://www.mngkargo.com.tr/gonderitakip/{code}'],
            ['PTT Kargo', 'https://gonderitakip.ptt.gov.tr/Track/Verify?q={code}'],
            ['Sürat Kargo', null],
        ];

        foreach ($carriers as $index => [$name, $trackingUrl]) {
            DB::table('carriers')->insert([
                'id' => (string) Str::uuid(),
                'name' => $name,
                'tracking_url' => $trackingUrl,
                'status' => Status::Active->value,
                'sort_order' => $index + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('carriers');
    }
};
