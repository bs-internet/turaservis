<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Merkezi sahiplik varlığı: member kullanıcılar ve member verileri buna bağlanır.
        Schema::create('accounts', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // E-posta doğrulamasında üretilen benzersiz kod; ünvan sonradan girilir.
            $table->string('code', 16)->unique();
            // Görünen ad (kurumsalda firma adı); servis kaydı ve listelerde bu yazar.
            $table->string('title')->nullable();
            // Kurumsal müşterinin ticari unvanı (ör. Tura Bilişim Ltd. Şti.).
            $table->string('legal_name')->nullable();

            // Müşteri kartı: bireysel / kurumsal. Servis kayıtları ve cihazlar
            // müşteriye `account_id` ile bağlanır (bkz. App\Models\Account).
            $table->string('type', 32)->default('individual')->index();
            // Bireyselde TCKN, kurumsalda VKN; tek kolon, türle okunur.
            $table->string('tax_number', 11)->nullable()->index();
            $table->string('tax_office', 100)->nullable();
            $table->text('notes')->nullable();
            // KVKK: kişisel veriler silindiğinde (müşteri anonimleştirildiğinde).
            $table->timestamp('anonymized_at')->nullable();

            $table->timestamps();
        });

        // Kullanıcılar bir Account'a bağlanır (admin'ler için null).
        Schema::table('users', function (Blueprint $table) {
            $table->foreignUuid('account_id')
                ->nullable()
                ->after('media_directory')
                ->constrained('accounts')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('account_id');
        });

        Schema::dropIfExists('accounts');
    }
};
