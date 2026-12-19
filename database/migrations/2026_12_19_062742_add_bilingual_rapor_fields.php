<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('foundation_name_ar')->nullable();
            $table->string('school_name_ma_ar')->nullable();
            $table->string('school_name_mts_ar')->nullable();
            $table->string('location_ar')->nullable();
            $table->string('sign_place_ar')->nullable();
        });

        Schema::table('gurus', function (Blueprint $table) {
            $table->string('unit', 10)->nullable()->after('kelas_id');
        });

        Schema::table('mata_pelajarans', function (Blueprint $table) {
            $table->string('kategori', 20)->default('reguler')->after('unit');
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn([
                'foundation_name_ar',
                'school_name_ma_ar',
                'school_name_mts_ar',
                'location_ar',
                'sign_place_ar',
            ]);
        });

        Schema::table('gurus', function (Blueprint $table) {
            $table->dropColumn('unit');
        });

        Schema::table('mata_pelajarans', function (Blueprint $table) {
            $table->dropColumn('kategori');
        });
    }
};
