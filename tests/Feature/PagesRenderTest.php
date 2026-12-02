<?php

use App\Filament\Pages\AntrenamentActiv;
use App\Filament\Pages\IntreabaAntrenorul;
use App\Filament\Pages\ProfilulMeu;
use App\Filament\Pages\Progres;
use App\Filament\Resources\AiRecommendations\AiRecommendationResource;
use App\Filament\Resources\Exercises\ExerciseResource;
use App\Filament\Resources\MuscleGroups\MuscleGroupResource;
use App\Filament\Resources\Workouts\WorkoutResource;
use App\Filament\Resources\WorkoutTemplates\WorkoutTemplateResource;
use App\Models\Exercise;
use App\Models\ExerciseSet;
use App\Models\MuscleGroup;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutBlock;
use App\Models\WorkoutExercise;
use Database\Seeders\ExerciseSeeder;
use Database\Seeders\MuscleGroupSeeder;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\seed;

beforeEach(function () {
    config(['anthropic.api_key' => null]);
    seed([MuscleGroupSeeder::class, ExerciseSeeder::class]);
    $this->user = User::factory()->create();
    actingAs($this->user);
});

it('renders the dashboard with a bit of history', function () {
    $exercise = Exercise::first();
    $workout = Workout::factory()->for($this->user)->create(['body_weight_kg' => 70]);
    $block = WorkoutBlock::factory()->for($workout)->create();
    $we = WorkoutExercise::factory()->for($block, 'block')->for($exercise)->create();
    ExerciseSet::factory()->for($we)->create(['reps' => 10, 'weight_kg' => 40]);

    actingAs($this->user)->get('/')
        ->assertSuccessful()
        ->assertSee('manifest.webmanifest', false)
        ->assertSee('/sw.js', false);
});

it('renders every main panel page', function () {
    $urls = [
        '/',
        MuscleGroupResource::getUrl('index'),
        ExerciseResource::getUrl('index'),
        ExerciseResource::getUrl('view', ['record' => Exercise::first()]),
        WorkoutResource::getUrl('index'),
        WorkoutTemplateResource::getUrl('index'),
        WorkoutTemplateResource::getUrl('create'),
        AiRecommendationResource::getUrl('index'),
        AntrenamentActiv::getUrl(),
        Progres::getUrl(),
        ProfilulMeu::getUrl(),
        IntreabaAntrenorul::getUrl(),
    ];

    foreach ($urls as $url) {
        actingAs($this->user)->get($url)->assertSuccessful();
    }
});

it('loads muscle groups and exercises from the seeders', function () {
    expect(MuscleGroup::count())->toBe(10)
        ->and(Exercise::count())->toBe(50);
});

it('exports the user workouts as CSV', function () {
    $exercise = Exercise::first();
    $workout = Workout::factory()->for($this->user)->create();
    $block = WorkoutBlock::factory()->for($workout)->create();
    $we = WorkoutExercise::factory()->for($block, 'block')->for($exercise)->create();
    ExerciseSet::factory()->for($we)->create(['reps' => 10, 'weight_kg' => 40]);

    $response = actingAs($this->user)->get(route('export.workouts'));
    $response->assertSuccessful();
    expect($response->headers->get('content-type'))->toContain('text/csv');
});
