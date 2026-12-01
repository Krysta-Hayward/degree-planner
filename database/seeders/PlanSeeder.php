<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Term;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        // The advisor created in DatabaseSeeder
        $students = User::where('role', 'student')->inRandomOrder()->take(3)->get();

        // Students assigned to logged in advisor
        $terms = Term::inRandomOrder()->take(9)->get();

        // for use in forEach
        $termCounter = 0;

        foreach ($students as $student) {
            for ($i = 0; $i < 3; $i++) {
                $student->plans()->create([
                    'class' => $terms[$termCounter + $i]->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $termCounter += 3;
        }
    }
}
