<?php

namespace Database\Seeders;

use App\Models\Term_Course;
use App\Models\User;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        // Student doing the planning
        $students = User::where('role', 'student')->inRandomOrder()->take(3)->get();

        // Courses they plan to enroll in
        $terms = Term_Course::inRandomOrder()->take(9)->get();

        // for use in forEach
        $termCounter = 0;

        foreach ($students as $student) {
            for ($i = 0; $i < 3; $i++) {
                $student->plans()->create([
                    'class' => $terms[$termCounter + $i]->course,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $termCounter += 3;
        }
    }
}
