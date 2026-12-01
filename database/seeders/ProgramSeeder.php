<?php

namespace Database\Seeders;

use App\Models\Term;
use App\Models\Program;
use Illuminate\Database\Seeder;

class ProgramSeeder extends Seeder
{
    public function run(): void
    {
        // The advisor created in DatabaseSeeder
        $terms = Term::take(9)->get();

        foreach ($terms as $term) {
            Program::create([
                'name' => 'One Year Test Program',
                'course' => $term->course,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
