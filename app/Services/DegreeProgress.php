<?php

namespace App\Services;

use Illuminate\Support\Collection;

/**
 * Each required courses status and credits completed toward a program
 */
class DegreeProgress
{
    // Returns progressm requiredCredits, compledetdCredits and creditPercentage
    public static function calculate(Collection $requirements, array $passedCourseIds, array $plannedCourseIds): array
    {
        // Each required course: met, in progress or not started
        $progress = $requirements->map(function ($course) use ($passedCourseIds, $plannedCourseIds) {
            if (in_array($course->id, $passedCourseIds)) {
                $course->status = 'met';
            } elseif (in_array($course->id, $plannedCourseIds)) {
                $course->status = 'in_progress';
            } else {
                $course->status = 'not_started';
            }

            return $course;
        });

        // Credits completed toward the program, out of its total
        $requiredCredits = $requirements->sum('credits');
        $completedCredits = $progress->where('status', 'met')->sum('credits');

        return [
            'progress' => $progress,
            'requiredCredits' => $requiredCredits,
            'completedCredits' => $completedCredits,
            'creditPercent' => $requiredCredits > 0 ? round($completedCredits / $requiredCredits * 100) : 0,
        ];
    }
}
