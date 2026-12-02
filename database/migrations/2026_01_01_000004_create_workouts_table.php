<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->enum('status', ['in_progress', 'completed'])->default('in_progress');
            $table->unsignedTinyInteger('feeling')->nullable();
            $table->unsignedTinyInteger('energy')->nullable();
            $table->decimal('body_weight_kg', 5, 2)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('ai_recommendation_id')->nullable()
                ->constrained('ai_recommendations')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'date']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('workout_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['superset', 'abs', 'single'])->default('superset');
            $table->string('label');
            $table->unsignedInteger('position')->default(0);
            $table->unsignedInteger('planned_rounds')->default(3);
            $table->unsignedInteger('rest_seconds')->nullable();
            $table->timestamps();

            $table->index(['workout_id', 'position']);
        });

        Schema::create('workout_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_block_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->unsignedInteger('target_reps')->nullable();
            $table->decimal('target_weight_kg', 6, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['workout_block_id', 'position']);
            $table->index('exercise_id');
        });

        Schema::create('exercise_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_exercise_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('set_number')->default(1);
            $table->unsignedInteger('reps')->nullable();
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->unsignedTinyInteger('rpe')->nullable();
            $table->boolean('is_warmup')->default(false);
            $table->boolean('completed')->default(false);
            $table->timestamps();

            $table->index(['workout_exercise_id', 'set_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exercise_sets');
        Schema::dropIfExists('workout_exercises');
        Schema::dropIfExists('workout_blocks');
        Schema::dropIfExists('workouts');
    }
};
