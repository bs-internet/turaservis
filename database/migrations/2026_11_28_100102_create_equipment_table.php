<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Müşterinin cihazı / ekipmanı (ekranda "Cihaz").
        Schema::create('equipment', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Müşteri (hesap). Üye alanı (/app) sorguları da bunun üzerinden kapsanır.
            $table->foreignUuid('account_id')->constrained('accounts')->restrictOnDelete();
            $table->foreignUuid('equipment_category_id')->nullable()->constrained('equipment_categories')->restrictOnDelete();
            $table->foreignUuid('equipment_brand_id')->nullable()->constrained('equipment_brands')->restrictOnDelete();
            $table->string('model')->nullable();
            // Seri no isteğe bağlı; girildiyse normalize edilir (kırpma + büyük harf)
            // ve tekildir. Birden çok NULL'a izin verilir. Silinen kaydın serisi
            // serbest kalmaz: seri kaydın değil nesnenin kimliğidir.
            $table->string('serial_no')->nullable()->unique();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment');
    }
};
