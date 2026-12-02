<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Term;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminTermController extends Controller
{
    use AuthorizesRequests;

    public function index(): View
    {
        $this->authorize('viewAny', Term::class);

        $terms = Term::selectRaw("
        MIN(id) as id,
        quarterYear,
        COUNT(*) as course_count,
        CAST(SUBSTR(quarterYear, -4) AS INTEGER) as term_year,
        CASE SUBSTR(quarterYear, 1, INSTR(quarterYear, ' ') - 1)
            WHEN 'Fall' THEN 1
            WHEN 'Winter' THEN 2
            WHEN 'Spring' THEN 3
            ELSE 4
        END as season_order
    ")
            ->groupBy('quarterYear')
            ->orderBy('term_year')
            ->orderBy('season_order')
            ->paginate(10);

        return view('admin.terms.terms', compact('terms'));
    }

    public function show(Term $term): View
    {
        $this->authorize('view', $term);

        $courses = Course::whereHas('terms', function ($query) use ($term) {
            $query->where('quarterYear', $term->quarterYear);
        })
            ->orderBy('courseNumber')
            ->paginate(10);

        $isPlanned = Term::where('quarterYear', $term->quarterYear)
            ->whereHas('plans')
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
                'courses' => ['required', 'array', 'min:1'],
                'courses.*' => ['required', 'integer', 'distinct', 'exists:courses,id'],
            ],
            [
                'quarterYear.regex' => 'Term must be in the format: Season YYYY (e.g., Winter 2026).',
                'courses.required' => 'Please select at least one course.',
                'courses.min' => 'Please select at least one course.',
                'courses.*.distinct' => 'A course cannot be selected more than once.',
            ]
        );

        $existingTerm = Term::where('quarterYear', $validated['quarterYear'])->first();

        if ($existingTerm) {
            (new Term)->getConnection()->transaction(function () use ($validated) {
                foreach ($validated['courses'] as $courseId) {
                    Term::firstOrCreate([
                        'quarterYear' => $validated['quarterYear'],
                        'course' => $courseId,
                    ]);
                }
            });

            return redirect()
                ->route('admin.terms.index')
                ->with('success', 'This term already existed. The selected courses have been added.');
        }

        (new Term)->getConnection()->transaction(function () use ($validated) {
            foreach ($validated['courses'] as $courseId) {
                Term::firstOrCreate([
                    'quarterYear' => $validated['quarterYear'],
                    'course' => $courseId,
                ]);
            }
        });

        return redirect()
            ->route('admin.terms.index')
            ->with('success', 'Term created successfully.');
    }

    public function edit(Term $term): View
    {
        $this->authorize('update', $term);

        $courses = Course::orderBy('courseNumber')->get();

        $selectedCourses = Term::where('quarterYear', $term->quarterYear)
            ->pluck('course')
            ->map(fn ($id) => (string) $id)
            ->toArray();

        return view('admin.terms.terms-edit', compact(
            'term',
            'courses',
            'selectedCourses'
        ));
    }

    public function update(Request $request, Term $term): RedirectResponse
    {
        $this->authorize('update', $term);

        $validated = $request->validate(
            [
                'quarterYear' => ['required', 'string', 'regex:/^(Winter|Spring|Summer|Fall) [0-9]{4}$/'],
                'courses' => ['required', 'array', 'min:1'],
                'courses.*' => ['required', 'integer', 'distinct', 'exists:courses,id'],
            ],
            [
                'quarterYear.regex' => 'Term must be in the format: Season YYYY (e.g., Winter 2026).',
            ]
        );

        (new Term)->getConnection()->transaction(function () use ($validated, $term) {
            Term::where('quarterYear', $term->quarterYear)->delete();

            foreach ($validated['courses'] as $courseId) {
                Term::firstOrCreate([
                    'quarterYear' => $validated['quarterYear'],
                    'course' => $courseId,
                ]);
            }
        });

        return redirect()
            ->route('admin.terms.index')
            ->with('success', 'Term updated successfully.');
    }

    public function destroy(Term $term): RedirectResponse
    {
        $this->authorize('delete', $term);

        $isPlanned = $term->plans()->exists();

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
