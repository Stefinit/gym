<x-filament-panels::page>
    <div class="space-y-6">
        <div class="max-w-md">
            <label class="mb-1 block text-sm font-medium">{{ __('app.exercise') }}</label>
            <select wire:model.live="exerciseId"
                    class="w-full rounded-lg border border-gray-300 dark:border-white/10 bg-white text-gray-900 dark:bg-gray-800 dark:text-white dark:[color-scheme:dark] px-3 py-2">
                @foreach ($this->exerciseOptions() as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>

        @if ($this->selectedExercise())
            <div wire:key="chart-{{ $exerciseId }}">
                @livewire(\App\Filament\Widgets\ExerciseProgressChart::class, ['record' => $this->selectedExercise()], key('exprog-'.$exerciseId))
            </div>
        @endif

        <div wire:key="bw-chart">
            @livewire(\App\Filament\Widgets\BodyWeightChart::class)
        </div>

        <div class="rounded-xl border border-gray-200 dark:border-white/10 p-4">
            <h3 class="mb-3 font-semibold">{{ __('app.latest_prs') }}</h3>
            @php($prs = $this->personalRecords())
            @if ($prs->isEmpty())
                <p class="text-sm text-gray-400">{{ __('app.no_data') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="text-left text-gray-500">
                            <tr>
                                <th class="py-1.5 pr-4">{{ __('app.exercise') }}</th>
                                <th class="py-1.5 pr-4">Tip</th>
                                <th class="py-1.5 pr-4">Valoare</th>
                                <th class="py-1.5">Data</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                            @foreach ($prs as $pr)
                                <tr>
                                    <td class="py-1.5 pr-4 font-medium">{{ $pr->exercise?->name }}</td>
                                    <td class="py-1.5 pr-4">{{ $pr->type->getLabel() }}</td>
                                    <td class="py-1.5 pr-4">{{ rtrim(rtrim(number_format((float) $pr->value, 2), '0'), '.') }} {{ $pr->type->unit() }}</td>
                                    <td class="py-1.5 text-gray-500">{{ $pr->achieved_on?->format('d.m.Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
