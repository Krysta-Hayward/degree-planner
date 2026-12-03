<?php

namespace App\Services;

use App\Models\ProgramMap;
use App\Support\GradeScale;
use App\Support\Quarter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The rules a student's program map follows, shared by the student controllers.
 */
class PlanRules
{
    public const LOCKED_MESSAGE = 'Your program map is under review or approved and can\'t be changed.';
    
    // A submitted or approved program map can't be changed.
    public static function isLocked(int $studentId): bool
    {
        $map = ProgramMap::where('student', $studentId)->first();

        return $map && ! $map->isEditable();
    }

    // Reset the student's program map to a draft, e.g. after the plan is cleared.
    public static function resetToDraft(int $studentId): void
    {
        ProgramMap::where('student', $studentId)->update([
            'status' => 'draft',
            'reviewed_by' => null,
            'reviewed_at' => null,
        ]);
    }

    // Courses the student completed with a passing grade (2.0 or better).
    public static function passedCourseIds(int $studentId): Collection
    {
        return DB::table('histories')
            ->where('student', $studentId)
            ->where('gpa', '>=', GradeScale::PASSING)
            ->pluck('course');
    }

    // Courses on the student's program map.
    public static function plannedCourseIds(int $studentId): Collection
    {
        return DB::table('plans')
            ->join('terms', 'plans.class', '=', 'terms.id')
            ->where('plans.student', $studentId)
            ->pluck('terms.course');
    }

    // Course numbers of prerequisites the student hasn't planned or passed yet.
    public static function missingPrerequisites(int $studentId, int $courseId): Collection
    {
        // Planned or passed both count as covered
        $covered = self::plannedCourseIds($studentId)->merge(self::passedCourseIds($studentId));

        return DB::table('course_prerequisites')
            ->join('courses', 'course_prerequisites.prereq', '=', 'courses.id')
            ->where('course_prerequisites.course', $courseId)
            ->whereNotIn('course_prerequisites.prereq', $covered)
            ->orderBy('courses.courseNumber')
            ->pluck('courses.courseNumber');
    }

    // The quarter of a planned prerequisite that isn't before $quarter, or null if they all are.
    public static function prerequisiteNotBefore(int $studentId, int $courseId, string $quarter): ?string
    {
        $prereqQuarters = DB::table('plans')
            ->join('terms', 'plans.class', '=', 'terms.id')
            ->join('course_prerequisites', 'course_prerequisites.prereq', '=', 'terms.course')
            ->where('plans.student', $studentId)
            ->where('course_prerequisites.course', $courseId)
            ->pluck('terms.quarterYear');

        foreach ($prereqQuarters as $prereqQuarter) {
            if (Quarter::order($prereqQuarter) >= Quarter::order($quarter)) {
                return $prereqQuarter;
            }
        }

        return null;
    }

    // The quarter of a planned course that needs this one and isn't after $quarter, or null.
    public static function dependentNotAfter(int $studentId, int $courseId, string $quarter): ?string
    {
        $dependentQuarters = DB::table('plans')
            ->join('terms', 'plans.class', '=', 'terms.id')
            ->join('course_prerequisites', 'course_prerequisites.course', '=', 'terms.course')
            ->where('plans.student', $studentId)
            ->where('course_prerequisites.prereq', $courseId)
            ->pluck('terms.quarterYear');

        foreach ($dependentQuarters as $dependentQuarter) {
            if (Quarter::order($quarter) >= Quarter::order($dependentQuarter)) {
                return $dependentQuarter;
            }
        }

        return null;
    }

    // Course numbers of planned courses that need this course as a prerequisite.
    public static function dependentCourseNumbers(int $studentId, int $courseId): Collection
    {
        return DB::table('plans')
            ->join('terms', 'plans.class', '=', 'terms.id')
            ->join('course_prerequisites', 'course_prerequisites.course', '=', 'terms.course')
            ->join('courses', 'terms.course', '=', 'courses.id')
            ->where('plans.student', $studentId)
            ->where('course_prerequisites.prereq', $courseId)
            ->pluck('courses.courseNumber')
            ->unique();
    }
}