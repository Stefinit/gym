<?php

namespace App\Services\Ai;

use App\Enums\AiStatus;
use App\Enums\AiType;
use App\Jobs\GenerateAiRecommendation;
use App\Models\AiRecommendation;
use App\Models\Exercise;
use App\Models\User;
use App\Models\Workout;
use App\Services\TrainingAnalyzer;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Throwable;

class GymCoach
{
    public function __construct(
        protected ClaudeClient $client,
        protected TrainingAnalyzer $analyzer,
    ) {}

    public function enabled(): bool
    {
        return $this->client->configured();
    }

    public function systemPrompt(User $user): string
    {
        return View::make('ai.system-prompt', [
            'goal' => $user->goal?->getLabel(),
            'notes' => $user->experience_notes,
        ])->render();
    }

    // ----- Public request methods (create pending row + queue the job) -----

    public function requestNextWorkout(User $user): AiRecommendation
    {
        $snapshot = $this->analyzer->compactContext($user);

        return $this->queue($user, AiType::NextWorkout, $snapshot);
    }

    public function requestPostWorkoutReview(Workout $workout): AiRecommendation
    {
        $workout->loadMissing('blocks.exercises.exercise.muscleGroup', 'blocks.exercises.sets');

        $snapshot = [
            'workout_id' => $workout->id,
            'date' => $workout->date->format('Y-m-d'),
            'feeling' => $workout->feeling,
            'energy' => $workout->energy,
            'blocks' => $workout->blocks->map(fn ($b) => [
                'label' => $b->label,
                'type' => $b->type->value,
                'exercises' => $b->exercises->map(fn ($we) => [
                    'name' => $we->exercise?->name,
                    'group' => $we->exercise?->muscleGroup?->name,
                    'target' => $we->target_reps ? $we->target_reps.'x'.$we->target_weight_kg : null,
                    'sets' => $we->sets->where('completed', true)->where('is_warmup', false)
                        ->map(fn ($s) => [$s->reps, $s->weight_kg ? (float) $s->weight_kg : null, $s->rpe])
                        ->values(),
                ])->values(),
            ])->values(),
        ];

        return $this->queue($workout->user, AiType::PostWorkoutReview, $snapshot, $workout);
    }

    public function requestProgression(User $user): AiRecommendation
    {
        $snapshot = [
            'candidates' => $this->analyzer->progressionCandidates($user)->values(),
            'profile' => [
                'goal' => $user->goal?->value,
                'notes' => $user->experience_notes,
            ],
        ];

        return $this->queue($user, AiType::Progression, $snapshot);
    }

