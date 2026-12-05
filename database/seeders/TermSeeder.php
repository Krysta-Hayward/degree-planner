<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Term;
use Illuminate\Database\Seeder;

class TermSeeder extends Seeder
{
    public function run(): void
    {
        // Step one: make the Terms
        $quarters = ['Fall', 'Winter', 'Spring', 'Summer'];

        // Courses to assign to the Terms later
        $courses = Course::inRandomOrder()->take(12)->get();

        // for use in the for loop
        $counter = 0;

        foreach ($quarters as $quarter) {
            Term::updateOrCreate([
                'quarter' => $quarter,
                'year' => 2027,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $quarters = Term::take(4)->get();

        foreach ($quarters as $quarter) {
            for ($i = 0; $i < 3; $i++) {
                $courses[$counter + $i]->terms()->firstOrCreate([
                    'term' => $quarter->id,
                    'course' => $courses[$counter + $i]->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $counter += 3;
        }
    }
}
