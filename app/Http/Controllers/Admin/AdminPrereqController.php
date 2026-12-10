<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Course_Prerequisite;
use App\Http\Requests\PrerequisiteRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class AdminPrereqController extends Controller
{
    use AuthorizesRequests;

    public function index(): View
    {
        $this->authorize('viewAny', Course_Prerequisite::class);

        $prereqs = Course_Prerequisite::with([
            'courseDetails',
            'prerequisiteDetails',
        ])
            ->orderBy('course')
            ->paginate(10);

        return view('admin.prereqs.prereqs', compact('prereqs'));
    }

    public function create(): View
    {
        $this->authorize('create', Course_Prerequisite::class);

        $courses = Course::orderBy('courseNumber')->get();
        $selectedPrereqs = [];

        return view('admin.prereqs.prereqs-create', compact(
            'courses',
            'selectedPrereqs'
        ));
    }

    public function store(PrerequisiteRequest $request): RedirectResponse
    {
        $this->authorize('create', Course_Prerequisite::class);

        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            foreach ($validated['prereqs'] as $prereq) {
                Course_Prerequisite::create([
                    'course' => $validated['course'],
                    'prereq' => $prereq,
                ]);
            }
        });

        return redirect()
            ->route('admin.prereqs.index')
            ->with('success', 'Prerequisites created successfully.');
    }

    public function edit(Course_Prerequisite $prereq): View
    {
        $this->authorize('update', $prereq);

        $courses = Course::orderBy('courseNumber')->get();

        $selectedPrereqs = Course_Prerequisite::where(
            'course',
            $prereq->course
        )
            ->pluck('prereq')
            ->map(fn ($id) => (string) $id)
            ->toArray();

        return view('admin.prereqs.prereqs-edit', compact(
            'prereq',
            'courses',
            'selectedPrereqs'
        ));
    }

    public function update(PrerequisiteRequest $request,Course_Prerequisite $prereq): RedirectResponse 
    {
        $this->authorize('update', $prereq);

        $validated = $request->validated();
        
        DB::transaction(function () use ($validated, $prereq) {
            // Replace the prerequisite list for this course.
            Course_Prerequisite::where('course', $prereq->course)->delete();

            foreach ($validated['prereqs'] as $prerequisiteId) {
                Course_Prerequisite::create([
                    'course' => $prereq->course,
                    'prereq' => $prerequisiteId,
                ]);
            }
        });

        return redirect()
            ->route('admin.prereqs.index')
            ->with('success', 'Prerequisites updated successfully.');
    }

    public function destroy(Course_Prerequisite $prereq): RedirectResponse
    {
        $this->authorize('delete', $prereq);
        $prereq->delete();

        return redirect()
            ->route('admin.prereqs.index')
            ->with('success', 'Prerequisite deleted successfully.');
    }
}
