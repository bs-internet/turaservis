<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Teslim öncesi kontrol: kayıt "Hazır"a geçerken işaretlenen maddeler
        // (Servis Tanımları → Teslim Öncesi Kontrol; `fault_definitions`
        // kind = check). Maddeler ad olarak saklanır: tanım sonradan değişse
        // de geçmiş kontrol değişmez. Kayıt işleme geri alınıp yeniden Hazır'a
        // geçerse yeni satır açılır.
        Schema::create('service_checks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('service_record_id')->constrained('service_records')->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('items');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['service_record_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_checks');
    }
};
