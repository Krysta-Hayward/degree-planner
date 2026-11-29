<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Term;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminTermController extends Controller
{
    use AuthorizesRequests;

    public function index(): View
    {
        $this->authorize('viewAny', Term::class);

        $terms = Term::join('courses', 'terms.course', '=', 'courses.id')
            ->select('terms.*', 'courses.courseNumber')
            ->orderBy('courses.courseNumber')
            ->orderBy('terms.quarterYear')
            ->paginate(10);

        return view('admin.terms.terms', compact('terms'));
    }

    public function show(Term $term): View
    {
        $this->authorize('view', $term);

        $courses = Term::join('courses', 'terms.course', '=', 'courses.id')
            ->where('terms.quarterYear', $term->quarterYear)
            ->select('courses.*')
            ->orderBy('courses.courseNumber')
            ->paginate(10);

        $isPlanned = DB::table('plans')
            ->join('terms', 'plans.class', '=', 'terms.id')
            ->where('terms.quarterYear', $term->quarterYear)
            ->exists();

        return view('admin.terms.term-details', compact(
            'term',
            'courses',
            'isPlanned'
        ));
    }

    public function create(): View
    {
        $this->authorize('create', Term::class);

        $courses = Course::orderBy('courseNumber')->get();

        return view('admin.terms.terms-create', compact('courses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Term::class);

        $validated = $request->validate(
            [
                'quarterYear' => ['required', 'string', 'regex:/^(Winter|Spring|Summer|Fall) [0-9]{4}$/'],
                'course' => ['required', 'integer', 'exists:courses,id'],
            ],
            [
                'quarterYear.regex' => 'Term must be in the format: Season YYYY (e.g., Winter 2026).',
            ]
        );

        Term::create($validated);

        return redirect()
            ->route('admin.terms.index')
            ->with('success', 'Term created successfully.');
    }

    public function edit(Term $term): View
    {
        $this->authorize('update', $term);

        $courses = Course::orderBy('courseNumber')->get();

        return view('admin.terms.terms-edit', compact('term', 'courses'));
    }

    public function update(Request $request, Term $term): RedirectResponse
    {
        $this->authorize('update', $term);

        $validated = $request->validate(
            [
                'quarterYear' => ['required', 'string', 'regex:/^(Winter|Spring|Summer|Fall) [0-9]{4}$/'],
                'course' => ['required', 'integer', 'exists:courses,id'],
            ],
            [
                'quarterYear.regex' => 'Term must be in the format: Season YYYY (e.g., Winter 2026).',
            ]
        );

        $term->update($validated);

        return redirect()
            ->route('admin.terms.index')
            ->with('success', 'Term updated successfully.');
    }

    public function destroy(Term $term): RedirectResponse
    {
        $this->authorize('delete', $term);

        // A term students have planned can't be deleted
        $isPlanned = DB::table('plans')
            ->where('class', $term->id)
            ->exists();

        if ($isPlanned) {
            return redirect()
                ->route('admin.terms.index')
                ->with('error', 'This term cannot be deleted because it is being used in student plans.');
        }

        $term->delete();

        return redirect()
            ->route('admin.terms.index')
            ->with('success', 'Term deleted successfully.');
    }
}
