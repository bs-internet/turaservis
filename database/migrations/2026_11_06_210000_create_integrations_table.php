<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Entegrasyonların işletmeye ait tarafı: ayarlar (şifreli) ve açık/kapalı.
 * Hangi entegrasyonların var olduğunu kod bildirir (IntegrationRegistry);
 * bu tablo yalnız kaydedilmiş ayarları tutar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integrations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            // Modülün bildirdiği anahtar (ör. `parasut`); sistem genelinde tekil.
            $table->string('key', 64)->unique();
            // Kaydedildiği andaki ad: modül kaldırılsa da etkinlik kaydı okunabilsin.
            $table->string('name');
            // Ayarlar şifreli JSON; gizli alanlar ekrana hiç geri gönderilmez.
            $table->text('config')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamp('activated_at')->nullable();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integrations');
    }
};
