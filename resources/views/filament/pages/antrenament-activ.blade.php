@php($trim = fn ($v) => $v === null ? '' : rtrim(rtrim(number_format((float) $v, 2), '0'), '.'))

<x-filament-panels::page>
    @if (! $this->workout)
        {{-- ---------- Start screen ---------- --}}
        <div class="mx-auto w-full max-w-md space-y-3">
            <p class="text-center text-sm text-gray-500 dark:text-gray-400">
                {{ __('app.start_workout') }}
            </p>

            <button wire:click="startEmpty"
                    class="flex w-full items-center gap-3 rounded-xl bg-amber-500 px-5 py-4 text-left text-white shadow-sm active:scale-[.99] transition">
                <span class="text-2xl">🏋️</span>
                <span class="font-semibold">{{ __('app.empty_structure') }}</span>
            </button>

            @if ($this->hasAiPlan())
                <button wire:click="startFromAi"
                        class="flex w-full items-center gap-3 rounded-xl border border-amber-400/50 bg-amber-50 dark:bg-amber-500/10 px-5 py-4 text-left active:scale-[.99] transition">
                    <span class="text-2xl">✨</span>
                    <span class="font-semibold">{{ __('app.from_ai') }}</span>
                </button>
            @endif

            <button wire:click="repeatLast"
                    class="flex w-full items-center gap-3 rounded-xl border border-gray-200 dark:border-white/10 px-5 py-4 text-left active:scale-[.99] transition">
                <span class="text-2xl">🔁</span>
                <span class="font-semibold">{{ __('app.repeat_last') }}</span>
            </button>

            @if ($this->templates()->isNotEmpty())
                <div class="rounded-xl border border-gray-200 dark:border-white/10 px-5 py-4">
                    <div class="mb-2 flex items-center gap-2 font-semibold"><span class="text-2xl">📋</span>{{ __('app.from_template') }}</div>
                    <div class="space-y-1.5">
                        @foreach ($this->templates() as $template)
                            <button wire:click="startFromTemplate({{ $template->id }})"
                                    class="block w-full rounded-lg bg-gray-50 dark:bg-white/5 px-3 py-2 text-left text-sm active:scale-[.99]">
                                {{ $template->name }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @else
        {{-- ---------- Active workout ---------- --}}
        <div class="mx-auto w-full max-w-md space-y-4"
             x-data="restTimer()"
             x-on:rest-start.window="start($event.detail.seconds)"
             x-on:pr-celebration.window="celebrate()">

            {{-- Rest timer banner --}}
            <div x-show="running" x-cloak
                 class="sticky top-2 z-10 flex items-center justify-between rounded-xl bg-amber-500 px-4 py-3 text-white shadow-lg">
                <span class="font-semibold">{{ __('app.rest_timer') }}</span>
                <span class="text-2xl font-bold tabular-nums" x-text="display"></span>
                <button x-on:click="stop()" class="rounded-lg bg-white/20 px-3 py-1 text-sm">✕</button>
            </div>

            @foreach ($this->workout->blocks as $block)
                <div class="rounded-2xl border border-gray-200 dark:border-white/10 overflow-hidden">
                    <div class="flex items-center justify-between bg-gray-50 dark:bg-white/5 px-4 py-2.5">
                        <span class="font-bold">{{ $block->label }}</span>
                        <span class="text-xs text-gray-500">{{ $block->planned_rounds }} {{ __('app.rounds') }} · {{ $block->rest_seconds }}s</span>
                    </div>

                    <div class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($block->exercises as $we)
                            @php($ex = $we->exercise)
                            <div class="p-4 space-y-2">
                                <div class="flex items-start gap-2">
                                    <div class="relative flex-1" x-data="exercisePicker({{ $we->id }}, @js($ex?->name))">
                                        <button type="button" @click="toggle()"
                                                class="flex w-full items-center justify-between gap-2 rounded-lg border border-gray-300 dark:border-white/10 bg-white text-gray-900 dark:bg-gray-800 dark:text-white px-3 py-2 text-left text-sm">
                                            <span x-text="label || '— alege exercițiu —'" :class="label ? '' : 'text-gray-400'"></span>
                                            <span class="shrink-0 opacity-50" x-text="open ? '▲' : '▼'"></span>
                                        </button>
                                        <div x-show="open" x-cloak x-transition.opacity
                                             class="fixed inset-0 z-50 overflow-y-auto overscroll-contain bg-black/50 sm:flex sm:items-center sm:justify-center sm:p-4"
                                             @click.self="open = false" @keydown.escape.window="open = false">
                                            <div class="min-h-full w-full bg-white shadow-xl dark:bg-gray-800 sm:min-h-0 sm:max-h-[80vh] sm:max-w-md sm:overflow-hidden sm:rounded-2xl"
                                                 @click.stop>
                                                <div class="sticky top-0 z-10 flex items-center gap-2 border-b border-gray-200 bg-white p-3 dark:border-white/10 dark:bg-gray-800">
                                                    <input x-model="search" x-ref="search" type="text" placeholder="Caută exercițiu…"
                                                           class="flex-1 rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-base text-gray-900 focus:ring-0 dark:border-white/10 dark:bg-gray-900 dark:text-white">
                                                    <button type="button" @click="open = false"
                                                            class="shrink-0 rounded-lg px-3 py-2 text-sm font-medium text-gray-500 dark:text-gray-300">Închide</button>
                                                </div>
                                                <div class="p-1 sm:max-h-[calc(80vh-69px)] sm:overflow-y-auto sm:overscroll-contain">
                                                    <template x-for="group in groups()" :key="group.name">
                                                        <div>
                                                            <div class="px-3 pt-3 pb-1 text-xs font-semibold uppercase tracking-wide text-gray-400" x-text="group.name"></div>
                                                            <template x-for="opt in group.items" :key="opt.id">
                                                                <button type="button" @click="pick(opt)"
                                                                        class="block w-full rounded-lg px-3 py-3 text-left text-sm text-gray-900 hover:bg-gray-100 dark:text-white dark:hover:bg-white/10"
                                                                        x-text="opt.name"></button>
                                                            </template>
                                                        </div>
                                                    </template>
                                                    <div x-show="!groups().length" class="px-3 py-6 text-center text-sm text-gray-400">Niciun rezultat</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <button wire:click="removeSlot({{ $we->id }})"
                                            class="rounded-lg px-2 py-2 text-gray-400 hover:text-red-500" title="Șterge">✕</button>
                                </div>

                                @if ($last = $this->lastPerformance($we->exercise_id))
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        <span class="font-medium">{{ __('app.previous') }}:</span> {{ $last }}
                                    </p>
                                @endif
                                @if ($hint = $this->progressionHint($we->exercise_id))
                                    <p class="text-xs font-medium text-amber-600 dark:text-amber-400">💡 {{ $hint }}</p>
                                @endif

                                {{-- Rounds --}}
                                <div class="space-y-1.5">
                                    @foreach ($we->sets as $set)
                                        <div class="flex items-center gap-2">
                                            <span class="w-5 text-center text-xs text-gray-400">{{ $set->set_number }}</span>

                                            @if (! $ex || $ex->measurement->value !== 'time')
                                                <input type="number" inputmode="numeric" min="0" max="200"
                                                       wire:model.blur="sets.{{ $set->id }}.reps"
                                                       placeholder="rep"
                                                       class="w-16 rounded-lg border border-gray-300 dark:border-white/10 bg-white text-gray-900 dark:bg-gray-800 dark:text-white text-center py-2">
                                            @endif

                                            @if ($ex && $ex->measurement->value === 'weight_reps')
                                                <span class="text-gray-400">×</span>
                                                <input type="number" inputmode="decimal" step="0.25" min="0" max="500"
                                                       wire:model.blur="sets.{{ $set->id }}.weight"
                                                       placeholder="kg"
                                                       class="w-20 rounded-lg border border-gray-300 dark:border-white/10 bg-white text-gray-900 dark:bg-gray-800 dark:text-white text-center py-2">
                                                <span class="text-xs text-gray-400">kg</span>
                                            @elseif ($ex && $ex->measurement->value === 'time')
                                                <input type="number" inputmode="numeric" min="0"
                                                       wire:model.blur="sets.{{ $set->id }}.duration"
                                                       placeholder="sec"
                                                       class="w-20 rounded-lg border border-gray-300 dark:border-white/10 bg-white text-gray-900 dark:bg-gray-800 dark:text-white text-center py-2">
                                                <span class="text-xs text-gray-400">s</span>
                                            @endif

                                            <input type="number" inputmode="numeric" min="1" max="10"
                                                   wire:model.blur="sets.{{ $set->id }}.rpe"
                                                   placeholder="RPE"
                                                   class="w-16 rounded-lg border border-gray-300 dark:border-white/10 bg-white text-gray-900 dark:bg-gray-800 dark:text-white text-center py-2 text-xs">

                                            <button wire:click="completeSet({{ $set->id }})"
                                                    class="ml-auto flex h-10 w-10 items-center justify-center rounded-full text-lg transition
                                                           {{ $set->completed ? 'bg-green-500 text-white' : 'bg-gray-100 dark:bg-white/10 text-gray-400' }}">
                                                ✓
                                            </button>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="flex gap-2 pt-1">
                                    <button wire:click="addRound({{ $we->id }})"
                                            class="rounded-lg bg-gray-100 dark:bg-white/10 px-3 py-1.5 text-xs font-medium">
                                        {{ __('app.add_round') }}
                                    </button>
                                    <button wire:click="copyPreviousRound({{ $we->id }})"
                                            class="rounded-lg bg-gray-100 dark:bg-white/10 px-3 py-1.5 text-xs font-medium">
                                        {{ __('app.copy_previous_round') }}
                                    </button>
                                </div>
                            </div>
                        @endforeach

                        <div class="p-3">
                            <button wire:click="addExerciseSlot({{ $block->id }})"
                                    class="w-full rounded-lg border border-dashed border-gray-300 dark:border-white/15 py-2 text-xs text-gray-500">
                                + exercițiu
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach

            <button wire:click="addBlock"
                    class="w-full rounded-xl border border-dashed border-gray-300 dark:border-white/15 py-3 text-sm text-gray-500">
                + bloc
            </button>

            {{-- Confetti layer --}}
            <div x-ref="confetti" class="pointer-events-none fixed inset-0 z-50 overflow-hidden" x-cloak></div>
        </div>
    @endif

    @push('scripts')
        <script>
            window.__exercises = @json($this->exercisePickerOptions());

            function exercisePicker(workoutExerciseId, currentLabel) {
                return {
                    open: false,
                    search: '',
                    label: currentLabel || '',
                    toggle() {
                        this.open = !this.open;
                        if (this.open) {
                            this.search = '';
                            this.$nextTick(() => this.$refs.search && this.$refs.search.focus());
                        }
                    },
                    filtered() {
                        const q = this.search.trim().toLowerCase();
                        const all = window.__exercises || [];
                        if (!q) return all;
                        return all.filter((o) =>
                            o.name.toLowerCase().includes(q) || o.group.toLowerCase().includes(q)
                        );
                    },
                    groups() {
                        const map = {};
                        for (const o of this.filtered()) {
                            (map[o.group] = map[o.group] || []).push(o);
                        }
                        return Object.keys(map).map((name) => ({ name, items: map[name] }));
                    },
                    pick(opt) {
                        this.label = opt.name;
                        this.open = false;
                        this.search = '';
                        this.$wire.selectExercise(workoutExerciseId, opt.id);
                    },
                };
            }

            function restTimer() {
                return {
                    running: false,
                    remaining: 0,
                    display: '0:00',
                    _interval: null,
                    start(seconds) {
                        this.stop();
                        this.remaining = parseInt(seconds) || 90;
                        this.running = true;
                        this.tick();
                        if (navigator.vibrate) navigator.vibrate(60);
                        this._interval = setInterval(() => {
                            this.remaining--;
                            this.tick();
                            if (this.remaining <= 0) this.done();
                        }, 1000);
                    },
                    tick() {
                        const m = Math.floor(Math.max(this.remaining, 0) / 60);
                        const s = Math.max(this.remaining, 0) % 60;
                        this.display = m + ':' + String(s).padStart(2, '0');
                    },
                    done() {
                        this.stop();
                        if (navigator.vibrate) navigator.vibrate([200, 100, 200]);
                        this.beep();
                    },
                    stop() {
                        this.running = false;
                        if (this._interval) clearInterval(this._interval);
                        this._interval = null;
                    },
                    beep() {
                        try {
                            const ctx = new (window.AudioContext || window.webkitAudioContext)();
                            const o = ctx.createOscillator();
                            const g = ctx.createGain();
                            o.connect(g); g.connect(ctx.destination);
                            o.frequency.value = 880; o.type = 'sine';
                            o.start(); g.gain.setValueAtTime(0.2, ctx.currentTime);
                            g.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 0.5);
                            o.stop(ctx.currentTime + 0.5);
                        } catch (e) {}
                    },
                    celebrate() {
                        if (navigator.vibrate) navigator.vibrate([100, 50, 100, 50, 200]);
                        const layer = this.$refs.confetti;
                        if (!layer) return;
                        const emojis = ['🎉', '💪', '🔥', '⭐', '🏆'];
                        for (let i = 0; i < 40; i++) {
                            const el = document.createElement('div');
                            el.textContent = emojis[i % emojis.length];
                            el.style.position = 'absolute';
                            el.style.left = Math.random() * 100 + '%';
                            el.style.top = '-40px';
                            el.style.fontSize = (16 + Math.random() * 20) + 'px';
                            el.style.transition = 'transform 1.8s ease-in, opacity 1.8s';
                            layer.appendChild(el);
                            requestAnimationFrame(() => {
                                el.style.transform = `translateY(${window.innerHeight + 80}px) rotate(${Math.random() * 720}deg)`;
                                el.style.opacity = '0';
                            });
                            setTimeout(() => el.remove(), 2000);
                        }
                    },
                };
            }
        </script>
    @endpush
</x-filament-panels::page>
