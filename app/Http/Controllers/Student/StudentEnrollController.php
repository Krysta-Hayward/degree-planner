<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Enroll;
use App\Models\Plan;
use App\Models\ProgramMap;
use App\Models\Term;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StudentEnrollController extends Controller
{
    
    // Enroll the logged-in student in a course for a selected term.
    
    public function store(Request $request, Classroom $classroom): RedirectResponse
    {
        $course = $classroom->courseDetails;

        abort_if(! $course, 404);

        // Validate the selected term.
        $data = $request->validate([
            'term' => ['required', 'integer', 'exists:terms,id'],
        ]);

        // Make sure the selected term belongs to this classroom's course.
        $term = Term::where('id', $data['term'])
            ->where('course', $course->id)
            ->first();

        if (! $term) {
            return redirect()->back()->with(
                'error',
                'The selected term is not available for this course.'
            );
        }

        // Prevent duplicate enrollment in the same course.
        $existingEnrollment = Enroll::where('student', $request->user()->id)
            ->where('course', $course->id)
            ->first();

        if ($existingEnrollment) {
            return redirect()
                ->route('class-details', ['classroom' => $classroom->id])
                ->with('error', 'You are already enrolled in this course.');
        }

        // Check for overlapping classroom schedules in the same quarter.
        $studentId = $request->user()->id;

        // Get the quarter/year of the term the student selected.
        $selectedQuarter = $term->quarterYear;

        // Find courses the student is already enrolled in for that same quarter/year.
        $enrolledCourses = Enroll::join('terms', 'enrolls.term_id', '=', 'terms.id')
            ->where('enrolls.student', $studentId)
            ->where('terms.quarterYear', $selectedQuarter)
            ->pluck('enrolls.course');

        // Get their existing classroom schedules for that quarter.
        $season = strtolower(explode(' ', $selectedQuarter)[0]);

        $existingClassrooms = Classroom::whereIn('course', $enrolledCourses)
            ->where($season, true)
            ->get();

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

        // Save the course and selected term.
        Enroll::create([
            'student' => $request->user()->id,
            'course' => $course->id,
            'term_id' => $term->id,
        ]);

        $programMap = ProgramMap::where('student', $studentId)->first();

        // Only update the program map if it is still editable.
        if (! $programMap || $programMap->isEditable()) {

            // Find this course's existing program map entry, if one exists.
            $existingPlan = Plan::where('student', $studentId)
                ->whereIn(
                    'class',
                    Term::where('course', $course->id)->select('id')
                )
                ->first();

            if ($existingPlan) {
                // Move the existing course to the selected term.
                $existingPlan->update([
                    'class' => $term->id,
                ]);
            } else {
                // Add the course to the program map.
                Plan::create([
                    'student' => $studentId,
                    'class' => $term->id,
                ]);
            }
        }

        return redirect()
            ->route('class-details', ['classroom' => $classroom->id])
            ->with('success', 'Successfully enrolled in '.$course->courseNumber.' for '.$term->quarterYear.'.');
    }
}