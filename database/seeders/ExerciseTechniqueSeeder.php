<?php

namespace Database\Seeders;

use App\Models\Exercise;
use Illuminate\Database\Seeder;

/**
 * Fills every exercise with "which machine + correct form" guidance:
 * Romanian form cues (Markdown) + a schematic movement diagram (SVG).
 *
 * Diagrams are drawn from a small library of movement archetypes (seated
 * machine, cable, barbell, dumbbell, bodyweight, …) mapped per exercise, so
 * each exercise shows a fitting illustration. Content is authored here; the
 * live per-exercise AI generator (GymCoach) can later regenerate/refine it.
 */
class ExerciseTechniqueSeeder extends Seeder
{
    public function run(): void
    {
        $svg = $this->archetypes();
        $updated = 0;

        foreach ($this->data() as $name => [$arch, $aparat, $steps, $mistake]) {
            $exercise = Exercise::where('name', $name)->first();

            if (! $exercise) {
                continue;
            }

            $exercise->update([
                'technique' => $this->cues($aparat, $steps, $mistake),
                'technique_svg' => $svg[$arch] ?? null,
                'technique_generated_at' => now(),
            ]);

            $updated++;
        }

        $this->command?->info("Tehnică adăugată pentru {$updated} exerciții.");
    }

    private function cues(string $aparat, array $steps, string $mistake): string
    {
        $md = "**Aparat:** {$aparat}\n\n**Execuție corectă:**\n";

        foreach ($steps as $i => $step) {
            $md .= ($i + 1).". {$step}\n";
        }

        return $md."\n**Greșeală frecventă:** {$mistake}";
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: array<int, string>, 3: string}>
     */
    private function data(): array
    {
        return [
            // ---- Biceps ----
            'Flexii cu haltera' => ['barbell', 'Halteră dreaptă sau EZ, în picioare.', ['Coatele lipite de corp, nu le împinge în față.', 'Ridică bara prin contracția bicepsului, fără balans din spate.', 'Coboară complet și controlat (2s), întinzând brațele.'], 'folosirea elanului din șolduri pentru a arunca greutatea.'],
            'Flexii cu gantere' => ['dumbbell', 'Gantere, în picioare.', ['Palmele în sus, coatele fixe lângă corp.', 'Ridică fără a legăna trunchiul.', 'Strânge bicepsul sus, apoi coboară lent.'], 'rotirea umerilor în față în loc de flexia cotului.'],
            'Flexii ciocan' => ['dumbbell', 'Gantere, priză neutră (ca un ciocan).', ['Palmele față în față, coatele fixe.', 'Ridică fără rotația încheieturii.', 'Controlează coborârea complet.'], 'avântul din corp; lucrează și brahialul/antebrațul.'],
            'Flexii la scripete' => ['cable_low', 'Scripete jos cu mâner/bară.', ['Stai drept, coatele lângă corp.', 'Trage în sus prin biceps, tensiune constantă.', 'Revino controlat fără a lăsa umărul tras în față.'], 'pași în spate sau balans pentru a învinge greutatea.'],
            'Flexii concentrate' => ['dumbbell', 'Ganteră, șezând.', ['Sprijină cotul pe interiorul coapsei.', 'Ridică strict din biceps, fără a mișca brațul.', 'Strânge sus, coboară complet.'], 'desprinderea cotului de coapsă.'],

            // ---- Triceps ----
            'Extensii la scripete' => ['cable_high', 'Scripete sus cu bară/frânghie.', ['Coatele lipite de corp și fixe.', 'Împinge în jos până întinzi complet brațele.', 'Revino controlat la ~90°.'], 'deschiderea coatelor în lateral.'],
            'Împins îngust cu haltera' => ['bench', 'Bancă plată + halteră, priză îngustă.', ['Mâinile la lățimea umerilor, coatele aproape de corp.', 'Coboară bara la piept controlat.', 'Împinge concentrându-te pe triceps.'], 'priză prea îngustă care stresează încheieturile.'],
            'Extensii deasupra capului cu gantera' => ['dumbbell', 'Ganteră, deasupra capului.', ['Brațele pe lângă urechi, coatele sus și fixe.', 'Coboară gantera în spatele capului.', 'Întinde brațele fără a mișca coatele.'], 'evazarea coatelor în lateral.'],
            'Dips la paralele' => ['bar', 'Bare paralele (greutate corporală).', ['Corp ușor aplecat, coboară până coatele ajung la ~90°.', 'Împinge-te înapoi până întinzi brațele.', 'Ține umerii jos, nu ridicați spre urechi.'], 'coborârea prea adâncă, care stresează umărul.'],
            'Kickback cu gantera' => ['dumbbell', 'Ganteră, trunchi aplecat.', ['Braț lipit de corp, cotul sus și fix.', 'Întinde antebrațul în spate până brațul e drept.', 'Strânge tricepsul, revino controlat.'], 'legănarea brațului în loc de extensie din cot.'],

            // ---- Piept ----
            'Împins la piept cu haltera' => ['bench', 'Bancă plată + halteră.', ['Omoplații strânși, picioarele pe sol.', 'Coboară bara la mijlocul pieptului, coatele la ~45°.', 'Împinge până întinzi brațele.'], 'coate evazate la 90° sau desprinderea șezutului de pe bancă.'],
            'Împins înclinat cu gantere' => ['bench', 'Bancă înclinată 30–45° + gantere.', ['Gantere la nivelul pieptului sus.', 'Împinge în sus și ușor spre interior.', 'Coboară controlat până simți întinderea pieptului.'], 'unghi prea mare al băncii (devine exercițiu de umeri).'],
            'Fluturări cu gantere' => ['bench', 'Bancă plată + gantere.', ['Coatele ușor flexate și fixe pe tot parcursul.', 'Deschide brațele într-un arc larg până simți întinderea.', 'Adu ganterele deasupra prin contracția pieptului.'], 'îndoirea/împingerea coatelor (se transformă în împins).'],
            'Împins la piept la aparat' => ['machine', 'Aparat de împins orizontal.', ['Reglează scaunul: mânerele la nivelul pieptului.', 'Împinge înainte fără a bloca brusc coatele.', 'Revino controlat, menținând tensiunea.'], 'ridicarea umerilor spre urechi.'],
            'Flotări' => ['floor', 'Greutate corporală.', ['Corp drept ca o scândură, mâinile sub umeri.', 'Coboară pieptul aproape de sol, coatele la ~45°.', 'Împinge înapoi strângând abdomenul.'], 'lăsarea șoldurilor (spatele se curbează).'],

            // ---- Spate ----
            'Tracțiuni la helcometru' => ['cable_high', 'Helcometru (lat pulldown).', ['Priză puțin mai lată decât umerii.', 'Trage bara la partea de sus a pieptului, coatele în jos.', 'Revino controlat fără a lăsa umerii ridicați.'], 'trasul în spatele gâtului sau balansul trunchiului.'],
            'Ramat cu haltera' => ['barbell', 'Halteră, trunchi aplecat.', ['Șoldurile împinse în spate, spatele drept la ~45°.', 'Trage bara spre abdomen, coatele aproape de corp.', 'Strânge omoplații, coboară controlat.'], 'rotunjirea spatelui.'],
            'Ramat cu gantera' => ['dumbbell', 'Ganteră + bancă (un braț).', ['Un genunchi și o mână pe bancă, spatele drept.', 'Trage gantera spre șold, cotul lipit de corp.', 'Strânge omoplatul, coboară lent.'], 'rotirea trunchiului pentru a câștiga elan.'],
            'Tracțiuni la bară' => ['bar', 'Bară fixă (greutate corporală).', ['Priză puțin peste lățimea umerilor.', 'Trage-te până bărbia trece de bară, pieptul sus.', 'Coboară controlat, complet.'], 'balansul picioarelor sau amplitudinea parțială.'],
            'Ramat la aparat' => ['machine', 'Aparat de ramat (cu sprijin pe piept).', ['Pieptul sprijinit de pad, spatele drept.', 'Trage mânerele spre tine, strânge omoplații.', 'Revino controlat fără a rotunji spatele.'], 'trasul doar din brațe, fără omoplați.'],

            // ---- Umeri ----
            'Împins deasupra capului cu haltera' => ['barbell', 'Halteră, în picioare (OHP).', ['Bara la nivelul claviculei, core-ul strâns.', 'Împinge vertical, retrage ușor capul pentru a lăsa bara să treacă.', 'Bara deasupra capului, apoi coboară controlat.'], 'arcuirea exagerată a spatelui pentru a împinge.'],
            'Împins cu gantere' => ['dumbbell', 'Gantere, șezând sau în picioare.', ['Gantere la nivelul urechilor, coatele sub încheieturi.', 'Împinge în sus fără a bloca brusc.', 'Coboară controlat la nivelul urechilor.'], 'evazarea excesivă a coatelor.'],
            'Ridicări laterale' => ['dumbbell', 'Gantere, în picioare.', ['O ușoară flexie a coatelor, menținută fixă.', 'Ridică în lateral până la nivelul umerilor.', 'Coboară lent (2s).'], 'avântul sau ridicarea umerilor spre urechi.'],
            'Ridicări frontale' => ['dumbbell', 'Gantere sau disc, în picioare.', ['Ridică în față până la nivelul umerilor.', 'Fără balans din șolduri.', 'Coboară controlat.'], 'folosirea elanului din corp.'],
            'Face pull la scripete' => ['cable_high', 'Scripete sus + frânghie.', ['Trage frânghia spre frunte, coatele sus și larg.', 'Rotește extern umerii la finalul mișcării.', 'Revino controlat.'], 'greutate prea mare (se transformă în ramat).'],

            // ---- Picioare ----
            'Genuflexiuni' => ['squat', 'Halteră pe spate (squat).', ['Picioare la lățimea umerilor, vârfurile ușor în afară.', 'Coboară șoldurile sub paralel, genunchii pe direcția labelor.', 'Împinge prin călcâie, spatele neutru.'], 'genunchii care cad spre interior sau călcâiele care se ridică.'],
            'Presă pentru picioare' => ['leg_press', 'Presă pentru picioare (leg press) — sania pe șine la ~45°.', ['Spate și cap sprijinite complet de pad, lombarul lipit — nu rotunji spatele.', 'Tălpi la lățimea umerilor, pe mijlocul platformei; împinge prin călcâie.', 'Coboară controlat (2s) până genunchii ajung la ~90°, apoi împinge fără a-i bloca complet.'], 'ridicarea șoldurilor de pe scaun sau coborârea prea adâncă (lombarul se desprinde).'],
            'Fandări cu gantere' => ['squat', 'Gantere (fandări).', ['Pas înainte, coboară genunchiul din spate spre sol.', 'Genunchiul din față peste gleznă, nu peste vârf.', 'Împinge înapoi în poziția inițială.'], 'trunchi prea aplecat sau pas prea scurt.'],
            'Extensii pentru cvadriceps' => ['machine', 'Aparat de extensii (leg extension).', ['Spatele lipit, perna pe tibie deasupra gleznei.', 'Întinde genunchii controlat.', 'Coboară lent, fără a trânti greutatea.'], 'avântul sau blocarea bruscă a genunchilor.'],
            'Flexii pentru femural' => ['machine', 'Aparat de flexii (leg curl).', ['Perna pe călcâie, șoldurile fixe pe pad.', 'Flexează genunchii complet.', 'Revino controlat.'], 'ridicarea șoldurilor de pe pad.'],

            // ---- Fesieri ----
            'Hip thrust' => ['floor', 'Halteră + bancă (hip thrust).', ['Omoplații pe bancă, bara pe șolduri.', 'Împinge șoldurile sus până corpul e drept.', 'Strânge fesierii sus, coboară controlat.'], 'hiperextensia spatelui (arcuire din lombari în loc de fesieri).'],
            'Îndreptări românești' => ['barbell', 'Halteră (RDL).', ['Genunchii ușor flexați, împinge șoldurile în spate.', 'Coboară bara lipită de picioare până simți femuralul.', 'Revino prin împingerea șoldurilor înainte.'], 'rotunjirea spatelui sau îndoirea genunchilor ca la squat.'],
            'Fandări în mers' => ['squat', 'Gantere (fandări în mers).', ['Pași lungi alternativi, genunchiul din spate spre sol.', 'Trunchi vertical, core-ul strâns.', 'Împinge prin călcâiul din față.'], 'pași prea scurți sau dezechilibru.'],
            'Abducție la aparat' => ['machine', 'Aparat de abducție, șezând.', ['Spatele lipit, pernele pe exteriorul coapselor.', 'Depărtează genunchii controlat.', 'Revino lent, fără a trânti greutatea.'], 'aplecarea trunchiului pentru a câștiga elan.'],
            'Punte pentru fesieri' => ['floor', 'Greutate corporală sau disc.', ['Culcat pe spate, tălpile pe sol aproape de fese.', 'Împinge șoldurile sus și strânge fesierii.', 'Coboară controlat.'], 'împingerea din lombari în loc de fesieri.'],

            // ---- Gambe ----
            'Ridicări pe vârfuri în picioare' => ['calf', 'Pe o treaptă, în picioare.', ['Vârfurile pe margine, călcâiele libere.', 'Ridică-te cât mai sus pe vârfuri.', 'Coboară sub nivel pentru întindere completă.'], 'amplitudine scurtă sau folosirea arcului elastic.'],
            'Ridicări pe vârfuri șezând' => ['machine', 'Aparat de gambe, șezând.', ['Perna pe genunchi, vârfurile pe suport.', 'Ridică călcâiele cât mai sus.', 'Coboară lent, complet.'], 'mișcare rapidă fără amplitudine.'],
            'Ridicări pe vârfuri cu gantere' => ['calf', 'Gantere, pe o treaptă.', ['Ganterele pe lângă corp pentru echilibru.', 'Ridică-te pe vârfuri controlat.', 'Coboară sub nivel.'], 'dezechilibru sau viteză prea mare.'],
            'Ridicări pe vârfuri la presă' => ['leg_press', 'Presă pentru picioare (focus pe gambe).', ['Vârfurile pe marginea de jos a platformei, genunchii ușor flexați.', 'Împinge prin vârfuri extinzând gleznele.', 'Revino controlat la întindere.'], 'blocarea genunchilor sau amplitudine mică.'],
            'Sărituri pe cutie' => ['squat', 'Cutie pliometrică (box jump).', ['Șoldurile în spate, brațele în jos pentru avânt.', 'Sari explodând din șolduri, aterizează moale pe cutie.', 'Coboară cu grijă, pas cu pas (nu sări jos).'], 'cutie prea înaltă sau aterizare rigidă pe genunchi drepți.'],

            // ---- Antebrațe ----
            'Flexii de încheietură cu haltera' => ['wrist', 'Halteră, antebrațele sprijinite.', ['Palmele în sus, antebrațele pe coapse/bancă.', 'Ridică bara doar din încheieturi.', 'Coboară lent, complet.'], 'mișcarea din coate în loc de încheieturi.'],
            'Extensii de încheietură cu haltera' => ['wrist', 'Halteră, antebrațele sprijinite.', ['Palmele în jos, antebrațele sprijinite.', 'Ridică bara din încheieturi.', 'Coboară controlat.'], 'greutate prea mare sau mișcare din coate.'],
            'Flexii ciocan cu gantere' => ['dumbbell', 'Gantere, priză neutră.', ['Priză neutră, coatele fixe.', 'Ridică fără rotația încheieturii.', 'Coboară lent.'], 'balansul din corp.'],
            'Farmer’s walk' => ['dumbbell', 'Gantere/greutăți grele (transport).', ['Ridică greutățile cu pieptul sus, omoplații strânși.', 'Mergi cu pași controlați, core-ul strâns.', 'Menține postura dreaptă pe tot parcursul.'], 'umerii căzuți sau spatele curbat.'],
            'Rulare cu greutate (wrist roller)' => ['wrist', 'Rolă cu greutate (wrist roller).', ['Brațele întinse în față, la nivelul umerilor.', 'Rulează greutatea în sus doar din încheieturi.', 'Coboară controlat.'], 'coborârea brațelor pentru a te odihni.'],

            // ---- Abdomen (Presă) ----
            'Crunch-uri' => ['floor', 'Greutate corporală.', ['Culcat pe spate, genunchii flexați.', 'Ridică umerii din podea prin contracția abdomenului.', 'Coboară controlat.'], 'trasul de gât sau ridicarea completă a spatelui.'],
            'Plank' => ['floor', 'Greutate corporală (izometric).', ['Coatele sub umeri, corpul drept.', 'Strânge abdomenul și fesierii.', 'Menține poziția respirând normal.'], 'șolduri lăsate în jos sau prea ridicate.'],
            'Ridicări de picioare atârnat' => ['bar', 'Bară fixă (hanging leg raise).', ['Atârnat, cu umerii activi.', 'Ridică picioarele controlat (întinse sau îndoite).', 'Coboară lent, fără balans.'], 'folosirea elanului pentru a legăna picioarele.'],
            'Răsuciri rusești' => ['floor', 'Disc sau greutate (russian twist).', ['Șezând, trunchiul înclinat, picioarele ridicate.', 'Rotește greutatea dintr-o parte în alta.', 'Mișcarea vine din trunchi, controlată.'], 'mișcarea doar din brațe, fără rotația trunchiului.'],
            'Crunch la scripete' => ['cable_high', 'Scripete sus + frânghie (cable crunch).', ['Îngenuncheat, frânghia lângă cap.', 'Rulează coloana în jos prin contracția abdomenului.', 'Revino controlat.'], 'trasul din șolduri sau din brațe.'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function archetypes(): array
    {
        return [
            'leg_press' => $this->wrap(<<<'S'
            <line x1="78" y1="256" x2="360" y2="96" stroke="currentColor" stroke-opacity="0.28" stroke-width="7" stroke-linecap="round"/>
            <line x1="60" y1="246" x2="118" y2="182" stroke="currentColor" stroke-opacity="0.5" stroke-width="12" stroke-linecap="round"/>
            <line x1="92" y1="236" x2="142" y2="232" stroke="currentColor" stroke-opacity="0.5" stroke-width="12" stroke-linecap="round"/>
            <rect x="350" y="90" width="34" height="48" rx="4" fill="currentColor" fill-opacity="0.16" stroke="currentColor" stroke-opacity="0.35" stroke-width="2"/>
            <line x1="320" y1="126" x2="356" y2="150" stroke="currentColor" stroke-opacity="0.65" stroke-width="10" stroke-linecap="round"/>
            <g stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"><line x1="126" y1="214" x2="150" y2="168"/><line x1="126" y1="214" x2="214" y2="188"/><line x1="214" y1="188" x2="300" y2="140"/></g>
            <circle cx="156" cy="156" r="14" fill="currentColor" fill-opacity="0.12" stroke="currentColor" stroke-width="5"/>
            <g stroke="#f59e0b" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><line x1="244" y1="210" x2="300" y2="178"/><polyline points="289,172 301,178 295,190"/><polyline points="255,216 243,210 249,198"/></g>
            S),

            'machine' => $this->wrap(<<<'S'
            <line x1="150" y1="128" x2="150" y2="216" stroke="currentColor" stroke-opacity="0.45" stroke-width="12" stroke-linecap="round"/>
            <line x1="150" y1="216" x2="202" y2="216" stroke="currentColor" stroke-opacity="0.45" stroke-width="12" stroke-linecap="round"/>
            <line x1="250" y1="120" x2="250" y2="210" stroke="currentColor" stroke-opacity="0.4" stroke-width="8" stroke-linecap="round"/>
            <rect x="270" y="110" width="30" height="110" rx="4" fill="currentColor" fill-opacity="0.12" stroke="currentColor" stroke-opacity="0.3" stroke-width="2"/>
            <g stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"><line x1="167" y1="208" x2="167" y2="152"/><line x1="167" y1="208" x2="212" y2="236"/><line x1="212" y1="236" x2="212" y2="256"/><line x1="167" y1="162" x2="247" y2="166"/></g>
            <circle cx="169" cy="138" r="13" fill="currentColor" fill-opacity="0.12" stroke="currentColor" stroke-width="5"/>
            <g stroke="#f59e0b" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><line x1="214" y1="150" x2="258" y2="150"/><polyline points="248,142 259,150 248,158"/></g>
            S),

            'cable_high' => $this->wrap(<<<'S'
            <line x1="120" y1="46" x2="360" y2="46" stroke="currentColor" stroke-opacity="0.3" stroke-width="6" stroke-linecap="round"/>
            <circle cx="320" cy="57" r="9" fill="none" stroke="currentColor" stroke-opacity="0.5" stroke-width="3"/>
            <line x1="320" y1="66" x2="268" y2="150" stroke="currentColor" stroke-opacity="0.4" stroke-width="3"/>
            <g stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"><line x1="240" y1="126" x2="240" y2="206"/><line x1="240" y1="206" x2="218" y2="258"/><line x1="240" y1="206" x2="262" y2="258"/><line x1="240" y1="142" x2="268" y2="150"/></g>
            <circle cx="240" cy="112" r="13" fill="currentColor" fill-opacity="0.12" stroke="currentColor" stroke-width="5"/>
            <g stroke="#f59e0b" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><line x1="300" y1="96" x2="300" y2="166"/><polyline points="292,156 300,167 308,156"/></g>
            S),

            'cable_low' => $this->wrap(<<<'S'
            <line x1="40" y1="256" x2="360" y2="256" stroke="currentColor" stroke-opacity="0.12" stroke-width="2"/>
            <circle cx="330" cy="246" r="9" fill="none" stroke="currentColor" stroke-opacity="0.5" stroke-width="3"/>
            <line x1="330" y1="237" x2="262" y2="172" stroke="currentColor" stroke-opacity="0.4" stroke-width="3"/>
            <g stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"><line x1="230" y1="110" x2="230" y2="196"/><line x1="230" y1="196" x2="208" y2="256"/><line x1="230" y1="196" x2="252" y2="256"/><line x1="230" y1="150" x2="262" y2="172"/></g>
            <circle cx="230" cy="96" r="13" fill="currentColor" fill-opacity="0.12" stroke="currentColor" stroke-width="5"/>
            <g stroke="#f59e0b" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><line x1="295" y1="210" x2="295" y2="150"/><polyline points="287,160 295,149 303,160"/></g>
            S),

            'bench' => $this->wrap(<<<'S'
            <line x1="120" y1="206" x2="300" y2="206" stroke="currentColor" stroke-opacity="0.45" stroke-width="12" stroke-linecap="round"/>
            <line x1="140" y1="212" x2="140" y2="256" stroke="currentColor" stroke-opacity="0.35" stroke-width="5"/>
            <line x1="280" y1="212" x2="280" y2="256" stroke="currentColor" stroke-opacity="0.35" stroke-width="5"/>
            <g stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"><line x1="158" y1="198" x2="250" y2="198"/><line x1="250" y1="198" x2="300" y2="236"/><line x1="202" y1="198" x2="202" y2="146"/></g>
            <circle cx="148" cy="190" r="13" fill="currentColor" fill-opacity="0.12" stroke="currentColor" stroke-width="5"/>
            <line x1="167" y1="141" x2="237" y2="141" stroke="currentColor" stroke-opacity="0.6" stroke-width="5" stroke-linecap="round"/>
            <rect x="162" y="129" width="10" height="24" rx="2" fill="currentColor" fill-opacity="0.3"/>
            <rect x="232" y="129" width="10" height="24" rx="2" fill="currentColor" fill-opacity="0.3"/>
            <g stroke="#f59e0b" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><line x1="267" y1="192" x2="267" y2="150"/><polyline points="259,160 267,149 275,160"/></g>
            S),

            'barbell' => $this->wrap(<<<'S'
            <g stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"><line x1="200" y1="96" x2="200" y2="186"/><line x1="200" y1="186" x2="178" y2="256"/><line x1="200" y1="186" x2="222" y2="256"/><line x1="200" y1="116" x2="180" y2="166"/><line x1="180" y1="166" x2="225" y2="160"/></g>
            <circle cx="200" cy="80" r="14" fill="currentColor" fill-opacity="0.12" stroke="currentColor" stroke-width="5"/>
            <line x1="150" y1="160" x2="270" y2="160" stroke="currentColor" stroke-opacity="0.6" stroke-width="5" stroke-linecap="round"/>
            <rect x="145" y="148" width="10" height="24" rx="2" fill="currentColor" fill-opacity="0.3"/>
            <rect x="265" y="148" width="10" height="24" rx="2" fill="currentColor" fill-opacity="0.3"/>
            <g stroke="#f59e0b" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><line x1="300" y1="188" x2="300" y2="138"/><polyline points="292,148 300,137 308,148"/></g>
            S),

            'dumbbell' => $this->wrap(<<<'S'
            <g stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"><line x1="220" y1="90" x2="220" y2="186"/><line x1="220" y1="186" x2="198" y2="256"/><line x1="220" y1="186" x2="242" y2="256"/><line x1="220" y1="112" x2="182" y2="150"/><line x1="220" y1="112" x2="258" y2="150"/></g>
            <circle cx="220" cy="75" r="14" fill="currentColor" fill-opacity="0.12" stroke="currentColor" stroke-width="5"/>
            <rect x="168" y="143" width="22" height="12" rx="3" fill="currentColor" fill-opacity="0.35"/>
            <rect x="250" y="143" width="22" height="12" rx="3" fill="currentColor" fill-opacity="0.35"/>
            <g stroke="#f59e0b" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" fill="none"><path d="M300 188 A72 72 0 0 0 272 142"/><polyline points="280,150 271,140 283,137"/></g>
            S),

            'floor' => $this->wrap(<<<'S'
            <line x1="40" y1="258" x2="360" y2="258" stroke="currentColor" stroke-opacity="0.12" stroke-width="2"/>
            <g stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"><line x1="150" y1="212" x2="330" y2="242"/><line x1="150" y1="212" x2="166" y2="256"/><line x1="330" y1="242" x2="346" y2="256"/></g>
            <circle cx="140" cy="206" r="13" fill="currentColor" fill-opacity="0.12" stroke="currentColor" stroke-width="5"/>
            <g stroke="#f59e0b" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><line x1="250" y1="198" x2="250" y2="162"/><polyline points="242,172 250,161 258,172"/></g>
            S),

            'bar' => $this->wrap(<<<'S'
            <line x1="150" y1="50" x2="330" y2="50" stroke="currentColor" stroke-opacity="0.5" stroke-width="7" stroke-linecap="round"/>
            <g stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"><line x1="222" y1="58" x2="238" y2="115"/><line x1="258" y1="58" x2="242" y2="115"/><line x1="240" y1="115" x2="240" y2="196"/><line x1="240" y1="196" x2="222" y2="252"/><line x1="240" y1="196" x2="258" y2="252"/></g>
            <circle cx="240" cy="100" r="13" fill="currentColor" fill-opacity="0.12" stroke="currentColor" stroke-width="5"/>
            <g stroke="#f59e0b" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><line x1="300" y1="176" x2="300" y2="116"/><polyline points="292,126 300,115 308,126"/></g>
            S),

            'squat' => $this->wrap(<<<'S'
            <line x1="40" y1="258" x2="360" y2="258" stroke="currentColor" stroke-opacity="0.12" stroke-width="2"/>
            <g stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"><line x1="200" y1="112" x2="200" y2="168"/><line x1="200" y1="168" x2="174" y2="206"/><line x1="174" y1="206" x2="182" y2="256"/><line x1="200" y1="168" x2="226" y2="206"/><line x1="226" y1="206" x2="218" y2="256"/></g>
            <circle cx="200" cy="97" r="14" fill="currentColor" fill-opacity="0.12" stroke="currentColor" stroke-width="5"/>
            <line x1="155" y1="117" x2="245" y2="117" stroke="currentColor" stroke-opacity="0.55" stroke-width="5" stroke-linecap="round"/>
            <rect x="150" y="107" width="9" height="22" rx="2" fill="currentColor" fill-opacity="0.3"/>
            <rect x="241" y="107" width="9" height="22" rx="2" fill="currentColor" fill-opacity="0.3"/>
            <g stroke="#f59e0b" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><line x1="278" y1="150" x2="278" y2="210"/><polyline points="270,200 278,211 286,200"/></g>
            S),

            'calf' => $this->wrap(<<<'S'
            <rect x="160" y="236" width="150" height="22" rx="3" fill="currentColor" fill-opacity="0.16" stroke="currentColor" stroke-opacity="0.3" stroke-width="2"/>
            <g stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"><line x1="240" y1="102" x2="240" y2="200"/><line x1="240" y1="200" x2="224" y2="232"/><line x1="240" y1="200" x2="256" y2="232"/></g>
            <circle cx="240" cy="87" r="14" fill="currentColor" fill-opacity="0.12" stroke="currentColor" stroke-width="5"/>
            <g stroke="#f59e0b" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><line x1="300" y1="186" x2="300" y2="128"/><polyline points="292,138 300,127 308,138"/></g>
            S),

            'wrist' => $this->wrap(<<<'S'
            <line x1="140" y1="202" x2="250" y2="202" stroke="currentColor" stroke-opacity="0.4" stroke-width="12" stroke-linecap="round"/>
            <line x1="155" y1="190" x2="262" y2="190" stroke="currentColor" stroke-width="6" stroke-linecap="round"/>
            <line x1="270" y1="172" x2="270" y2="216" stroke="currentColor" stroke-opacity="0.6" stroke-width="5" stroke-linecap="round"/>
            <rect x="260" y="167" width="20" height="9" rx="2" fill="currentColor" fill-opacity="0.3"/>
            <rect x="260" y="212" width="20" height="9" rx="2" fill="currentColor" fill-opacity="0.3"/>
            <g stroke="#f59e0b" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" fill="none"><path d="M296 208 A22 22 0 0 0 296 172"/><polyline points="288,180 296,169 303,181"/></g>
            S),
        ];
    }

    private function wrap(string $body): string
    {
        return '<svg viewBox="0 0 480 300" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Diagramă tehnică">'
            .'<line x1="40" y1="272" x2="440" y2="272" stroke="currentColor" stroke-opacity="0.18" stroke-width="2"/>'
            .$body
            .'</svg>';
    }
}
