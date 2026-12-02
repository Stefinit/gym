@php
    use Illuminate\Support\Carbon;
    $neglected = $this->neglectedGroups();
    $prs = $this->latestPrs();
    $ai = $this->latestAi();
    $comparison = $this->comparison();
    $heat = $this->heatmap();
@endphp

<x-filament-widgets::widget>
    <div class="grid gap-4 md:grid-cols-2">

        {{-- Latest AI plan --}}
        <div class="rounded-xl border border-amber-300/40 bg-amber-50 dark:bg-amber-500/10 p-4">
            <h3 class="mb-2 flex items-center gap-2 font-semibold">✨ {{ __('app.latest_ai') }}</h3>
            @if ($ai)
                <div class="prose prose-sm dark:prose-invert max-w-none line-clamp-4">
                    {!! \Illuminate\Support\Str::markdown($ai->response_text ?? '', ['html_input' => 'escape']) !!}
                </div>
                <button wire:click="startFromAi"
                        class="mt-3 rounded-lg bg-amber-500 px-4 py-2 text-sm font-medium text-white active:scale-95">
                    {{ __('app.ai_start_this') }}
                </button>
            @else
                <p class="text-sm text-gray-500">{{ __('app.no_data') }}</p>
            @endif
        </div>

        {{-- Comparison --}}
        <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4">
            <h3 class="mb-2 font-semibold">🏆 {{ __('app.comparison') }}</h3>
            <div class="space-y-2">
                @foreach ($comparison as $name => $stats)
                    <div class="flex items-center justify-between text-sm">
                        <span class="font-medium">{{ $name }}</span>
                        <span class="text-gray-500">{{ $stats['workouts'] }} antren. · {{ number_format($stats['volume'], 0, '.', ' ') }} kg</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Neglected groups --}}
        <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4">
            <h3 class="mb-2 font-semibold">⏳ {{ __('app.neglected_groups') }}</h3>
            @if ($neglected->isEmpty())
                <p class="text-sm text-gray-500">Toate grupele au fost antrenate recent 👍</p>
            @else
                <div class="flex flex-wrap gap-2">
                    @foreach ($neglected as $row)
                        <span class="rounded-lg px-2.5 py-1 text-sm"
                              style="background: {{ $row['group']->color }}22; color: {{ $row['group']->color }}">
                            {{ $row['group']->name }}
                            <span class="opacity-60">· {{ $row['days_since'] === null ? 'niciodată' : $row['days_since'].'z' }}</span>
                        </span>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Latest PRs --}}
        <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4">
            <h3 class="mb-2 font-semibold">🥇 {{ __('app.latest_prs') }}</h3>
            @if ($prs->isEmpty())
                <p class="text-sm text-gray-500">{{ __('app.no_data') }}</p>
            @else
                <div class="space-y-1.5">
                    @foreach ($prs as $pr)
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-medium">{{ $pr->exercise?->name }}</span>
                            <span class="text-gray-500">
                                {{ rtrim(rtrim(number_format((float) $pr->value, 2), '0'), '.') }} {{ $pr->type->unit() }}
                                · {{ $pr->type->getLabel() }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Calendar heatmap --}}
        <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4 md:col-span-2">
            <h3 class="mb-3 font-semibold">📅 {{ __('app.training_calendar') }}</h3>
            <div class="flex flex-wrap gap-1">
                @for ($i = 89; $i >= 0; $i--)
                    @php($day = Carbon::today()->subDays($i)->format('Y-m-d'))
                    @php($count = $heat[$day] ?? 0)
                    <div title="{{ $day }}"
                         class="h-3.5 w-3.5 rounded-sm {{ $count > 0 ? 'bg-amber-500' : 'bg-gray-200 dark:bg-white/10' }}"
                         style="{{ $count > 1 ? 'background:#b45309' : '' }}"></div>
                @endfor
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
