<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminProgramController extends Controller
{
    use AuthorizesRequests;

    private const SUGGESTED_GROUPS = [
        'Core',
        'Electives',
        'General Education',
    ];

    /**
     * Display all programs.
     */
    public function index(): View
    {
        $this->authorize('viewAny', Program::class);

        $programs = Program::withCount('courses')
            ->orderBy('name')
            ->paginate(10);

        return view('admin.programs.programs', compact('programs'));
    }

    /**
     * Display a program and its required courses.
     */
    public function show(string $programName): View
    {
        $this->authorize('viewAny', Program::class);

        $program = Program::with('courses')
            ->where('name', $programName)
            ->firstOrFail();

        $courses = $program->courses
            ->sortBy('courseNumber')
            ->values();

        $groups = $courses->groupBy(
            fn($course) => $course->pivot->requirement_group
        )->sortKeys();

        $totalCredits = $courses->sum('credits');

        $description = $program->description;

        return view('admin.programs.program-details', compact(
            'programName',
            'description',
            'courses',
            'groups',
            'totalCredits'
        ));
    }

    /**
     * Show the create form.
     */
    public function create(): View
    {
        $this->authorize('create', Program::class);

        return view('admin.programs.programs-create', [
            'courses' => $this->availableCourses(),
            'groupOptions' => $this->groupOptions(),
            'action' => route('admin.programs.store'),
            'method' => 'POST',
            'submitLabel' => 'Create Program',
            'current' => collect(),
        ]);
    }

    /**
     * Store a new program.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Program::class);

        $validated = $this->validateProgram($request);
        $selectedCourses = $this->selectedCourses($validated);

        $program = Program::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        $program->courses()->sync(
            $this->courseSyncData($selectedCourses)
        );

        return redirect()
            ->route('admin.programs.details', [
                'programName' => $program->name,
            ])
            ->with('success', 'Program created successfully.');
    }

    /**
     * Show the edit form.
     */
    public function edit(string $programName): View
    {
        $this->authorize('update', Program::class);

        $program = Program::with('courses')
            ->where('name', $programName)
            ->firstOrFail();

        $current = $program->courses->mapWithKeys(
            fn($course) => [
                $course->id => $course->pivot->requirement_group,
            ]
        );


        return view('admin.programs.programs-edit', [
            'programName' => $programName,
            'description' => $program->description,
            'current' => $current,
            'courses' => $this->availableCourses(),
            'groupOptions' => $this->groupOptions(),
            'action' => route('admin.programs.update', [
                'programName' => $programName,
            ]),
            'method' => 'PUT',
            'submitLabel' => 'Update Program',
        ]);
    }

    /**
     * Update an existing program.
     */
    public function update(Request $request, string $programName): RedirectResponse
    {
        $this->authorize('update', Program::class);

        $program = Program::where('name', $programName)->firstOrFail();

        $validated = $this->validateProgram($request, $programName);
        $selectedCourses = $this->selectedCourses($validated);

        $program->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        if ($programName !== $validated['name']) {
            User::where('program', $programName)
                ->update(['program' => $validated['name']]);
        }

        return redirect()
            ->route('admin.programs.details', [
                'programName' => $program->name,
            ])
            ->with('success', 'Program updated successfully.');
    }

    /**
     * Delete a program.
     */
    public function destroy(string $programName): RedirectResponse
    {

        $program = Program::where('name', $programName)->firstOrFail();

        User::where('program', $programName)
            ->update(['program' => null]);

        $program->courses()->detach();
        $program->delete();

        return redirect()
            ->route('admin.programs.index')
            ->with('success', 'Program deleted successfully.');
    }

    /**
     * Validate program information.
     */
    private function validateProgram(
        Request $request,
        ?string $currentName = null
    ): array {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('programs', 'namespace')->ignore($currentName, 'name')],
            'description' => ['nullable', 'string', 'max:2000'],
            'courses' => ['required', 'array', 'min:1'],
            'courses.*' => ['required', 'integer', 'distinct', 'exists:courses,id'],
            'groups' => ['nullable', 'array'],
            'groups.*' => ['nullable', 'string', 'max:100'],
        ], [
            'courses.required' => 'Choose at least one required course.',
            'courses.min' => 'Choose at least one required course.',
            'name.unique' => 'A program with that name already exists.',
        ]);
    }

    /**
     * Get selected course IDs and their requirement groups.
     */
    private function selectedCourses(array $validated): array
    {
        $selected = [];

        foreach ($validated['courses'] as $courseId) {
            $group = trim($validated['groups'][$courseId] ?? '');

            $selected[(int) $courseId] = $group ?: 'Core';
        }

        return $selected;
    }

    /**
     * Format courses for the many-to-many relationship.
     */
    private function courseSyncData(array $selectedCourses): array
    {
        return collect($selectedCourses)
            ->mapWithKeys(fn($group, $courseId) => [
                $courseId => ['requirement_group' => $group],
            ])
            ->all();
    }

    /**
     * Get available courses.
     */
    private function availableCourses()
    {
        return Course::orderBy('courseNumber')->get();
    }

    /**
     * Get suggested and previously used requirement groups.
     */
    private function groupOptions(): array
    {
        return collect(self::SUGGESTED_GROUPS)
            ->merge(
                Program::query()
                    ->join('program_details', 'programs.id', '=', 'program_courses.program')
                    ->distinct()->pluck('program_courses.requirement_group')
            )
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
