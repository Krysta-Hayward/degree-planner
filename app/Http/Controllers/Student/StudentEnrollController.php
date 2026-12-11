<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Enroll;
use App\Models\Plan;
use App\Models\ProgramMap;
use App\Models\Term_Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StudentEnrollController extends Controller
{
    /**
     * Enroll the logged-in student in a course for a selected term.
     */
    public function store(Request $request, Classroom $classroom): RedirectResponse
    {
        $course = $classroom->courseDetails;

        abort_if(! $course, 404);

        // Validate the selected offering (this course in a quarter).
        $data = $request->validate([
            'term' => ['required', 'integer', 'exists:term_courses,id'],
        ]);

        // Make sure the selected offering belongs to this classroom's course.
        $offering = Term_Course::with('termDetails')
            ->where('id', $data['term'])
            ->where('course', $course->id)
            ->first();

        if (! $offering || ! $offering->termDetails) {
            return redirect()->back()->with(
                'error',
                'The selected term is not available for this course.'
            );
        }

        // The quarter (terms row) and its label, e.g. "Fall 2027".
        $termId = $offering->term;
        $selectedQuarter = $offering->termDetails->quarter.' '.$offering->termDetails->year;

        $studentId = $request->user()->id;

        // Prevent duplicate enrollment in the same course.
        $existingEnrollment = Enroll::where('student', $studentId)
            ->where('course', $course->id)
            ->first();

        if ($existingEnrollment) {
            return redirect()
                ->route('class-details', ['classroom' => $classroom->id])
                ->with('error', 'You are already enrolled in this course.');
        }

        // Find courses the student is already enrolled in for that same quarter.
        $enrolledCourses = Enroll::where('student', $studentId)
            ->where('term_id', $termId)
            ->pluck('course');

        // Get their existing classroom schedules for that quarter.
        $season = strtolower($offering->termDetails->quarter);

        $existingClassrooms = Classroom::whereIn('course', $enrolledCourses)
            ->where($season, true)
            ->get();

        // Check for overlapping classroom schedules in the same quarter.
        foreach ($existingClassrooms as $existingClass) {
            if (
                $classroom->timeStart &&
                $classroom->timeEnd &&
                $existingClass->timeStart &&
                $existingClass->timeEnd &&
                $classroom->timeStart < $existingClass->timeEnd &&
                $classroom->timeEnd > $existingClass->timeStart
            ) {
                return redirect()->back()->with(
                    'error',
                    'You cannot enroll in this class because it overlaps with another class in your schedule for '.$selectedQuarter.'.'
                );
            }
        }

        // Save the course and selected quarter.
        Enroll::create([
            'student' => $studentId,
            'course' => $course->id,
            'term_id' => $termId,
        ]);

        $programMap = ProgramMap::where('student', $studentId)->first();

        // Only update the program map if it is still editable.
        if (! $programMap || $programMap->isEditable()) {

            // Find this course's existing program map entry, if one exists.
            $existingPlan = Plan::where('student', $studentId)
                ->whereIn('class', Term_Course::where('course', $course->id)->select('id'))
                ->first();

            if ($existingPlan) {
                // Move the existing course to the selected offering.
                $existingPlan->update([
                    'class' => $offering->id,
                ]);
            } else {
                // Add the course to the program map.
                Plan::create([
                    'student' => $studentId,
                    'class' => $offering->id,
                ]);
            }
        }

        return redirect()
            ->route('class-details', ['classroom' => $classroom->id])
            ->with('success', 'Successfully enrolled in '.$course->courseNumber.' for '.$selectedQuarter.'.');
    }
}
