<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_statuses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Durumun kodu (çekirdekte open, in_progress, ready, delivered, cancelled;
            // modüller kendi kodlarını ekler). Kod değişmez; ad ve renk düzenlenir.
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->string('color', 32)->default('slate');
            // Durumu ekleyen modül anahtarı; çekirdeğinkilerde null.
            $table->string('source', 64)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Belge numarası sayaçları (servis no vb.); satır kilidiyle artırılır.
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64);
            $table->unsignedSmallInteger('year');
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['key', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_sequences');
        Schema::dropIfExists('service_statuses');
    }
};
