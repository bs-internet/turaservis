<?php

declare(strict_types=1);

use App\Enums\Status;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Özel alan tanımları (Servis Tanımları → Özel Alanlar). `entity`:
        // customer | equipment | service ya da bir modülün varlığı (ör. part;
        // CustomFieldRegistry). Kategorili alan yalnız o kategorinin (ve alt
        // kategorilerinin) cihazlarında / servislerinde çıkar.
        Schema::create('custom_fields', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('entity', 32);
            $table->string('label', 100);
            // text | textarea | number | date | select | boolean
            $table->string('type', 16);
            // Seçim alanının seçenekleri (ad listesi).
            $table->json('options')->nullable();
            $table->boolean('required')->default(false);
            $table->foreignUuid('equipment_category_id')->nullable()->constrained('equipment_categories')->nullOnDelete();
            // Fişte, takip sayfasında ve üye alanında görünsün (müşteri alanında yok).
            $table->boolean('show_to_customer')->default(false);
            $table->string('status')->default(Status::Active->value);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['entity', 'status']);
        });

        // Değerler: kaydın kimliği + varlık anahtarı. Metin olarak saklanır
        // (evet/hayır '1'/'0', tarih Y-m-d).
        Schema::create('custom_field_values', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('custom_field_id')->constrained('custom_fields')->cascadeOnDelete();
            $table->string('entity', 32);
            $table->uuid('subject_id');
            $table->text('value')->nullable();
            $table->timestamps();
            $table->unique(['custom_field_id', 'subject_id']);
            $table->index(['entity', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_field_values');
        Schema::dropIfExists('custom_fields');
    }
};
