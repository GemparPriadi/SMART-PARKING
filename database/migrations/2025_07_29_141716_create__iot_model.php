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
        Schema::create('iot_model', function (Blueprint $table) {
            $table->id(); // ID otomatis
            $table->string('name'); // Nama perangkat
            $table->boolean('status')->default(false); // Status ON/OFF, default false
            $table->timestamps(); // created_at dan updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('iot_model');
    }
};
