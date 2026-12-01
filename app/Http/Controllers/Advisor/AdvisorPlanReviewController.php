<?php

namespace App\Http\Controllers\Advisor;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Program;
use App\Models\ProgramMap;
use App\Models\User;
use App\Support\Quarter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AdvisorPlanReviewController extends Controller
{
    // Maps waiting for this advisor's review
    public function index()
    {
        $studentIds = auth()->user()->students()->pluck('users.id');

        $maps = ProgramMap::where('status', 'submitted')
            ->whereIn('student', $studentIds)
            ->with('owner')
            ->get();

        return view('advisor.plans.index', [
            'maps' => $maps,
        ]);
    }

    // One student's map for review
    public function show(ProgramMap $programMap)
    {
        Gate::authorize('view', $programMap);

        $student = User::find($programMap->student);
        $programMap->load('owner', 'comments.author');

        $studentPlans = $student->plans()
            ->with('term.courseDetails')
            ->get();

        $courses = $studentPlans
            ->filter(fn ($plan) => $plan->term && $plan->term->courseDetails)
            ->groupBy(fn ($plan) => $plan->term->quarterYear)
            ->map(
                fn ($plans) => $plans
                    ->map(fn ($plan) => $plan->term->courseDetails)
                    ->sortBy('courseNumber')
                    ->values()
            )
            ->sortBy(fn ($quarterCourses, $quarter) => Quarter::order($quarter));

        $planned = $studentPlans
            ->filter(fn ($plan) => $plan->term)
            ->mapWithKeys(fn ($plan) => [
                $plan->term->course => $plan->term->quarterYear,
            ]);

        $requirements = Program::with('courseDetails')
            ->where('name', $student->program)
            ->get()
            ->map(function ($program) use ($planned) {
                $course = $program->courseDetails;

                if (! $course) {
                    return null;
                }

                $course->plannedIn = $planned[$course->id] ?? null;

                return $course;
            })
            ->filter()
            ->sortBy('courseNumber')
            ->values();

        // Prerequisites of planned courses, marked planned or missing
        $prerequisites = Course::with('prerequisiteCourses')
            ->whereIn('id', $planned->keys())
            ->orderBy('courseNumber')
            ->get()
            ->flatMap(function ($main) use ($planned) {
                return $main->prerequisiteCourses->map(function ($prerequisite) use ($main, $planned) {
                    return (object) [
                        'course_number' => $main->courseNumber,
                        'prereq_id' => $prerequisite->id,
                        'prereq_number' => $prerequisite->courseNumber,
                        'prereqPlannedIn' => $planned[$prerequisite->id] ?? null,
                    ];
                });
            });

        // Add 'comments.author' after testing students
        return view('advisor.plans.show', [
            'programMap' => $programMap,
            'coursesByQuarter' => $courses,
            'programName' => $student->program,
            'requirements' => $requirements,
            'prerequisites' => $prerequisites,
        ]);
    }

    // Advisor status: apporves student map (button)
    public function approve(ProgramMap $programMap)
    {
        Gate::authorize('review', $programMap);

        $programMap->update([
            'status' => 'approved',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        return redirect()->route('advisor.plans.index')->with('success', 'Program map approved.');
    }

    // Advisor status: request changes to student map (button)
    public function requestChanges(ProgramMap $programMap)
    {
        Gate::authorize('review', $programMap);

        $programMap->update([
            'status' => 'changes_requested',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        return redirect()->route('advisor.plans.index')->with('success', 'Changes requested.');
    }

    // Save advisor's comment on a program map
    public function storeComment(Request $request, ProgramMap $programMap)
    {
        Gate::authorize('comment', $programMap);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'quarter' => ['nullable', 'string', 'max:20'],
        ]);

        $programMap->comments()->create([
            'user_id' => auth()->id(),
            'quarter' => $validated['quarter'] ?? null,
            'body' => $validated['body'],
        ]);

        return redirect()
            ->route('advisor.plans.show', $programMap)
            ->with('success', 'Comment added.');
    }
}
