<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Term;
use App\Models\Term_Course;
use App\Support\Quarter;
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

        $terms = Term::withCount('courses as course_count')
            ->orderBy('year')
            ->orderByRaw(Quarter::orderBySql())
            ->paginate(10);

        return view('admin.terms.terms', compact('terms'));
    }

    public function show(Term $term): View
    {
        $this->authorize('view', $term);

        $courses = Course::whereHas('terms', function ($query) use ($term) {
            $query->where('term', $term->id);
        })
            ->orderBy('courseNumber')
            ->paginate(10);

        $isPlanned = $term->courses()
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
            ]
        );

        [$quarter, $year] = explode(' ', $validated['quarterYear']);

        $term = Term::firstOrCreate([
            'quarter' => $quarter,
            'year' => (int) $year,
        ]);

        foreach ($validated['courses'] as $courseId) {
            Term_Course::create([
                'term' => $term->id,
                'course' => $courseId,
            ]);
        }

        return redirect()
            ->route('admin.terms.index')
            ->with('success', 'Term created successfully.');
    }

    public function edit(Term $term): View
    {
        $this->authorize('update', $term);

        $courses = Course::orderBy('courseNumber')->get();

        $selectedCourses = $term->courses()
            ->pluck('course')
            ->map(fn($id) => (string) $id)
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
            ]
        );

        [$quarter, $year] = explode(' ', $validated['quarterYear']);

        $selectedCourses = collect($validated['courses'])->map(fn($id) => (int) $id);

        $existingAssociations = $term->courses;
        $removedAssociations = $existingAssociations->whereNotIn('course', $selectedCourses);

        foreach ($removedAssociations as $association) {
            if ($association->plans()->exists()) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->with('error', 'A course cannot be removed from this term because it is being used in a student plan.');
            }
        }

        $term->update([
            'quarter' => $quarter,
            'year' => (int) $year,
        ]);

        foreach ($removedAssociations as $association) {
            $association->delete();
        }

        foreach ($selectedCourses as $courseId) {
            Term_Course::firstOrCreate([
                'term' => $term->id,
                'course' => $courseId,
            ]);
        }

        return redirect()
            ->route('admin.terms.index')
            ->with('success', 'Term updated successfully.');
    }

    public function destroy(Term $term): RedirectResponse
    {
        $this->authorize('delete', $term);

        foreach ($term->courses as $association) {
            if ($association->plans()->exists()) {
                return redirect()
                    ->route('admin.terms.index')
                    ->with('error', 'This term cannot be deleted because it is being used in student plans.');
            }
        }

        $term->courses()->delete();
        $term->delete();

        return redirect()
            ->route('admin.terms.index')
            ->with('success', 'Term deleted successfully.');
    }
}
