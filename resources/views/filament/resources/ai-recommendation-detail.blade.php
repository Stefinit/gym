@php
    use Illuminate\Support\Str;
    $rec = ($getState() ?? [])['rec'] ?? null;
@endphp

@if ($rec)
    @if ($rec->status->value === 'pending')
        <p class="text-sm text-amber-600 dark:text-amber-400">{{ __('app.ai_thinking') }}</p>
    @elseif ($rec->status->value === 'failed')
        <p class="text-sm text-red-500">{{ $rec->error }}</p>
    @else
        <div class="prose prose-sm dark:prose-invert max-w-none">
            {!! Str::markdown($rec->response_text ?? '', ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}
        </div>
    @endif
@endif
