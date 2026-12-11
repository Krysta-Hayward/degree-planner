<?php

namespace App\Services;

use Illuminate\Support\Collection;

/**
 * Finds planned courses in the same quarter whose class times always overlap.
 */
class ScheduleConflicts
{
    // $planned rows need course_id, courseNumber and quarterYear.
    public static function find(Collection $planned, Collection $sections): array
    {
        $conflicts = [];

        foreach ($planned->groupBy('quarterYear') as $quarter => $courses) {
            // The season of this quarter, e.g. "fall" from "Fall 2027"
            preg_match('/^([a-z]+)/i', $quarter, $match);
            $season = strtolower($match[1] ?? '');

            $courses = $courses->values();

            // Compare every pair of courses in this quarter
            for ($i = 0; $i < $courses->count(); $i++) {
                for ($j = $i + 1; $j < $courses->count(); $j++) {
                    $a = $courses[$i];
                    $b = $courses[$j];

                    // Sections of each course that run in this season
                    $aSections = ($sections[$a->course_id] ?? collect())->filter(fn ($s) => $s->$season ?? false);
                    $bSections = ($sections[$b->course_id] ?? collect())->filter(fn ($s) => $s->$season ?? false);

                    // No class time for one of them: nothing to compare
                    if ($aSections->isEmpty() || $bSections->isEmpty()) {
                        continue;
                    }

                    // A conflict only if every section of one overlaps every section of the other
                    $alwaysOverlap = $aSections->every(
                        fn ($sa) => $bSections->every(
                            fn ($sb) => $sa->timeStart < $sb->timeEnd && $sb->timeStart < $sa->timeEnd
                        )
                    );

                    if ($alwaysOverlap) {
                        $sa = $aSections->first();
                        $sb = $bSections->first();

                        $conflicts[$quarter][] = [
                            'first' => $a->courseNumber,
                            'second' => $b->courseNumber,
                            'start' => max($sa->timeStart, $sb->timeStart),
                            'end' => min($sa->timeEnd, $sb->timeEnd),
                        ];
                    }
                }
            }
        }

        return $conflicts;
    }
}
