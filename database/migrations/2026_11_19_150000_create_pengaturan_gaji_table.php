<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_gaji', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('honor_per_jp')->default(10000);
            $table->unsignedSmallInteger('menit_per_jp')->default(40);
            $table->unsignedInteger('transport_per_km')->default(1000);
            $table->unsignedInteger('honor_rapat')->default(20000);
            $table->unsignedInteger('honor_piket')->default(10000);
            $table->unsignedInteger('potongan_donasi_per_anak')->default(50000);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_gaji');
    }
};