    public function requestWeeklyReport(User $user): AiRecommendation
    {
        $snapshot = $this->analyzer->compactContext($user);
        $snapshot['week_of'] = now()->startOfWeek()->format('Y-m-d');

        return $this->queue($user, AiType::WeeklyReport, $snapshot, dedupe: false);
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     */
    public function requestChat(User $user, string $question, array $history = []): AiRecommendation
    {
        $snapshot = [
            'question' => $question,
            'history' => $history,
            'context' => $this->analyzer->compactContext($user),
            'at' => now()->timestamp,
        ];

        return $this->queue($user, AiType::Chat, $snapshot, dedupe: false);
    }

    // ----- Generation (called from the queued job) -----

    public function generate(AiRecommendation $rec): void
    {
        if ($rec->isDone()) {
            return;
        }

        try {
            match ($rec->type) {
                AiType::NextWorkout => $this->generateNextWorkout($rec),
                AiType::PostWorkoutReview => $this->generateText($rec, $this->postWorkoutPrompt($rec)),
                AiType::Progression => $this->generateText($rec, $this->progressionPrompt($rec)),
                AiType::WeeklyReport => $this->generateText($rec, $this->weeklyReportPrompt($rec)),
                AiType::Chat => $this->generateChat($rec),
            };

            $this->notify($rec);
        } catch (Throwable $e) {
            $rec->forceFill([
                'status' => AiStatus::Failed,
                'error' => $e->getMessage(),
            ])->save();
        }
    }

    /**
     * Send a Filament database notification for the review / weekly report.
     */
    protected function notify(AiRecommendation $rec): void
    {
        if (! in_array($rec->type, [AiType::PostWorkoutReview, AiType::WeeklyReport], true)) {
            return;
        }

        Notification::make()
            ->title($rec->type->getLabel())
            ->body(Str::limit(strip_tags((string) $rec->response_text), 160))
            ->icon('heroicon-o-sparkles')
            ->sendToDatabase($rec->user);
    }

    // ----- Internals -----

    protected function queue(User $user, AiType $type, array $snapshot, ?Workout $workout = null, bool $dedupe = true): AiRecommendation
    {
        $hash = hash('sha256', $type->value.'|'.json_encode($snapshot));

        if ($dedupe) {
            $existing = AiRecommendation::query()
                ->where('user_id', $user->id)
                ->where('type', $type)
                ->where('input_hash', $hash)
                ->where('status', AiStatus::Done)
                ->latest()
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        $rec = AiRecommendation::create([
            'user_id' => $user->id,
            'type' => $type,
            'input_hash' => $hash,
            'input_snapshot' => $snapshot,
            'status' => AiStatus::Pending,
        ]);

        GenerateAiRecommendation::dispatch($rec->id);

        return $rec;
    }

    protected function generateNextWorkout(AiRecommendation $rec): void
    {
        $user = $rec->user;

        $result = $this->client->message(
            system: $this->systemPrompt($user),
            messages: [[
                'role' => 'user',
                'content' => "Pe baza datelor de antrenament de mai jos, propune următorul antrenament complet.\n".
                    "Păstrează structura: 2 superseturi × 3 exerciții (grupe musculare diferite) + Presă 2 exerciții × 4 runde.\n".
                    "Prioritizează grupele neglijate și echilibrează volumul. Folosește DOAR exercise_id-urile din catalogul furnizat.\n\n".
                    'DATE: '.json_encode($rec->input_snapshot, JSON_UNESCAPED_UNICODE),
            ]],
            tools: [$this->nextWorkoutTool()],
            toolChoice: ['type' => 'tool', 'name' => 'propune_antrenament'],
        );

        $plan = $this->validatePlan($result['tool_input'] ?? []);

        $rec->forceFill([
            'status' => AiStatus::Done,
            'response_json' => $plan,
            'response_text' => $plan['summary'] ?? $result['text'] ?? '',
            'model' => $result['model'],
            'input_tokens' => $result['input_tokens'],
            'output_tokens' => $result['output_tokens'],
        ])->save();
    }

    protected function generateText(AiRecommendation $rec, string $prompt): void
    {
        $result = $this->client->message(
            system: $this->systemPrompt($rec->user),
            messages: [['role' => 'user', 'content' => $prompt]],
        );

        $rec->forceFill([
            'status' => AiStatus::Done,
            'response_text' => $result['text'],
            'model' => $result['model'],
            'input_tokens' => $result['input_tokens'],
            'output_tokens' => $result['output_tokens'],
        ])->save();
    }

    protected function generateChat(AiRecommendation $rec): void
    {
        $snapshot = $rec->input_snapshot;
        $messages = [];

        foreach ($snapshot['history'] ?? [] as $turn) {
            $messages[] = ['role' => $turn['role'], 'content' => $turn['content']];
        }

        $messages[] = [
            'role' => 'user',
            'content' => $snapshot['question']."\n\n(Context antrenament: ".json_encode($snapshot['context'], JSON_UNESCAPED_UNICODE).')',
        ];

        $result = $this->client->message(
            system: $this->systemPrompt($rec->user),
            messages: $messages,
        );

        $rec->forceFill([
            'status' => AiStatus::Done,
            'response_text' => $result['text'],
            'model' => $result['model'],
            'input_tokens' => $result['input_tokens'],
            'output_tokens' => $result['output_tokens'],
        ])->save();
    }

    protected function postWorkoutPrompt(AiRecommendation $rec): string
    {
        return "Analizează acest antrenament tocmai terminat. Spune pe scurt (maxim 3 puncte bullet): ce a mers bine, eventuale recorduri, ce de ajustat data viitoare.\n\n".
            'ANTRENAMENT: '.json_encode($rec->input_snapshot, JSON_UNESCAPED_UNICODE);
    }

    protected function progressionPrompt(AiRecommendation $rec): string
    {
        return "Pentru fiecare exercițiu candidat de mai jos, confirmă sau ajustează recomandarea (crește / menține / scade / schimbă exercițiul), cu greutatea sugerată în kg și un motiv scurt. Dacă nu există candidați, spune ce ar trebui să logheze pentru a putea evalua.\n\n".
            'CANDIDAȚI: '.json_encode($rec->input_snapshot, JSON_UNESCAPED_UNICODE);
    }

    protected function weeklyReportPrompt(AiRecommendation $rec): string
    {
        return "Scrie un raport săptămânal scurt: rezumat, consistență, progres, și focusul pentru săptămâna următoare. Folosește titluri scurte.\n\n".
            'DATE: '.json_encode($rec->input_snapshot, JSON_UNESCAPED_UNICODE);
    }

    /**
     * The forced tool schema for a next-workout plan.
     *
     * @return array<string, mixed>
     */
    protected function nextWorkoutTool(): array
    {
        return [
            'name' => 'propune_antrenament',
            'description' => 'Propune un antrenament structurat pe blocuri și exerciții.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'summary' => [
                        'type' => 'string',
                        'description' => 'Explicație scurtă în română a planului, motivând alegerile.',
                    ],
                    'blocks' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'type' => ['type' => 'string', 'enum' => ['superset', 'abs', 'single']],
                                'label' => ['type' => 'string'],
                                'rounds' => ['type' => 'integer'],
                                'rest_seconds' => ['type' => 'integer'],
                                'exercises' => [
                                    'type' => 'array',
                                    'items' => [
                                        'type' => 'object',
                                        'properties' => [
                                            'exercise_id' => ['type' => 'integer'],
                                            'target_reps' => ['type' => 'integer'],
                                            'target_weight_kg' => ['type' => 'number'],
                                            'note' => ['type' => 'string'],
                                        ],
                                        'required' => ['exercise_id'],
                                    ],
                                ],
                            ],
                            'required' => ['type', 'label', 'rounds', 'exercises'],
                        ],
                    ],
                ],
                'required' => ['summary', 'blocks'],
            ],
        ];
    }

    /**
     * Validate a plan from Claude: keep only real, active exercise IDs.
     *
     * @param  array<string, mixed>  $plan
     * @return array<string, mixed>
     */
    public function validatePlan(array $plan): array
    {
        $validIds = Exercise::query()->active()->pluck('id')->all();
        $validIds = array_flip($validIds);

        $blocks = [];

        foreach ($plan['blocks'] ?? [] as $block) {
            $exercises = [];
            foreach ($block['exercises'] ?? [] as $ex) {
                $id = (int) ($ex['exercise_id'] ?? 0);
                if (isset($validIds[$id])) {
                    $exercises[] = $ex;
                }
            }

            // Skip blocks that ended up with no valid exercises.
            if ($exercises !== []) {
                $block['exercises'] = $exercises;
                $blocks[] = $block;
            }
        }

        $plan['blocks'] = $blocks;

        return $plan;
    }
}
