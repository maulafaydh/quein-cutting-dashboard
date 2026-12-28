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
        Schema::table('reports', function (Blueprint $table) {
            $table->index(['factory_id', 'buyer', 'style', 'item'], 'reports_factory_buyer_style_item_idx');
        });

        Schema::table('report_stages', function (Blueprint $table) {
            $table->index(['stage', 'status', 'approved_at'], 'report_stages_stage_status_approved_idx');
        });

        Schema::table('cutwork_rows', function (Blueprint $table) {
            $table->index(['cut_id', 'result'], 'cutwork_rows_cut_id_result_idx');
        });

        Schema::table('spreading_rolls', function (Blueprint $table) {
            $table->index(['lot_id', 'result'], 'spreading_rolls_lot_id_result_idx');
        });

        Schema::table('panel_inspection_defects', function (Blueprint $table) {
            $table->index(['panel_inspection_row_id', 'defect_code_id'], 'panel_defects_row_code_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex('reports_factory_buyer_style_item_idx');
        });

        Schema::table('report_stages', function (Blueprint $table) {
            $table->dropIndex('report_stages_stage_status_approved_idx');
        });

        Schema::table('cutwork_rows', function (Blueprint $table) {
            $table->dropIndex('cutwork_rows_cut_id_result_idx');
        });

        Schema::table('spreading_rolls', function (Blueprint $table) {
            $table->dropIndex('spreading_rolls_lot_id_result_idx');
        });

        Schema::table('panel_inspection_defects', function (Blueprint $table) {
            $table->dropIndex('panel_defects_row_code_idx');
        });
    }
};
