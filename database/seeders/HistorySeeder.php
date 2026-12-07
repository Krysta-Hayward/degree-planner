<?php

namespace Database\Seeders;

use App\Models\Term_Course;
use App\Models\User;
use Illuminate\Database\Seeder;

class HistorySeeder extends Seeder
{
    public function run(): void
    {
        // six random students
        $students = User::where('role', 'student')->inRandomOrder()->take(6)->get();

        foreach ($students as $student) {
            // assign a random number of classes...
            $classNum = rand(1, 5);
            $courses = Term_Course::inRandomOrder()->take($classNum)->get();
            // and apply them one by one...
            foreach ($courses as $course) {
                // to the student's history record.
                $grade = rand(2, 4);
                switch ($grade) {
                    case 4:
                        $gradeLetter = 'A';
                        break;
                    case 3:
                        $gradeLetter = 'B';
                        break;
                    case 2:
                        $gradeLetter = 'C';
                        break;
                    case 1:
                        $gradeLetter = 'F';
                        break;
                }
                $student->histories()->create([
                    'created_at' => now(),
                    'updated_at' => now(),
                    'course' => $course->course,
                    'term' => $course->term,
                    'student' => $student->id,
                    'letterGrade' => $gradeLetter,
                    'gpa' => $grade,
                ]);
            }

        }
    }
}
