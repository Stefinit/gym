<?php

namespace App\Http\Controllers;

use App\Models\Workout;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkoutExportController extends Controller
{
    /**
     * Stream a CSV of every set the current user has logged.
     */
    public function __invoke(): StreamedResponse
    {
        $user = auth()->user();
        abort_unless($user, 403);

        $filename = 'sala-export-'.$user->name.'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($user) {
            $out = fopen('php://output', 'w');

            // UTF-8 BOM so Excel reads Romanian characters correctly.
            fprintf($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'data', 'stare', 'bloc', 'tip_bloc', 'exercitiu', 'grupa_musculara',
                'serie', 'repetari', 'greutate_kg', 'durata_sec', 'rpe', 'incalzire', 'finalizat',
            ]);

            Workout::query()
                ->where('user_id', $user->id)
                ->orderBy('date')
                ->with('blocks.exercises.exercise.muscleGroup', 'blocks.exercises.sets')
                ->chunk(50, function ($workouts) use ($out) {
                    foreach ($workouts as $workout) {
                        foreach ($workout->blocks as $block) {
                            foreach ($block->exercises as $we) {
                                foreach ($we->sets as $set) {
                                    fputcsv($out, [
                                        $workout->date->format('Y-m-d'),
                                        $workout->status->value,
                                        $block->label,
                                        $block->type->value,
                                        $we->exercise?->name,
                                        $we->exercise?->muscleGroup?->name,
                                        $set->set_number,
                                        $set->reps,
                                        $set->weight_kg,
                                        $set->duration_seconds,
                                        $set->rpe,
                                        $set->is_warmup ? '1' : '0',
                                        $set->completed ? '1' : '0',
                                    ]);
                                }
                            }
                        }
                    }
                });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
