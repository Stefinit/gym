<?php

namespace App\Models;

use Database\Factories\WorkoutTemplateExerciseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkoutTemplateExercise extends Model
{
    /** @use HasFactory<WorkoutTemplateExerciseFactory> */
    use HasFactory;

    protected $fillable = [
        'workout_template_block_id',
        'exercise_id',
        'position',
        'target_reps',
        'target_weight_kg',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'target_reps' => 'integer',
            'target_weight_kg' => 'decimal:2',
        ];
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(WorkoutTemplateBlock::class, 'workout_template_block_id');
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }
}
