<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Arıza tespiti: her kayıt yeni bir sürüm; önceki tespitler silinmez.
        // Geçerli tespit en yüksek `revision`dır.
        Schema::create('service_diagnoses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('service_record_id')->constrained('service_records')->cascadeOnDelete();
            $table->unsignedInteger('revision');
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            // Müşteriye görünür (fiş, takip, üye alanı, "hazır" e-postası).
            $table->text('finding');
            $table->text('work')->nullable();
            // Yalnız panel: müşteriye gösterilmez.
            $table->text('internal_note')->nullable();
            $table->timestamps();
            $table->unique(['service_record_id', 'revision']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_diagnoses');
    }
};
