<?php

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
        Schema::create('tariffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->string('external_id')->nullable();        // operatörün kendi tarife id'si (eşleştirme)
            $table->string('name');
            $table->string('slug')->index();
            $table->enum('type', ['faturali', 'faturasiz'])->default('faturali'); // postpaid / prepaid

            // --- Fiyat ---
            $table->decimal('monthly_price', 10, 2);          // normal aylık ücret (₺)
            $table->decimal('campaign_price', 10, 2)->nullable();  // kampanyalı/indirimli ücret
            $table->unsignedSmallInteger('campaign_months')->nullable(); // kampanya kaç ay geçerli

            // --- İnternet ---
            $table->decimal('internet_gb', 8, 2)->nullable(); // null + is_unlimited_data=true => sınırsız
            $table->boolean('is_unlimited_data')->default(false);

            // --- Konuşma / SMS ---
            $table->unsignedInteger('voice_minutes')->nullable();
            $table->boolean('is_unlimited_voice')->default(false);
            $table->unsignedInteger('sms_count')->nullable();
            $table->boolean('is_unlimited_sms')->default(false);

            // --- Özellikler ---
            $table->boolean('has_5g')->default(false);
            $table->boolean('has_commitment')->default(false); // taahhüt var mı
            $table->unsignedSmallInteger('commitment_months')->nullable();
            $table->unsignedTinyInteger('min_age')->nullable(); // hedef yaş aralığı (genç/öğrenci tarifeleri)
            $table->unsignedTinyInteger('max_age')->nullable();
            $table->json('target_audience')->nullable();        // ["ogrenci","genc"] gibi etiketler

            // --- Sıralama için önceden hesaplanan metrikler ---
            $table->decimal('price_per_gb', 10, 2)->nullable()->index();   // ₺/GB (en adil kıyas)
            $table->decimal('effective_price', 10, 2)->nullable()->index(); // sıralamada kullanılacak fiyat (kampanyalı varsa o)

            // --- Kaynak / yönlendirme ---
            $table->string('source_url')->nullable();           // verinin çekildiği sayfa
            $table->string('affiliate_url')->nullable();        // kullanıcının yönlendirileceği link

            // --- Durum ---
            $table->boolean('is_published')->default(false);    // admin onayından sonra true
            $table->boolean('is_active')->default(true);        // operatörde hâlâ mevcut mu
            $table->timestamp('last_scraped_at')->nullable();
            $table->timestamps();

            $table->index(['operator_id', 'type']);
            $table->index(['is_published', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tariffs');
    }
};
