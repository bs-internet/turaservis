<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kurumsal müşterinin yetkili kişileri (firma başına birden çok).
     */
    public function up(): void
    {
        Schema::create('account_contacts', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('account_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('name');
            // Firmadaki görevi (ör. Satın alma); isteğe bağlı.
            $table->string('position', 100)->nullable();
            $table->string('email')->nullable();
            // E.164 (+905321234567); NormalizesPhoneNumbers ile yazılır.
            $table->string('phone', 32)->nullable()->index();
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['account_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_contacts');
    }
};
