<?php

namespace Database\Seeders;

use App\Models\Program;
use App\Models\Program_Course;
use App\Models\ProgramMap;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProgramMapSeeder extends Seeder
{
    // TODO: Test only. Replaced by the student Submit button.
    public function run(): void
    {
        $advisor = User::where('email', 'advisor@example.com')->first();

        if (! $advisor) {
            return;
        }

        // A program that has terms, so its courses can be planned
        $programName = Program_Course::with('courseDetails.terms')
            ->value('id');

        if (! $programName) {
            return;
        }

        // Retrieve all courses belonging to the program
        $courses = Program_Course::with('courseDetails.terms')
            ->where('id', $programName)
            ->get();

        // Retrieve terms belonging to those courses
        $programTermIds = $courses
            ->flatMap(fn ($program) => $program->courseDetails->terms)
            ->pluck('id');

        // Students linked to this advisor who don't have a map yet
        $students = $advisor->students()
            ->get()
            ->diff(User::whereIn('id', ProgramMap::pluck('student'))->get())
            ->reject(fn ($student) => $student->email === 'student@example.com')
            ->take(20);

        foreach ($students as $student) {
            // Give them the program
            $student->update(['program' => $programName]);

            // Plan 8 of that program's courses
            foreach ($programTermIds->shuffle()->take(8) as $termId) {
                $student->plans()->create([
                    'class' => $termId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Submit it for review
            ProgramMap::create([
                'student' => $student->id,
                'status' => 'submitted',
            ]);
        }
    }
}
