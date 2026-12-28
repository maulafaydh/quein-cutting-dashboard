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
        Schema::create('spreading_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cut_id')->constrained('cuts')->cascadeOnDelete();
            $table->string('lot_no');
            $table->enum('moisture_result', ['Pass', 'Fail'])->default('Pass');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spreading_lots');
    }
};
