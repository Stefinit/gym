<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('exercise_sets', 'rpe')) {
            Schema::table('exercise_sets', function (Blueprint $table) {
                $table->dropColumn('rpe');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('exercise_sets', 'rpe')) {
            Schema::table('exercise_sets', function (Blueprint $table) {
                $table->unsignedTinyInteger('rpe')->nullable()->after('duration_seconds');
            });
        }
    }
};
