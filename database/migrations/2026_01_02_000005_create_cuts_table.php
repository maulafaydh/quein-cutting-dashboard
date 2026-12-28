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
        Schema::create('cuts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained('reports')->cascadeOnDelete();
            $table->string('cut_no');
            $table->unsignedInteger('qty_layer')->nullable();
            $table->unsignedInteger('inspect_qty')->nullable();
            $table->boolean('inspect_qty_manual')->default(false);
            $table->string('table_no')->nullable();
            $table->decimal('width', 6, 2)->nullable();
            $table->decimal('length', 6, 2)->nullable();
            $table->boolean('surface_pass')->default(true);
            $table->boolean('marker_ok')->default(true);
            $table->timestamps();

            $table->unique(['report_id', 'cut_no']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cuts');
    }
};
