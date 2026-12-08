<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Program;
use App\Models\ProgramMap;
use App\Models\Term_Course;
use App\Services\PlanRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;

class StudentPlanController extends Controller
{
    use RedirectsToDashboard;

    // Add a course (a term it is offered) to the student's program map.
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        // A submitted or approved program map can't be changed
        if (PlanRules::isLocked($user->id)) {
            return $this->toTop()->withErrors(['plan' => PlanRules::LOCKED_MESSAGE]);
        }

        $data = $request->validate([
            'term' => ['required', 'integer', 'exists:term_courses,id'],
        ]);

        $termCourse = Term_Course::with('termDetails')->findOrFail($data['term']);
        $courseId = (int) $termCourse->course;
        $program = Program::find($user->program);

        // only courses from the student's own program can be planned
        $inProgram = $program?->courses()
            ->where('courses.id', $courseId)
            ->exists() ?? false;

        if (! $inProgram) {
            return $this->toTop()
                ->withErrors(['term' => 'That class is not part of your degree program.']);
        }

        $term = $termCourse->termDetails;
        $quarter = $term->quarter.' '.$term->year;

        // A course already passed doesn't need planning
        if (PlanRules::passedCourseIds($user->id)->contains($courseId)) {
            return $this->toTop()
                ->withErrors(['term' => 'You already completed that course.']);
        }

        // A course can only be on the plan once; use Move to change its quarter
        if (PlanRules::plannedCourseIds($user->id)->contains($courseId)) {
            return $this->toTop()
                ->withErrors(['term' => 'That course is already on your program map. Use Move to change its quarter.']);
        }

        // every prerequisite has to be on the student's program map first (or already passed)
        $missing = PlanRules::missingPrerequisites($user->id, $courseId);

        if ($missing->isNotEmpty()) {
            return $this->toTop()
                ->withErrors(['term' => 'Add '.$missing->join(', ').' to your program map first.']);
        }

        // Planned prerequisites must be in an earlier quarter
        $prereqQuarter = PlanRules::prerequisiteNotBefore($user->id, $courseId, $quarter);

        if ($prereqQuarter) {
            return $this->toTop()
                ->withErrors(['term' => 'Pick a quarter after '.$prereqQuarter.', when its prerequisite is planned.']);
        }

        Plan::firstOrCreate([
            'student' => $user->id,
            'class' => $termCourse->id,
        ]);

        return $this->toTop()->with('status', 'Added to your program map.');
    }

    // Move a course in the student's program map to a different quarter.
    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $studentId = $request->user()->id;

        // A submitted or approved program map can't be changed
        if (PlanRules::isLocked($studentId)) {
            return $this->toTop()->withErrors(['plan' => PlanRules::LOCKED_MESSAGE]);
        }

        // A student can only move courses in their own program map
        Gate::authorize('update', $plan);

        $data = $request->validate([
            'term' => ['required', 'integer', 'exists:term_courses,id'],
        ]);

        // The new quarter must be an offering of the same course
        $currentTermCourse = Term_Course::with('termDetails')->findOrFail($plan->class);
        $newTermCourse = Term_Course::with('termDetails')->findOrFail($data['term']);

        $currentCourse = (int) $currentTermCourse->course;

        if ($currentCourse !== (int) $newTermCourse->course) {
            return $this->toTop()
                ->withErrors(['term' => 'You can only move a course to another quarter it is offered.']);
        }

        $newQuarter = $newTermCourse->termDetails->quarter . ' ' . $newTermCourse->termDetails->year;

        // This course's planned prerequisites must still come before its new quarter
        $prereqQuarter = PlanRules::prerequisiteNotBefore($studentId, $currentCourse, $newQuarter);

        if ($prereqQuarter) {
            return $this->toTop()
                ->withErrors(['term' => 'Pick a quarter after '.$prereqQuarter.', when its prerequisite is planned.']);
        }

        // Courses that need this one must still come after its new quarter, unless it's already passed
        if (! PlanRules::passedCourseIds($studentId)->contains($currentCourse)) {
            $dependentQuarter = PlanRules::dependentNotAfter($studentId, $currentCourse, $newQuarter);

            if ($dependentQuarter) {
                return $this->toTop()
                    ->withErrors(['term' => 'Pick a quarter before '.$dependentQuarter.', when a course that needs this one is planned.']);
            }
        }

        $plan->update(['class' => $newTermCourse->id]);

        return $this->toTop()->with('status', 'Course moved.');
    }

    // Remove a course from the student's program map.
    public function destroy(Request $request, Plan $plan): RedirectResponse
    {
        $studentId = $request->user()->id;

        // A submitted or approved program map can't be changed
        if (PlanRules::isLocked($studentId)) {
            return $this->toTop()->withErrors(['plan' => PlanRules::LOCKED_MESSAGE]);
        }

        // a student can never change another student's program map
        Gate::authorize('delete', $plan);

        $courseId = (int) Term_Course::whereKey($plan->class)->value('course');

        // If the student already passed it, planned courses that need it are still covered
        $alreadyPassed = PlanRules::passedCourseIds($studentId)->contains($courseId);

        if (! $alreadyPassed) {
            // a class that is still on the map may need this one as a prerequisite
            $dependents = PlanRules::dependentCourseNumbers($studentId, $courseId);

            if ($dependents->isNotEmpty()) {
                return $this->toTop()
                    ->withErrors(['plan' => 'Remove '.$dependents->join(', ').' first, it needs this class.']);
            }
        }

        $plan->delete();

        return $this->toTop()->with('status', 'Removed from your program map.');
    }

    // Submit program map to advisor
    public function submit(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Can't submit an empty plan
        if (! DB::table('plans')->where('student', $user->id)->exists()) {
            return $this->toTop()
                ->withErrors(['plan' => 'Add courses to your program map before submitting.']);
        }

        // The student's map, created as a draft the first time
        $map = ProgramMap::firstOrCreate(['student' => $user->id]);

        // Only drafts, or plans sent back, can be submitted
        if (! $map->isEditable()) {
            return $this->toTop()
                ->withErrors(['plan' => 'Your program map is already submitted or approved.']);
        }

        $map->update(['status' => 'submitted']);

        return $this->toTop()->with('status', 'Program map submitted to your advisor.');
    }
}