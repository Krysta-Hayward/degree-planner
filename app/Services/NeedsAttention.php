<?php

namespace App\Services;

use App\Models\Program;
use App\Models\ProgramMap;
use App\Models\User;
use Illuminate\Support\Collection;

class NeedsAttention
{
    // Students assigned to this advisor who need attention, each with their reasons
    public static function forAdvisor(int $advisorId): Collection
    {
        $students = User::findOrFail($advisorId)
            ->students()
            ->with('plans.term.courseDetails.prerequisiteCourses')
            ->get();

        // Required courses for each program
        $requiredByProgram = Program::get(['name', 'course'])
            ->groupBy('name')
            ->map(fn ($rows) => $rows->pluck('course'));

        // Decide each student's reasons, in order
        $flagged = collect();

        foreach ($students as $student) {
            // Each student's planned course IDs
            $planned = $student->plans
                ->filter(fn ($plan) => $plan->term !== null)
                ->map(fn ($plan) => (int) $plan->term->course)
                ->values();

            // 1. No program: nothing else can be checked
            if (! $student->program) {
                $flagged[$student->id] = ['No program selected'];

                continue;
            }

            // 2. No courses yet: nothing else can be checked
            if ($planned->isEmpty()) {
                $flagged[$student->id] = ['No plan yet'];

                continue;
            }

            // 3. Problems with the plan itself
            $reasons = [];

            $missingPrereq = $student->plans
                ->filter(fn ($plan) => $plan->term?->courseDetails !== null)
                ->contains(function ($plan) use ($planned) {
                    return $plan->term->courseDetails->prerequisiteCourses
                        ->contains(
                            fn ($prerequisite) => ! $planned->contains(
                                (int) $prerequisite->id
                            )
                        );
                });

            if ($missingPrereq) {
                $reasons[] = 'Missing a prerequisite';
            }

            $required = $requiredByProgram[$student->program] ?? collect();

            if ($required->diff($planned)->isNotEmpty()) {
                $reasons[] = 'Missing required courses';
            }

            if ($reasons) {
                $flagged[$student->id] = $reasons;
            }
        }

        // Each flagged student's program map ID, if they have one
        $mapIds = ProgramMap::whereIn('student', $flagged->keys())
            ->pluck('id', 'student');

        return $students
            ->filter(fn ($student) => $flagged->has($student->id))
            ->sortBy('name')
            ->values()
            ->map(function ($student) use ($flagged, $mapIds) {
                $student->reasons = $flagged[$student->id];
                $student->mapId = $mapIds[$student->id] ?? null;

                return $student;
            });
    }
}
