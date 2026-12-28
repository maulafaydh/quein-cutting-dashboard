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
        Schema::create('roll_defects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('roll_id')->constrained('spreading_rolls')->cascadeOnDelete();
            $table->foreignId('defect_code_id')->constrained('defect_codes')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('roll_defects');
    }
};
