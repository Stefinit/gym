<?php

namespace Database\Seeders;

use App\Models\Exercise;
use Illuminate\Database\Seeder;

/**
 * Populates a single exercise with a realistic sample of the AI "which machine
 * + correct form" output (Romanian form cues + a labeled SVG diagram), so the
 * direction can be reviewed before wiring the live generation job.
 */
class ExerciseTechniqueSampleSeeder extends Seeder
{
    public function run(): void
    {
        $exercise = Exercise::where('name', 'Presă pentru picioare')->first();

        if (! $exercise) {
            $this->command?->warn('Exercițiul "Presă pentru picioare" nu a fost găsit.');

            return;
        }

        $exercise->update([
            'technique' => <<<'MD'
            **Aparat:** Presă pentru picioare (leg press) — sania pe șine la ~45°.

            **Execuție corectă:**
            1. **Spate și cap sprijinite** complet de pad, lombarul lipit de spătar — nu rotunji spatele.
            2. **Tălpi la lățimea umerilor**, pe mijlocul platformei; împinge prin **călcâie**.
            3. **Coboară controlat** (2 secunde) până genunchii ajung la ~90°, apoi împinge — **nu bloca complet genunchii** la capăt.

            **Greșeli frecvente:** ridicarea șoldurilor de pe scaun, genunchii care cad spre interior, sau coborârea prea adâncă (lombarul se desprinde de pad).

            **Respirație:** inspiră la coborâre, expiră la împingere.
            MD,
            'technique_svg' => $this->legPressSvg(),
            'technique_generated_at' => now(),
        ]);

        $this->command?->info('Tehnică adăugată pentru: '.$exercise->name);
    }

    private function legPressSvg(): string
    {
        return <<<'SVG'
        <svg viewBox="0 0 480 300" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Diagramă presă pentru picioare">
          <line x1="40" y1="272" x2="440" y2="272" stroke="currentColor" stroke-opacity="0.2" stroke-width="2"/>
          <line x1="78" y1="256" x2="360" y2="96" stroke="currentColor" stroke-opacity="0.28" stroke-width="7" stroke-linecap="round"/>
          <line x1="60" y1="246" x2="118" y2="182" stroke="currentColor" stroke-opacity="0.5" stroke-width="12" stroke-linecap="round"/>
          <line x1="92" y1="236" x2="142" y2="232" stroke="currentColor" stroke-opacity="0.5" stroke-width="12" stroke-linecap="round"/>
          <rect x="350" y="90" width="34" height="48" rx="4" fill="currentColor" fill-opacity="0.16" stroke="currentColor" stroke-opacity="0.35" stroke-width="2"/>
          <line x1="320" y1="126" x2="356" y2="150" stroke="currentColor" stroke-opacity="0.65" stroke-width="10" stroke-linecap="round"/>
          <g stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round">
            <line x1="126" y1="214" x2="150" y2="168"/>
            <line x1="126" y1="214" x2="214" y2="188"/>
            <line x1="214" y1="188" x2="300" y2="140"/>
          </g>
          <circle cx="156" cy="156" r="14" fill="currentColor" fill-opacity="0.12" stroke="currentColor" stroke-width="5"/>
          <g stroke="#f59e0b" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
            <line x1="244" y1="210" x2="300" y2="178"/>
            <polyline points="289,172 301,178 295,190"/>
            <polyline points="255,216 243,210 249,198"/>
          </g>
          <g font-family="ui-sans-serif, system-ui, sans-serif">
            <circle cx="86" cy="206" r="13" fill="#f59e0b"/>
            <text x="86" y="211" text-anchor="middle" font-size="15" font-weight="700" fill="#1f2937">1</text>
            <circle cx="326" cy="118" r="13" fill="#f59e0b"/>
            <text x="326" y="123" text-anchor="middle" font-size="15" font-weight="700" fill="#1f2937">2</text>
            <circle cx="214" cy="188" r="13" fill="#f59e0b"/>
            <text x="214" y="193" text-anchor="middle" font-size="15" font-weight="700" fill="#1f2937">3</text>
          </g>
        </svg>
        SVG;
    }
}
