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
        Schema::create('report_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained('reports')->cascadeOnDelete();
            $table->unsignedTinyInteger('stage'); // 1: Spreading, 2: Cutwork, 3: Panel
            $table->enum('status', ['none', 'draft', 'submitted', 'returned', 'approved'])->default('none');
            $table->date('work_date')->nullable();
            $table->string('operator_nik')->nullable();
            $table->string('operator_name')->nullable();
            $table->foreignId('inspector_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('inspector_nik')->nullable();
            $table->string('inspector_name')->nullable();
            $table->unsignedInteger('revision')->default(1);
            $table->unsignedInteger('submitted_revision')->nullable();
            $table->unsignedInteger('approved_revision')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('return_note')->nullable();
            $table->timestamps();

            $table->unique(['report_id', 'stage']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_stages');
    }
};
