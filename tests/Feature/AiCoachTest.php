<?php

use App\Enums\AiStatus;
use App\Models\Exercise;
use App\Models\User;
use App\Services\Ai\GymCoach;
use App\Services\WorkoutService;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['anthropic.api_key' => 'test-key', 'anthropic.model' => 'claude-sonnet-5-5']);
});

function fakeToolResponse(array $plan): void
{
    Http::fake([
        'api.anthropic.com/*' => Http::response([
            'model' => 'claude-sonnet-5-5',
            'content' => [
                ['type' => 'tool_use', 'name' => 'propune_antrenament', 'input' => $plan],
            ],
            'usage' => ['input_tokens' => 1200, 'output_tokens' => 400],
        ]),
    ]);
}

function fakeTextResponse(string $text): void
{
    Http::fake([
        'api.anthropic.com/*' => Http::response([
            'model' => 'claude-sonnet-5-5',
            'content' => [['type' => 'text', 'text' => $text]],
            'usage' => ['input_tokens' => 800, 'output_tokens' => 200],
        ]),
    ]);
}

it('generates a next-workout plan and drops unknown exercise IDs', function () {
    $user = User::factory()->create();
    $valid = Exercise::factory()->create();

    fakeToolResponse([
        'summary' => 'Plan echilibrat full-body.',
        'blocks' => [
            [
                'type' => 'superset',
                'label' => 'Superset 1',
                'rounds' => 3,
                'rest_seconds' => 90,
                'exercises' => [
                    ['exercise_id' => $valid->id, 'target_reps' => 10, 'target_weight_kg' => 20],
                    ['exercise_id' => 999999, 'target_reps' => 10], // unknown → dropped
                ],
            ],
        ],
    ]);

    $rec = app(GymCoach::class)->requestNextWorkout($user);
    $rec->refresh();

    expect($rec->status)->toBe(AiStatus::Done)
        ->and($rec->response_text)->toContain('echilibrat')
        ->and($rec->input_tokens)->toBe(1200)
        ->and($rec->response_json['blocks'][0]['exercises'])->toHaveCount(1)
        ->and($rec->response_json['blocks'][0]['exercises'][0]['exercise_id'])->toBe($valid->id);
});

it('builds an in-progress workout from a validated AI plan', function () {
    $user = User::factory()->create();
    $valid = Exercise::factory()->create();

    fakeToolResponse([
        'summary' => 'Test',
        'blocks' => [[
            'type' => 'superset', 'label' => 'Superset 1', 'rounds' => 3,
            'exercises' => [['exercise_id' => $valid->id, 'target_reps' => 10, 'target_weight_kg' => 20]],
        ]],
    ]);

    $rec = app(GymCoach::class)->requestNextWorkout($user);
    $workout = app(WorkoutService::class)->createFromAiPlan($user, $rec->refresh());

    expect($workout->ai_recommendation_id)->toBe($rec->id)
        ->and($workout->blocks[0]->exercises[0]->exercise_id)->toBe($valid->id)
        ->and($rec->refresh()->applied_at)->not->toBeNull();
});

it('does not call the API twice for identical input (dedupe by hash)', function () {
    $user = User::factory()->create();
    Exercise::factory()->create();

    fakeTextResponse('Răspuns.');

    $first = app(GymCoach::class)->requestProgression($user);
    $second = app(GymCoach::class)->requestProgression($user);

    expect($second->id)->toBe($first->id);
    Http::assertSentCount(1);
});

it('marks a recommendation failed when the API errors', function () {
    $user = User::factory()->create();

    Http::fake(['api.anthropic.com/*' => Http::response(['error' => 'boom'], 500)]);

    $rec = app(GymCoach::class)->requestWeeklyReport($user);
    $rec->refresh();

    expect($rec->status)->toBe(AiStatus::Failed)
        ->and($rec->error)->not->toBeNull();
});

it('reports disabled when no API key is configured', function () {
    config(['anthropic.api_key' => null]);

    expect(app(GymCoach::class)->enabled())->toBeFalse();
});

it('sends a database notification when the weekly report is ready', function () {
    $user = User::factory()->create();
    fakeTextResponse("## Rezumat\nSăptămână bună.");

    $rec = app(GymCoach::class)->requestWeeklyReport($user)->refresh();

    expect($rec->status->value)->toBe('done')
        ->and($user->notifications()->count())->toBe(1);
});
