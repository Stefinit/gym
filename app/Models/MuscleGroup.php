<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class MuscleGroup extends Model
{
    /** @use HasFactory<\Database\Factories\MuscleGroupFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'color',
        'sort_order',
    ];

    protected static function booted(): void
    {
        static::saving(function (MuscleGroup $group) {
            if (blank($group->slug)) {
                $group->slug = Str::slug($group->name);
            }
        });
    }

    public function exercises(): HasMany
    {
        return $this->hasMany(Exercise::class);
    }

    public function secondaryExercises(): BelongsToMany
    {
        return $this->belongsToMany(Exercise::class, 'exercise_muscle_group');
    }
}
