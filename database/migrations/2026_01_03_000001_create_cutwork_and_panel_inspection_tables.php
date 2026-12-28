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
        Schema::create('report_artwork_panels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained('reports')->cascadeOnDelete();
            $table->foreignId('panel_master_id')->constrained('panel_masters')->cascadeOnDelete();
            $table->string('panel_name');
            $table->timestamps();

            $table->unique(['report_id', 'panel_master_id']);
        });

        Schema::create('cutwork_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cut_id')->constrained('cuts')->cascadeOnDelete();
            $table->string('size_label', 50); // e.g. "30/1"
            $table->foreignId('panel_master_id')->constrained('panel_masters')->cascadeOnDelete();
            $table->string('panel_name');
            $table->string('remark')->nullable();
            $table->smallInteger('top_x')->nullable();
            $table->smallInteger('top_y')->nullable();
            $table->smallInteger('center_x')->nullable();
            $table->smallInteger('center_y')->nullable();
            $table->smallInteger('bottom_x')->nullable();
            $table->smallInteger('bottom_y')->nullable();
            $table->string('result', 10)->nullable(); // 'ok' or 'fail'
            $table->timestamps();

            $table->unique(['cut_id', 'size_label', 'panel_master_id']);
        });

        Schema::create('panel_inspection_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cut_id')->constrained('cuts')->cascadeOnDelete();
            $table->string('size_label', 50);
            $table->foreignId('panel_master_id')->constrained('panel_masters')->cascadeOnDelete();
            $table->string('panel_name');
            $table->unsignedInteger('qty_inspect')->default(0);
            $table->boolean('qty_inspect_manual')->default(false);
            $table->timestamps();

            $table->unique(['cut_id', 'size_label', 'panel_master_id']);
        });

        Schema::create('panel_inspection_defects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('panel_inspection_row_id')->constrained('panel_inspection_rows')->cascadeOnDelete();
            $table->foreignId('defect_code_id')->constrained('defect_codes')->cascadeOnDelete();
            $table->string('fabric_no', 50);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('panel_inspection_defects');
        Schema::dropIfExists('panel_inspection_rows');
        Schema::dropIfExists('cutwork_rows');
        Schema::dropIfExists('report_artwork_panels');
    }
};
