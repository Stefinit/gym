<?php

namespace App\Models;

use App\Enums\BlockType;
use Database\Factories\WorkoutTemplateBlockFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkoutTemplateBlock extends Model
{
    /** @use HasFactory<WorkoutTemplateBlockFactory> */
    use HasFactory;

    protected $fillable = [
        'workout_template_id',
        'type',
        'label',
        'position',
        'planned_rounds',
        'rest_seconds',
    ];

    protected function casts(): array
    {
        return [
            'type' => BlockType::class,
            'position' => 'integer',
            'planned_rounds' => 'integer',
            'rest_seconds' => 'integer',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(WorkoutTemplate::class, 'workout_template_id');
    }

    public function exercises(): HasMany
    {
        return $this->hasMany(WorkoutTemplateExercise::class)->orderBy('position');
    }
}
