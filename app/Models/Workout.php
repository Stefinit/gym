<?php

namespace App\Models;

use App\Enums\WorkoutStatus;
use Database\Factories\WorkoutFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Workout extends Model
{
    /** @use HasFactory<WorkoutFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date',
        'started_at',
        'finished_at',
        'status',
        'feeling',
        'energy',
        'body_weight_kg',
        'notes',
        'ai_recommendation_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'status' => WorkoutStatus::class,
            'feeling' => 'integer',
            'energy' => 'integer',
            'body_weight_kg' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function aiRecommendation(): BelongsTo
    {
        return $this->belongsTo(AiRecommendation::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(WorkoutBlock::class)->orderBy('position');
    }

    public function exercises(): HasManyThrough
    {
        return $this->hasManyThrough(WorkoutExercise::class, WorkoutBlock::class);
    }

    public function isCompleted(): bool
    {
        return $this->status === WorkoutStatus::Completed;
    }

    /**
     * Total volume (kg) = sum of reps * weight over completed, non-warmup sets.
     */
    public function totalVolume(): float
    {
        $volume = 0.0;

        foreach ($this->blocks as $block) {
            foreach ($block->exercises as $we) {
                foreach ($we->sets as $set) {
                    if ($set->completed && ! $set->is_warmup && $set->reps && $set->weight_kg) {
                        $volume += $set->reps * (float) $set->weight_kg;
                    }
                }
            }
        }

        return round($volume, 2);
    }

    public function durationMinutes(): ?int
    {
        if (! $this->started_at || ! $this->finished_at) {
            return null;
        }

        return (int) $this->started_at->diffInMinutes($this->finished_at);
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', WorkoutStatus::Completed);
    }
}
