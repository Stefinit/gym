<?php

namespace App\Models;

use Database\Factories\ExerciseSetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExerciseSet extends Model
{
    /** @use HasFactory<ExerciseSetFactory> */
    use HasFactory;

    protected $fillable = [
        'workout_exercise_id',
        'set_number',
        'reps',
        'weight_kg',
        'duration_seconds',
        'rpe',
        'is_warmup',
        'completed',
    ];

    protected function casts(): array
    {
        return [
            'set_number' => 'integer',
            'reps' => 'integer',
            'weight_kg' => 'decimal:2',
            'duration_seconds' => 'integer',
            'rpe' => 'integer',
            'is_warmup' => 'boolean',
            'completed' => 'boolean',
        ];
    }

    public function workoutExercise(): BelongsTo
    {
        return $this->belongsTo(WorkoutExercise::class);
    }

    public function volume(): float
    {
        return ($this->reps && $this->weight_kg) ? $this->reps * (float) $this->weight_kg : 0.0;
    }

    /**
     * Estimated one-rep max (Epley formula).
     */
    public function estimated1Rm(): ?float
    {
        if (! $this->reps || ! $this->weight_kg) {
            return null;
        }

        return round((float) $this->weight_kg * (1 + $this->reps / 30), 2);
    }
}
