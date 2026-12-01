<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Course_Prerequisite;
use Illuminate\Database\Seeder;

class SoftDevPrereqSeeder extends Seeder
{
    // Software Development prerequisites, from the course descriptions
    public function run(): void
    {
        $prerequisites = [
            'CIS 114' => ['CIS 111', 'CIS 146'],
            'CIS 130' => ['CIS 111'],
            'CIS 117' => ['CIS 114'],
            'CIS 230' => ['CIS 114', 'CIS 126'],
            'CIS 258' => ['CIS 114'],
            'CIS 282' => ['CIS 146'],
            'CIS 217' => ['CIS 282'],
            'CIS 233' => ['CIS 230'],
            'CIS 259' => ['CIS 117', 'CIS 258'],
            'CIS 218' => ['CIS 217'],
            'CIS 225' => ['CIS 230'],
            'CIS 272' => ['CIS 259', 'CIS 233'],
        ];

        foreach ($prerequisites as $courseNumber => $prereqNumbers) {
            $course = Course::where('courseNumber', $courseNumber)->first();

            if (! $course) {
                continue;
            }

            foreach ($prereqNumbers as $prereqNumber) {
                $prerequisite = Course::where('courseNumber', $prereqNumber)->first();

                if (! $prerequisite) {
                    continue;
                }

                Course_Prerequisite::firstOrCreate(
                    [
                        'course' => $course->id,
                        'prereq' => $prerequisite->id,
                    ]
                );
            }
        }
    }
}
