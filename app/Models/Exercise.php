<?php

namespace App\Models;

use App\Enums\Equipment;
use App\Enums\Measurement;
use Database\Factories\ExerciseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Exercise extends Model
{
    /** @use HasFactory<ExerciseFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'muscle_group_id',
        'name',
        'description',
        'equipment',
        'measurement',
        'weight_increment_kg',
        'is_unilateral',
        'video_url',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'equipment' => Equipment::class,
            'measurement' => Measurement::class,
            'weight_increment_kg' => 'decimal:2',
            'is_unilateral' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function muscleGroup(): BelongsTo
    {
        return $this->belongsTo(MuscleGroup::class);
    }

    public function secondaryMuscleGroups(): BelongsToMany
    {
        return $this->belongsToMany(MuscleGroup::class, 'exercise_muscle_group');
    }

    public function personalRecords(): HasMany
    {
        return $this->hasMany(PersonalRecord::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
