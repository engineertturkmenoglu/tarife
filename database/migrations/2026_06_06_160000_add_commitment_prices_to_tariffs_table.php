<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Taahhütlü / taahhütsüz fiyat ayrımı.
     *
     * Bazı operatörler (ör. Vodafone) aynı tarife için iki fiyat verir:
     * taahhüt verilirse düşük, verilmezse yüksek. Bu iki alan o çifti tutar.
     * Yalnızca operatör gerçekten iki fiyat sunduğunda doldurulur; aksi
     * hâlde null kalır ve arayüz tek fiyat (monthly_price) gösterir.
     */
    public function up(): void
    {
        Schema::table('tariffs', function (Blueprint $table) {
            $table->decimal('price_with_commitment', 10, 2)->nullable()->after('campaign_months'); // taahhütlü aylık ücret
            $table->decimal('price_no_commitment', 10, 2)->nullable()->after('price_with_commitment'); // taahhütsüz aylık ücret
        });
    }

    public function down(): void
    {
        Schema::table('tariffs', function (Blueprint $table) {
            $table->dropColumn(['price_with_commitment', 'price_no_commitment']);
        });
    }
};
