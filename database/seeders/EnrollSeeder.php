<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\User;
use App\Models\Term;
use Illuminate\Database\Seeder;

class EnrollSeeder extends Seeder
{
    public function run(): void
    {
        // The advisor created in DatabaseSeeder
        $students = User::where('role', 'student')->inRandomOrder()->take(3)->get();

        // Students assigned to logged in advisor
        $courses = Course::inRandomOrder()->take(9)->get();

        // A term each for the plan
        $terms = Term:: inRandomOrder()->take(3)->get();

        // for use in for loop
        $counter = 0;

        foreach ($students as $student) {
            for ($i = 0; $i < 3; $i++) {
                $student->enrollments()->create([
                    'course' => $courses[$counter + $i]->id,
                    'term_id' => $terms[$i]->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $counter += 3;
        }
    }
}
