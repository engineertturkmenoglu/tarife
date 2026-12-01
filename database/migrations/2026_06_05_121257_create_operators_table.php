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
        Schema::create('operators', function (Blueprint $table) {
            $table->id();
            $table->string('name');                          // Turkcell, Vodafone, Türk Telekom
            $table->string('slug')->unique();
            $table->enum('type', ['mno', 'mvno'])->default('mno'); // ana operatör / sanal operatör
            $table->string('logo_path')->nullable();
            $table->string('website_url')->nullable();
            $table->string('affiliate_base_url')->nullable(); // yönlendirme linki tabanı
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('operators');
    }
};
