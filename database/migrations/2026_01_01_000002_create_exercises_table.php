<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('muscle_group_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('equipment', [
                'barbell', 'dumbbell', 'machine', 'cable',
                'bodyweight', 'kettlebell', 'band', 'other',
            ])->default('other');
            $table->enum('measurement', ['weight_reps', 'reps_only', 'time'])->default('weight_reps');
            $table->decimal('weight_increment_kg', 4, 2)->default(2.5);
            $table->boolean('is_unilateral')->default(false);
            $table->string('video_url')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('muscle_group_id');
            $table->index('is_active');
        });

        // Secondary muscle groups worked by an exercise.
        Schema::create('exercise_muscle_group', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->foreignId('muscle_group_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['exercise_id', 'muscle_group_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exercise_muscle_group');
        Schema::dropIfExists('exercises');
    }
};
