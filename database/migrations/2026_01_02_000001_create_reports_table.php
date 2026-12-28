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
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_no')->nullable()->unique();
            $table->foreignId('factory_id')->constrained('factories')->cascadeOnDelete();
            $table->string('kp');
            $table->string('buyer');
            $table->string('style');
            $table->string('item');
            $table->string('color');
            $table->string('pno')->nullable();
            $table->string('grouping');
            $table->string('pro')->nullable();
            $table->date('spreading_date')->nullable();
            $table->date('cutwork_date')->nullable();
            $table->date('panel_date')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('spreading_inspector_nik')->nullable();
            $table->string('spreading_inspector_name')->nullable();
            $table->unsignedTinyInteger('current_stage')->default(1);
            $table->unsignedInteger('revision')->default(1);
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('locked_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['factory_id', 'current_stage']);
            $table->index(['factory_id', 'kp']);
            $table->index(['factory_id', 'spreading_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
