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
            ->with('term.courseDetails', 'term.termDetails')
            ->get();

        $termIds = $studentPlans
            ->filter(fn($plan) => $plan->term?->termDetails)
            ->mapWithKeys(function ($plan) {
                $term = $plan->term->termDetails;

                return [
                    ucfirst($term->quarter) . ' ' . $term->year => $term->id,
                ];
            });

        $courses = $studentPlans
            ->filter(fn($plan) => $plan->term?->courseDetails && $plan->term?->termDetails)
            ->groupBy(fn($plan) => ucfirst($plan->term->termDetails->quarter) . ' ' . $plan->term->termDetails->year)
            ->map(
                fn ($plans) => $plans
                    ->map(fn ($plan) => $plan->term->courseDetails)
                    ->sortBy('courseNumber')
                    ->values()
            )
            ->sortBy(fn ($quarterCourses, $quarter) => Quarter::order($quarter));

        $planned = $studentPlans
            ->filter(fn($plan) => $plan->term?->termDetails)
            ->mapWithKeys(fn($plan) => [
                $plan->term->course => ucfirst($plan->term->termDetails->quarter) . ' ' . $plan->term->termDetails->year,
            ]);

        $program = Program::with('courses')->find($student->program);

        $requirements = ($program?->courses ?? collect())
            ->map(function ($course) use ($planned) {
                $course->plannedIn = $planned[$course->id] ?? null;

                return $course;
            })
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

        return view('advisor.plans.show', [
            'programMap' => $programMap,
            'coursesByQuarter' => $courses,
            'programName' => $program?->name ?? 'No program selected',
            'requirements' => $requirements,
            'prerequisites' => $prerequisites,
            'termIds' => $termIds,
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
            'quarter' => ['nullable', 'integer', 'exists:terms,id'],
        ]);

        $programMap->comments()->create([
            'user_id' => auth()->id(),
            'quarter' => $validated['quarter'] ?? null,
            'body' => $validated['body'],
        ]);

        // Reopen the panel the comment came from (a quarter's term id, or "general")
        $panel = $validated['quarter'] ?? 'general';

        return redirect()
            ->to(route('advisor.plans.show', $programMap).'#panel-'.$panel)
            ->with('success', 'Comment posted.')
            ->with('openPanel', (string) $panel);
    }
}
