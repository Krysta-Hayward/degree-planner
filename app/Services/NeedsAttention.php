<?php

namespace App\Services;

use App\Models\ProgramMap;
use App\Models\User;
use App\Support\GradeScale;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class NeedsAttention
{
    // Students assigned to this advisor who need attention, each with their reasons
    public static function forAdvisor(int $advisorId): Collection
    {
        $students = User::findOrFail($advisorId)
            ->students()
            ->get();

        $studentIds = $students->pluck('id');

        // Each student's planned course IDs (plans.class → term_courses → course)
        $plannedByStudent = DB::table('plans')
            ->join('term_courses', 'plans.class', '=', 'term_courses.id')
            ->whereIn('plans.student', $studentIds)
            ->get(['plans.student', 'term_courses.course'])
            ->groupBy('student')
            ->map(fn ($rows) => $rows->pluck('course')->map(fn ($id) => (int) $id)->unique()->values());

        // Each student's passed course IDs (2.0 or better), which count the same as planned
        $passedByStudent = DB::table('histories')
            ->whereIn('student', $studentIds)
            ->where('gpa', '>=', GradeScale::PASSING)
            ->get(['student', 'course'])
            ->groupBy('student')
            ->map(fn ($rows) => $rows->pluck('course')->map(fn ($id) => (int) $id)->unique()->values());

        // Required courses for each program, by program ID
        $requiredByProgram = DB::table('program_courses')
            ->get(['program', 'course'])
            ->groupBy('program')
            ->map(fn ($rows) => $rows->pluck('course')->map(fn ($id) => (int) $id)->unique()->values());

        // Each course's prerequisite IDs
        $prereqsByCourse = DB::table('course_prerequisites')
            ->get(['course', 'prereq'])
            ->groupBy('course')
            ->map(fn ($rows) => $rows->pluck('prereq')->map(fn ($id) => (int) $id));

        // Decide each student's reasons, in order
        $flagged = collect();

        foreach ($students as $student) {
            // Each student's planned course IDs
            $planned = $plannedByStudent->get($student->id, collect());

            // Planned or passed: both count toward prerequisites and requirements
            $covered = $planned->merge($passedByStudent->get($student->id, collect()))->unique();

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

            $missingPrereq = $planned->contains(function ($courseId) use ($prereqsByCourse, $covered) {
                return $prereqsByCourse->get($courseId, collect())
                    ->contains(fn ($prereqId) => ! $covered->contains($prereqId));
            });

            if ($missingPrereq) {
                $reasons[] = 'Missing a prerequisite';
            }

            $required = $requiredByProgram->get((int) $student->program, collect());

            if ($required->diff($covered)->isNotEmpty()) {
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