<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkoutTemplate extends Model
{
    /** @use HasFactory<\Database\Factories\WorkoutTemplateFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'notes',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(WorkoutTemplateBlock::class)->orderBy('position');
    }
}
