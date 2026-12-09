<?php

declare(strict_types=1);

use App\Enums\ServiceItemType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // TS-2026-000001 (bkz. ServiceNumberGenerator).
            $table->string('number', 32)->unique();
            // Müşteri (hesap). Üye alanı (/app) sorguları da bunun üzerinden kapsanır.
            $table->foreignUuid('account_id')->constrained('accounts')->restrictOnDelete();
            $table->foreignUuid('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->foreignUuid('service_status_id')->constrained('service_statuses')->restrictOnDelete();
            $table->foreignUuid('received_by')->nullable()->constrained('users')->nullOnDelete();
            // Müşterinin anlattığı arıza / şikâyet (tanımlı arıza seçildiyse boş olabilir).
            $table->text('complaint');
            // Kabulde seçilen tanımlı arızalar: ad listesi (Servis Tanımları → Tanımlı Arızalar).
            $table->json('faults')->nullable();
            // Kabulde seçilen tanımlı hasarlar (cihazın kabuldeki hâli): ad listesi.
            $table->json('damages')->nullable();
            // Takip sayfasının şifresi (6 hane, şifreli saklanır); kabul fişine basılır.
            $table->text('tracking_code')->nullable();
            // Cihazla birlikte teslim alınanlar: ad listesi (şarj aleti, çanta...). Fişe basılır.
            $table->json('accessories')->nullable();
            // Kabulde cihazın hâli (çizik, kırık vb.). Fişe basılır.
            $table->text('intake_note')->nullable();
            // Cihazı müşteri dışında biri getirdiyse künyesi (fişe basılır).
            $table->string('dropoff_name')->nullable();
            $table->string('dropoff_phone', 32)->nullable();
            $table->string('dropoff_relation', 64)->nullable();
            $table->timestamp('received_at');
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            // Tutarlar kuruş (tam sayı), kalemlerden hesaplanır (bkz. ServiceTotals).
            $table->bigInteger('subtotal')->default(0);
            $table->bigInteger('tax_total')->default(0);
            $table->bigInteger('total')->default(0);
            // Müşterinin borcu. null = kalem toplamı; bir modül (ör. teklif)
            // onaylanan tutarı buraya dondurabilir.
            $table->bigInteger('payable_amount')->nullable();
            $table->bigInteger('paid_total')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['service_status_id', 'received_at']);
            $table->index('account_id');
            $table->index(['equipment_id', 'received_at']);
        });

        Schema::create('service_status_changes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('service_record_id')->constrained('service_records')->cascadeOnDelete();
            // Kod ve ad dondurulur: durum adı sonradan değişse de geçmiş değişmez.
            $table->string('from_code', 64)->nullable();
            $table->string('to_code', 64);
            $table->string('from_name')->nullable();
            $table->string('to_name');
            $table->text('note')->nullable();
            $table->foreignUuid('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('changed_at');
            $table->timestamps();
            $table->index(['service_record_id', 'changed_at']);
        });

        Schema::create('service_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('service_record_id')->constrained('service_records')->cascadeOnDelete();
            $table->string('type', 32)->default(ServiceItemType::Labor->value);
            $table->string('description');
            $table->decimal('quantity', 10, 2)->default(1);
            // Birim fiyat KDV hariç, kuruş.
            $table->bigInteger('unit_price')->default(0);
            // Satır KDV oranını dondurur: oran sonradan değişse de tutar değişmez.
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->bigInteger('line_subtotal')->default(0);
            $table->bigInteger('line_tax')->default(0);
            $table->bigInteger('line_total')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['service_record_id', 'sort_order']);
        });

        // İç notlar: müşteriye (fiş, takip, üye alanı) gösterilmez.
        Schema::create('service_notes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('service_record_id')->constrained('service_records')->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note');
            $table->timestamps();
            $table->index('service_record_id');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('service_record_id')->constrained('service_records')->cascadeOnDelete();
            // Servis kaydından kopyalanır; üye alanı sorguları bunu kullanır.
            $table->foreignUuid('account_id')->nullable()->constrained()->nullOnDelete();
            // Kuruş.
            $table->bigInteger('amount');
            $table->string('method', 32);
            $table->timestamp('paid_at');
            $table->foreignUuid('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['service_record_id', 'paid_at']);
            $table->index('account_id');
        });

        // Teslim tutanağı. Teslim alanın künyesi dondurulur: cihazı alan çoğu zaman
        // müşterinin kendisi değildir; "kime teslim ettik" sonradan da cevaplanmalı.
        Schema::create('deliveries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('service_record_id')->unique()->constrained('service_records')->cascadeOnDelete();
            $table->string('recipient_name');
            $table->string('recipient_phone', 32)->nullable();
            $table->string('recipient_relation', 64)->nullable();
            $table->foreignUuid('delivered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('delivered_at');
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deliveries');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('service_notes');
        Schema::dropIfExists('service_items');
        Schema::dropIfExists('service_status_changes');
        Schema::dropIfExists('service_records');
    }
};
