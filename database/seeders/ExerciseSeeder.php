<?php

namespace Database\Seeders;

use App\Enums\Equipment;
use App\Enums\Measurement;
use App\Models\Exercise;
use App\Models\MuscleGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ExerciseSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'Biceps' => [
                ['Flexii cu haltera', Equipment::Barbell],
                ['Flexii cu gantere', Equipment::Dumbbell],
                ['Flexii ciocan', Equipment::Dumbbell, true],
                ['Flexii la scripete', Equipment::Cable],
                ['Flexii concentrate', Equipment::Dumbbell, true],
            ],
            'Triceps' => [
                ['Extensii la scripete', Equipment::Cable],
                ['Împins îngust cu haltera', Equipment::Barbell],
                ['Extensii deasupra capului cu gantera', Equipment::Dumbbell],
                ['Dips la paralele', Equipment::Bodyweight],
                ['Kickback cu gantera', Equipment::Dumbbell, true],
            ],
            'Piept' => [
                ['Împins la piept cu haltera', Equipment::Barbell],
                ['Împins înclinat cu gantere', Equipment::Dumbbell],
                ['Fluturări cu gantere', Equipment::Dumbbell],
                ['Împins la piept la aparat', Equipment::Machine],
                ['Flotări', Equipment::Bodyweight],
            ],
            'Spate' => [
                ['Tracțiuni la helcometru', Equipment::Cable],
                ['Ramat cu haltera', Equipment::Barbell],
                ['Ramat cu gantera', Equipment::Dumbbell, true],
                ['Tracțiuni la bară', Equipment::Bodyweight],
                ['Ramat la aparat', Equipment::Machine],
            ],
            'Umeri' => [
                ['Împins deasupra capului cu haltera', Equipment::Barbell],
                ['Împins cu gantere', Equipment::Dumbbell],
                ['Ridicări laterale', Equipment::Dumbbell],
                ['Ridicări frontale', Equipment::Dumbbell],
                ['Face pull la scripete', Equipment::Cable],
            ],
            'Picioare' => [
                ['Genuflexiuni', Equipment::Barbell],
                ['Presă pentru picioare', Equipment::Machine],
                ['Fandări cu gantere', Equipment::Dumbbell, true],
                ['Extensii pentru cvadriceps', Equipment::Machine],
                ['Flexii pentru femural', Equipment::Machine],
            ],
            'Fesieri' => [
                ['Hip thrust', Equipment::Barbell],
                ['Îndreptări românești', Equipment::Barbell],
                ['Fandări în mers', Equipment::Dumbbell, true],
                ['Abducție la aparat', Equipment::Machine],
                ['Punte pentru fesieri', Equipment::Bodyweight],
            ],
            'Gambe' => [
                ['Ridicări pe vârfuri în picioare', Equipment::Machine],
                ['Ridicări pe vârfuri șezând', Equipment::Machine],
                ['Ridicări pe vârfuri cu gantere', Equipment::Dumbbell],
                ['Ridicări pe vârfuri la presă', Equipment::Machine],
                ['Sărituri pe cutie', Equipment::Bodyweight],
            ],
            'Antebrațe' => [
                ['Flexii de încheietură cu haltera', Equipment::Barbell],
                ['Extensii de încheietură cu haltera', Equipment::Barbell],
                ['Flexii ciocan cu gantere', Equipment::Dumbbell],
                ['Farmer’s walk', Equipment::Dumbbell],
                ['Rulare cu greutate (wrist roller)', Equipment::Other],
            ],
            'Abdomen (Presă)' => [
                ['Crunch-uri', Equipment::Bodyweight],
                ['Plank', Equipment::Bodyweight, false, Measurement::Time],
                ['Ridicări de picioare atârnat', Equipment::Bodyweight],
                ['Răsuciri rusești', Equipment::Bodyweight],
                ['Crunch la scripete', Equipment::Cable],
            ],
        ];

        foreach ($catalog as $groupName => $exercises) {
            $group = MuscleGroup::where('slug', Str::slug($groupName))->first();
            if (! $group) {
                continue;
            }

            foreach ($exercises as $data) {
                $name = $data[0];
                $equipment = $data[1];
                $unilateral = $data[2] ?? false;
                $measurement = $data[3] ?? Measurement::WeightReps;

                // Bodyweight-only abs default to reps_only unless marked as time.
                if ($measurement === Measurement::WeightReps && $equipment === Equipment::Bodyweight && $groupName === 'Abdomen (Presă)') {
                    $measurement = Measurement::RepsOnly;
                }

                $increment = $equipment === Equipment::Dumbbell ? 1.0
                    : ($equipment === Equipment::Cable || $equipment === Equipment::Machine ? 2.5 : 2.5);

                Exercise::updateOrCreate(
                    ['muscle_group_id' => $group->id, 'name' => $name],
                    [
                        'equipment' => $equipment,
                        'measurement' => $measurement,
                        'is_unilateral' => $unilateral,
                        'weight_increment_kg' => $increment,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
