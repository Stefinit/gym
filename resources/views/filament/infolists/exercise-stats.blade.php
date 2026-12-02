@php
    $state = $getState() ?? [];
    $prs = $state['prs'] ?? collect();
    $history = $state['history'] ?? collect();
@endphp

<div class="space-y-6">
    <div>
        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">{{ __('app.latest_prs') }}</h4>
        @if ($prs->isEmpty())
            <p class="text-sm text-gray-400">{{ __('app.no_data') }}</p>
        @else
            <div class="flex flex-wrap gap-2">
                @foreach ($prs as $pr)
                    <span class="inline-flex items-center gap-1 rounded-lg bg-amber-500/10 px-3 py-1.5 text-sm font-medium text-amber-600 dark:text-amber-400">
                        <span class="opacity-70">{{ $pr->type->getLabel() }}:</span>
                        {{ rtrim(rtrim(number_format((float) $pr->value, 2), '0'), '.') }} {{ $pr->type->unit() }}
                        <span class="opacity-50 text-xs">({{ $pr->achieved_on?->format('d.m.Y') }})</span>
                    </span>
                @endforeach
            </div>
        @endif
    </div>

    <div>
        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">{{ __('app.previous') }} — ultimele 5 sesiuni</h4>
        @if ($history->isEmpty())
            <p class="text-sm text-gray-400">{{ __('app.no_data') }}</p>
        @else
            <div class="space-y-1.5">
                @foreach ($history as $session)
                    <div class="flex items-center justify-between rounded-lg bg-gray-50 dark:bg-white/5 px-3 py-2 text-sm">
                        <span class="font-medium">{{ $session['date']->format('d.m.Y') }}</span>
                        <span class="text-gray-600 dark:text-gray-300">
                            @foreach ($session['sets'] as $set)
                                <span class="mr-2">
                                    {{ $set->reps }}@if($set->weight_kg)×{{ rtrim(rtrim(number_format((float)$set->weight_kg,2),'0'),'.') }}kg @elseif($set->duration_seconds){{ $set->duration_seconds }}s @endif
                                </span>
                            @endforeach
                        </span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
