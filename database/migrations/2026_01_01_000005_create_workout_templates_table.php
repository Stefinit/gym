<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workout_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('user_id');
        });

        Schema::create('workout_template_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_template_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['superset', 'abs', 'single'])->default('superset');
            $table->string('label');
            $table->unsignedInteger('position')->default(0);
            $table->unsignedInteger('planned_rounds')->default(3);
            $table->unsignedInteger('rest_seconds')->nullable();
            $table->timestamps();

            $table->index(['workout_template_id', 'position'], 'wtb_tpl_pos_idx');
        });

        Schema::create('workout_template_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_template_block_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->unsignedInteger('target_reps')->nullable();
            $table->decimal('target_weight_kg', 6, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['workout_template_block_id', 'position'], 'wte_blk_pos_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workout_template_exercises');
        Schema::dropIfExists('workout_template_blocks');
        Schema::dropIfExists('workout_templates');
    }
};
