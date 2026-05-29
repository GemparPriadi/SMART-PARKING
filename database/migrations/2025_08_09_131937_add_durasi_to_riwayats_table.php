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
       Schema::table('riwayats', function (Blueprint $table) {
            $table->timestamp('masuk_at')->nullable()->after('status');
            $table->timestamp('keluar_at')->nullable()->after('masuk_at');
            $table->unsignedInteger('durasi_menit')->nullable()->after('keluar_at');
            $table->unsignedBigInteger('paired_id')->nullable()->after('durasi_menit'); // opsional, link ke record masuk
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('riwayats', function (Blueprint $table) {
            $table->dropColumn(['masuk_at','keluar_at','durasi_menit','paired_id']);
        });
    }
};
