<?php

namespace Database\Seeders;

use App\Enums\Goal;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Stefan',
                'email' => env('STEFAN_EMAIL', 'stefan@sala.test'),
                'password' => env('STEFAN_PASSWORD', 'parola'),
                'goal' => Goal::Hypertrophy,
            ],
            [
                'name' => 'Nicoleta',
                'email' => env('NICOLETA_EMAIL', 'nicoleta@sala.test'),
                'password' => env('NICOLETA_PASSWORD', 'parola'),
                'goal' => Goal::Tone,
            ],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make($data['password']),
                    'goal' => $data['goal'],
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
