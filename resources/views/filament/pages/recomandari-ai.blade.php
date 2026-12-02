@php
    use Illuminate\Support\Str;
    $names = $this->exerciseNames();
    $next = $this->latestNextWorkout();
    $progression = $this->latestProgression();
    $trim = fn ($v) => $v === null ? '' : rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
@endphp

<x-filament-panels::page>
    @unless ($this->enabled())
        <div class="rounded-xl border border-amber-300/40 bg-amber-50 dark:bg-amber-500/10 p-4 text-sm">
            {{ __('app.ai_disabled') }}
        </div>
    @else
        <div class="space-y-6" @if ($pendingNextId || $pendingProgressionId) wire:poll.2s="poll" @endif>

            {{-- ===== Next workout ===== --}}
            <div class="rounded-2xl border border-gray-200 dark:border-white/10 p-5">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-lg font-semibold">✨ {{ __('app.next_workout') }}</h2>
                    <x-filament::button wire:click="requestNextWorkout" :disabled="(bool) $pendingNextId" icon="heroicon-o-sparkles">
                        Cere recomandare
                    </x-filament::button>
                </div>

                @if ($pendingNextId)
                    <p class="text-sm text-amber-600 dark:text-amber-400">{{ __('app.ai_thinking') }}</p>
                @elseif ($next)
                    @if ($next->response_text)
                        <div class="prose prose-sm dark:prose-invert max-w-none mb-4">
                            {!! Str::markdown($next->response_text, ['html_input' => 'escape']) !!}
                        </div>
                    @endif

                    @foreach (($next->response_json['blocks'] ?? []) as $block)
                        <div class="mb-3 rounded-xl border border-gray-100 dark:border-white/10 overflow-hidden">
                            <div class="flex items-center justify-between bg-gray-50 dark:bg-white/5 px-4 py-2 text-sm font-medium">
                                <span>{{ $block['label'] ?? 'Bloc' }}</span>
                                <span class="text-gray-500">{{ $block['rounds'] ?? 3 }} {{ __('app.rounds') }}</span>
                            </div>
                            <div class="divide-y divide-gray-100 dark:divide-white/5">
                                @foreach (($block['exercises'] ?? []) as $ex)
                                    <div class="flex items-center justify-between px-4 py-2 text-sm">
                                        <span>{{ $names[$ex['exercise_id']] ?? ('#'.$ex['exercise_id']) }}</span>
                                        <span class="text-gray-500">
                                            @if (!empty($ex['target_reps'])){{ $ex['target_reps'] }} rep @endif
                                            @if (!empty($ex['target_weight_kg']))· {{ $trim($ex['target_weight_kg']) }} kg @endif
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    <x-filament::button color="success" wire:click="startFromAi({{ $next->id }})" icon="heroicon-o-play">
                        {{ __('app.ai_start_this') }}
                    </x-filament::button>
                @else
                    <p class="text-sm text-gray-500">{{ __('app.no_data') }}</p>
                @endif
            </div>

            {{-- ===== Progression ===== --}}
            <div class="rounded-2xl border border-gray-200 dark:border-white/10 p-5">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-lg font-semibold">📈 {{ __('app.progression') }}</h2>
                    <x-filament::button wire:click="requestProgression" :disabled="(bool) $pendingProgressionId" color="gray" icon="heroicon-o-arrow-trending-up">
                        Cere sugestii
                    </x-filament::button>
                </div>

                @if ($pendingProgressionId)
                    <p class="text-sm text-amber-600 dark:text-amber-400">{{ __('app.ai_thinking') }}</p>
                @elseif ($progression && $progression->response_text)
                    <div class="prose prose-sm dark:prose-invert max-w-none">
                        {!! Str::markdown($progression->response_text, ['html_input' => 'escape']) !!}
                    </div>
                @else
                    <p class="text-sm text-gray-500">{{ __('app.no_data') }}</p>
                @endif
            </div>
        </div>
    @endunless
</x-filament-panels::page>
