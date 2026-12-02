<?php

namespace App\Models;

use App\Enums\PrType;
use Database\Factories\PersonalRecordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonalRecord extends Model
{
    /** @use HasFactory<PersonalRecordFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'exercise_id',
        'type',
        'value',
        'exercise_set_id',
        'achieved_on',
    ];

    protected function casts(): array
    {
        return [
            'type' => PrType::class,
            'value' => 'decimal:2',
            'achieved_on' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    public function exerciseSet(): BelongsTo
    {
        return $this->belongsTo(ExerciseSet::class);
    }
}
