<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            // AI-generated "how to use the machine / correct form" guidance.
            $table->text('technique')->nullable()->after('notes');        // Markdown form cues (Romanian).
            $table->longText('technique_svg')->nullable()->after('technique'); // Simple labeled diagram (SVG markup).
            $table->timestamp('technique_generated_at')->nullable()->after('technique_svg');
        });
    }

    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->dropColumn(['technique', 'technique_svg', 'technique_generated_at']);
        });
    }
};
