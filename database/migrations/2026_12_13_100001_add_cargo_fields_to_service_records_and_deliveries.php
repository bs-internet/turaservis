<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cihaz kargoyla geldiyse: işaret, isteğe bağlı firma ve takip no.
        // Firma adı dondurulur; firma sonradan silinse de kayıtta kalır.
        Schema::table('service_records', function (Blueprint $table) {
            $table->boolean('arrived_by_cargo')->default(false)->after('dropoff_relation');
            $table->foreignUuid('arrival_carrier_id')->nullable()->after('arrived_by_cargo')->constrained('carriers')->nullOnDelete();
            $table->string('arrival_carrier_name')->nullable()->after('arrival_carrier_id');
            $table->string('arrival_tracking_number', 64)->nullable()->after('arrival_carrier_name');
        });

        // Teslim: elden (hand) ya da kargoyla (cargo). Kargoda firma ve takip
        // numarası; müşteriye giden takip bağlantısı firmanın şablonundan üretilir.
        Schema::table('deliveries', function (Blueprint $table) {
            $table->string('method', 16)->default('hand')->after('service_record_id');
            $table->foreignUuid('carrier_id')->nullable()->after('method')->constrained('carriers')->nullOnDelete();
            $table->string('carrier_name')->nullable()->after('carrier_id');
            $table->string('tracking_number', 64)->nullable()->after('carrier_name');
        });
    }

    public function down(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('carrier_id');
            $table->dropColumn(['method', 'carrier_name', 'tracking_number']);
        });

        Schema::table('service_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('arrival_carrier_id');
            $table->dropColumn(['arrived_by_cargo', 'arrival_carrier_name', 'arrival_tracking_number']);
        });
    }
};
