<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('predikat_mumtaz_min')->default(90);
            $table->unsignedTinyInteger('predikat_jayyid_jiddan_min')->default(80);
            $table->unsignedTinyInteger('predikat_jayyid_min')->default(70);
            $table->unsignedTinyInteger('predikat_maqbul_min')->default(60);
            $table->unsignedTinyInteger('predikat_dhoif_min')->default(50);
            $table->unsignedTinyInteger('predikat_manqul_min')->default(40);
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn([
                'predikat_mumtaz_min',
                'predikat_jayyid_jiddan_min',
                'predikat_jayyid_min',
                'predikat_maqbul_min',
                'predikat_dhoif_min',
                'predikat_manqul_min',
            ]);
        });
    }
};
