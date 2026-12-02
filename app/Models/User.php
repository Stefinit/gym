<?php

namespace App\Models;

use App\Enums\Goal;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'height_cm',
        'birth_year',
        'goal',
        'experience_notes',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'goal' => Goal::class,
            'height_cm' => 'integer',
            'birth_year' => 'integer',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        // Private app: every seeded user may enter the single panel.
        return true;
    }

    public function age(): ?int
    {
        return $this->birth_year ? (int) now()->year - $this->birth_year : null;
    }

    public function workouts(): HasMany
    {
        return $this->hasMany(Workout::class);
    }

    public function templates(): HasMany
    {
        return $this->hasMany(WorkoutTemplate::class);
    }

    public function personalRecords(): HasMany
    {
        return $this->hasMany(PersonalRecord::class);
    }

    public function aiRecommendations(): HasMany
    {
        return $this->hasMany(AiRecommendation::class);
    }
}
