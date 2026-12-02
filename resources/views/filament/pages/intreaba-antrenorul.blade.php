<x-filament-panels::page>
    @unless ($this->enabled())
        <div class="rounded-xl border border-amber-300/40 bg-amber-50 dark:bg-amber-500/10 p-4 text-sm">
            {{ __('app.ai_disabled') }}
        </div>
    @else
        <div class="mx-auto flex h-[70vh] w-full max-w-2xl flex-col">
            <div class="flex-1 space-y-3 overflow-y-auto pb-4" @if ($pendingId) wire:poll.2s="checkPending" @endif>
                @forelse ($messages as $msg)
                    <div class="flex {{ $msg['role'] === 'user' ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[85%] rounded-2xl px-4 py-2.5 text-sm
                            {{ $msg['role'] === 'user'
                                ? 'bg-amber-500 text-white'
                                : 'bg-gray-100 dark:bg-white/10' }}">
                            @if ($msg['role'] === 'assistant')
                                <div class="prose prose-sm dark:prose-invert max-w-none">
                                    {!! \Illuminate\Support\Str::markdown($msg['content'], ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}
                                </div>
                            @else
                                {{ $msg['content'] }}
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-gray-400">
                        Întreabă-mă orice despre antrenamentele tale 💬
                    </p>
                @endforelse

                @if ($pendingId)
                    <div class="flex justify-start">
                        <div class="rounded-2xl bg-gray-100 dark:bg-white/10 px-4 py-2.5 text-sm text-gray-500">
                            {{ __('app.ai_thinking') }}
                        </div>
                    </div>
                @endif
            </div>

            <form wire:submit="send" class="flex items-center gap-2 border-t border-gray-100 dark:border-white/10 pt-3">
                <input type="text" wire:model="question"
                       placeholder="De ce nu progresez la împins?"
                       @disabled($pendingId)
                       class="flex-1 rounded-xl border-gray-300 dark:border-white/10 dark:bg-white/5 px-4 py-2.5">
                <x-filament::button type="submit" :disabled="(bool) $pendingId" icon="heroicon-o-paper-airplane">
                    Trimite
                </x-filament::button>
                @if (count($messages))
                    <x-filament::button type="button" color="gray" wire:click="clearThread">✕</x-filament::button>
                @endif
            </form>
        </div>
    @endunless
</x-filament-panels::page>
