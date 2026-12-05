<?php

namespace Database\Seeders;

use App\Models\Program;
use App\Models\Program_Course;
use App\Models\Term_Course;
use Illuminate\Database\Seeder;

class ProgramSeeder extends Seeder
{
    public function run(): void
    {
        // Step one; the test program
        $program = Program::updateOrCreate([
            'name' => 'One Year Test Program',
            'description' => 'TESTING PURPOSES ONLY',
        ]);

        // Twelve terms to add to the test program
        $terms = Term_Course::take(12)->get();

        foreach ($terms as $term) {
            Program_Course::create([
                'program' => $program->id,
                'course' => $term->course,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
