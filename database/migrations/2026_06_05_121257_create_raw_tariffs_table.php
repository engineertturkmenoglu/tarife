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
        Schema::create('raw_tariffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->string('adapter');                  // hangi scraper çekti (ör. turk_telekom_api)
            $table->string('external_id')->nullable();  // operatörün tarife id'si
            $table->json('payload');                    // ham/işlenmemiş veri
            $table->string('hash', 64)->index();        // payload hash'i — değişti mi diye karşılaştırmak için
            $table->boolean('processed')->default(false); // normalize edildi mi
            $table->timestamp('scraped_at');
            $table->timestamps();

            $table->index(['operator_id', 'external_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('raw_tariffs');
    }
};
