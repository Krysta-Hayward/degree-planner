<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Term_Course;
use App\Models\User;
use App\Models\Term;
use Illuminate\Database\Seeder;

class EnrollSeeder extends Seeder
{
    public function run(): void
    {
        // Students who are enrolling
        $students = User::where('role', 'student')->inRandomOrder()->take(3)->get();

        // A term each for the plan
        $terms = Term::take(3)->get();

        // for use in for loop
        $counter = 0;

        foreach ($students as $student) {
            //The courses to be enrolled in
            $courses = Term_Course::where('term',$terms[$counter]->id)->get();
            for ($i = 0; $i < 3; $i++) {
                $student->enrollments()->create([
                    'course' => $courses[$i]->course,
                    'term_id' => $courses[$i]->term,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $counter ++;
        }
    }
}
