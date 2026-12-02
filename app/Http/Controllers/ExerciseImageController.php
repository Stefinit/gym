<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ExerciseImageController extends Controller
{
    /**
     * Serve an exercise's uploaded image. Behind auth so the images stay
     * private, and works regardless of web server (no reliance on the
     * public/storage symlink).
     */
    public function __invoke(Exercise $exercise): Response
    {
        abort_if(blank($exercise->image_path), 404);

        $disk = Storage::disk('public');

        abort_unless($disk->exists($exercise->image_path), 404);

        return response()->file($disk->path($exercise->image_path));
    }
}
