<?php

declare(strict_types=1);

use App\Enums\ServiceItemType;
use App\Enums\Status;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fiyat listesi (Servis Tanımları → Fiyat Listesi): parça ve işçilik
        // fiyatlarının tek kaynağı. Kalem formunda seçilince tür, ad, fiyat ve
        // KDV kaleme kopyalanır; kalem kopyayı saklar (fiyat sonradan değişse
        // de geçmiş kalem değişmez). Modüller (ör. depo) kendi kaydını bir
        // fiyat listesi kalemine bağlar, fiyatı kendisi tutmaz.
        Schema::create('price_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type', 32)->default(ServiceItemType::Labor->value)->index();
            $table->string('name');
            // İsteğe bağlı kısa kod (stok kodu, hizmet kodu); aramada kullanılır.
            $table->string('code', 64)->nullable();
            // KDV hariç birim fiyat, kuruş.
            $table->bigInteger('unit_price')->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->string('status')->default(Status::Active->value)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index('name');
            $table->index('code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_items');
    }
};
