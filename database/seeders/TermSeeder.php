<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

class TermSeeder extends Seeder
{
    public function run(): void
    {
        // The advisor created in DatabaseSeeder
        $quarters = ['Fall 2027', 'Winter 2027', 'Spring 2027'];

        // Students assigned to logged in advisor
        $courses = Course::inRandomOrder()->take(9)->get();

        $counter = 0;

        foreach ($quarters as $quarter) {
            for ($i = 0; $i < 3; $i++) {
                $courses[$counter + $i]->terms()->firstOrCreate([
                    'quarterYear' => $quarter,
                    'course' => $courses[$counter + $i]->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $counter += 3;
        }
    }
}
