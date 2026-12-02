@php
    $state = $getState() ?? [];
    $image = $state['image'] ?? null;
    $svg = $state['svg'] ?? null;
    $cues = $state['cues'] ?? null;
    $generatedAt = $state['generated_at'] ?? null;
@endphp

<div class="space-y-4">
    @if ($image)
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-white/10 dark:bg-white/5">
            <img src="{{ $image }}" alt="Imagine exercițiu" class="mx-auto block max-h-96 w-full object-contain">
        </div>
    @elseif ($svg)
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white p-4 text-gray-800 dark:border-white/10 dark:bg-white/5 dark:text-gray-100">
            <div class="mx-auto max-w-md [&_svg]:h-auto [&_svg]:w-full">
                {!! $svg !!}
            </div>
        </div>
    @endif

    @if ($cues)
        <div class="prose prose-sm max-w-none dark:prose-invert">
            {!! \Illuminate\Support\Str::markdown($cues, ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}
        </div>
    @endif

    @if ($generatedAt && ! $image)
        <p class="flex items-center gap-1 text-xs text-gray-400">
            <span>✨</span> Generat de AI · {{ $generatedAt->format('d.m.Y') }}
        </p>
    @endif
</div>
