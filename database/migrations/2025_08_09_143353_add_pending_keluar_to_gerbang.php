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
        Schema::table('gerbang', function (Blueprint $table) {
            $table->boolean('pending_keluar')->default(false)->after('gerbang');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gerbang', function (Blueprint $table) {
            $table->dropColumn('pending_keluar');
        });
    }
};
