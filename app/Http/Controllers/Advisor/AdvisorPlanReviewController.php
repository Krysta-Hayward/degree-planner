<?php

namespace App\Http\Controllers\Advisor;

use App\Http\Controllers\Controller;
use App\Models\ProgramMap;
use App\Models\User;
use App\Support\Quarter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AdvisorPlanReviewController extends Controller
{
    // Maps waiting for this advisor's review
    public function index()
    {
        $studentIds = DB::table('students')
            ->where('advisor', auth()->id())
            ->pluck('student');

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

        $courses = DB::table('plans')
            ->join('terms', 'plans.class', '=', 'terms.id')
            ->join('courses', 'terms.course', '=', 'courses.id')
            ->where('plans.student', $programMap->student)
            ->orderBy('terms.quarterYear')
            ->orderBy('courses.courseNumber')
            ->select('terms.quarterYear', 'courses.courseNumber', 'courses.name', 'courses.credits')
            ->get()
            ->groupBy('quarterYear')
            ->sortBy(fn($quarter) => Quarter::order($quarter));

        $planned = DB::table('plans')
            ->join('terms', 'plans.class', '=', 'terms.id')
            ->where('plans.student', $programMap->student)
            ->pluck('terms.quarterYear', 'terms.course');

        $requirements = DB::table('programs')
            ->join('courses', 'programs.course', '=', 'courses.id')
            ->where('programs.name', $student->program)
            ->orderBy('courses.courseNumber')
            ->select('courses.id', 'courses.courseNumber', 'courses.name', 'courses.credits')
            ->get()
            ->map(function ($course) use ($planned) {
                $course->plannedIn = $planned[$course->id] ?? null;

                return $course;
            });

        // Prerequisites of planned courses, marked planned or missing
        $prerequisites = DB::table('course_prerequisites')
            ->join('courses as main', 'course_prerequisites.course', '=', 'main.id')
            ->join('courses as pre', 'course_prerequisites.prereq', '=', 'pre.id')
            ->whereIn('course_prerequisites.course', $planned->keys())
            ->orderBy('main.courseNumber')
            ->select('main.courseNumber as course_number', 'pre.id as prereq_id', 'pre.courseNumber as prereq_number')
            ->get()
            ->map(function ($row) use ($planned) {
                $row->prereqPlannedIn = $planned[$row->prereq_id] ?? null;

                return $row;
            });

        // Add 'comments.author' after testing students
        return view('advisor.plans.show', [
            'programMap' => $programMap->load('owner', 'comments.author'),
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
