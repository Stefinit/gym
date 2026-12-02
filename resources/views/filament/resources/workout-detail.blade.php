@php
    use Illuminate\Support\Str;
    $workout = ($getState() ?? [])['workout'] ?? null;
    $trim = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
@endphp

@if ($workout)
    <div class="space-y-5">
        @foreach ($workout->blocks as $block)
            <div class="rounded-xl border border-gray-200 dark:border-white/10 overflow-hidden">
                <div class="flex items-center justify-between px-4 py-2 bg-gray-50 dark:bg-white/5">
                    <span class="font-semibold">{{ $block->label }}</span>
                    <span class="text-xs text-gray-500">{{ $block->planned_rounds }} {{ __('app.rounds') }}</span>
                </div>
                <div class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($block->exercises as $we)
                        <div class="px-4 py-3">
                            <div class="flex items-center justify-between">
                                <span class="font-medium">{{ $we->exercise?->name ?? '—' }}</span>
                                @if ($we->exercise?->muscleGroup)
                                    <span class="text-xs rounded px-2 py-0.5"
                                          style="background: {{ $we->exercise->muscleGroup->color }}22; color: {{ $we->exercise->muscleGroup->color }}">
                                        {{ $we->exercise->muscleGroup->name }}
                                    </span>
                                @endif
                            </div>
                            <div class="mt-1.5 flex flex-wrap gap-1.5">
                                @forelse ($we->sets->where('completed', true) as $set)
                                    <span class="text-sm rounded-md bg-gray-100 dark:bg-white/10 px-2 py-1 {{ $set->is_warmup ? 'opacity-60' : '' }}">
                                        {{ $set->reps }}@if($set->weight_kg)×{{ $trim($set->weight_kg) }}kg @elseif($set->duration_seconds){{ $set->duration_seconds }}s @endif
                                        @if($set->rpe)<span class="opacity-50">· RPE {{ $set->rpe }}</span>@endif
                                    </span>
                                @empty
                                    <span class="text-sm text-gray-400">{{ __('app.no_data') }}</span>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        @if ($workout->aiRecommendation && $workout->aiRecommendation->isDone() && $workout->aiRecommendation->response_text)
            <div class="rounded-xl border border-amber-300/40 bg-amber-50 dark:bg-amber-500/10 p-4">
                <div class="flex items-center gap-2 mb-2 font-semibold text-amber-700 dark:text-amber-400">
                    ✨ {{ __('nav.antrenor_ai') }}
                </div>
                <div class="prose prose-sm dark:prose-invert max-w-none">
                    {!! Str::markdown($workout->aiRecommendation->response_text, ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}
                </div>
            </div>
        @endif
    </div>
@endif
