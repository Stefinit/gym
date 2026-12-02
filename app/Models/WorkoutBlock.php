<?php

namespace App\Models;

use App\Enums\BlockType;
use Database\Factories\WorkoutBlockFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkoutBlock extends Model
{
    /** @use HasFactory<WorkoutBlockFactory> */
    use HasFactory;

    protected $fillable = [
        'workout_id',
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

    public function workout(): BelongsTo
    {
        return $this->belongsTo(Workout::class);
    }

    public function exercises(): HasMany
    {
        return $this->hasMany(WorkoutExercise::class)->orderBy('position');
    }
}
