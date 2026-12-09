<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kalemin fiyat listesinden seçildiği kalem (isteğe bağlı). Kalem
        // değerleri kopyadır; bağ yalnız izdir ve modüllerin (ör. depo)
        // kalemi tanımasına yarar.
        Schema::table('service_items', function (Blueprint $table) {
            $table->foreignUuid('price_item_id')->nullable()->after('service_record_id')->constrained('price_items')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('service_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('price_item_id');
        });
    }
};
