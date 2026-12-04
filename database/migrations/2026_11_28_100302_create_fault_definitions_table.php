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
        // Tanımlı arızalar ve hasarlar (Servis Tanımları): kayıt açılırken seçilir.
        // Kategorisi olan tanım yalnız o kategorinin (ve alt kategorilerinin)
        // cihazlarında önerilir; kategorisiz olan her cihazda. Kayıtta ad olarak
        // saklanır (`service_records.faults` / `damages`).
        Schema::create('fault_definitions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // fault = arıza (müşterinin şikâyeti), damage = kabuldeki hasar.
            $table->string('kind', 16)->default('fault')->index();
            $table->string('name', 150);
            $table->foreignUuid('equipment_category_id')->nullable()->constrained('equipment_categories')->nullOnDelete();
            $table->string('status')->default(Status::Active->value)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fault_definitions');
    }
};
