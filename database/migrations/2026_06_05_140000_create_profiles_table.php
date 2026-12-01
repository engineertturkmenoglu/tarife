<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kullanıcı onboarding profilleri.
 *
 * Kullanıcı başına TEK güncel profil (upsert). Alanlar OnboardingProfile DTO'sunu
 * birebir yansıtır; istatistik/segmentasyon/reklam hedefleme için doğrudan
 * sorgulanabilsin diye yapılandırılmış kolonlar + flags JSON olarak tutulur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

            $table->string('intent');                          // yeni_hat | tasima
            $table->string('current_operator')->nullable();    // tasima: mevcut operatör slug'ı
            $table->unsignedInteger('current_payment')->nullable(); // tasima: şu anki aylık ödeme (₺)
            $table->string('switch_reason')->nullable();       // tasima: ucuz|internet|dakika|5g
            $table->string('line_for')->nullable();            // yeni_hat: kendim|cocuk|aile|kisa_sureli
            $table->string('type')->nullable();                // faturali|faturasiz (null=farketmez)
            $table->string('usage_data');                      // dusuk|orta|yuksek|sinirsiz
            $table->unsignedInteger('budget_max')->nullable(); // aylık bütçe tavanı (₺)
            $table->json('flags')->nullable();                 // ["5g","taahhutsuz",...]

            $table->timestamp('completed_at')->nullable();     // son onboarding tamamlama anı
            $table->timestamps();

            // İstatistik sorguları için sık gruplanacak alanlar
            $table->index('intent');
            $table->index('current_operator');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
