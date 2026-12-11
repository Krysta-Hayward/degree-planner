<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Course;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class AdminClassroomController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $this->authorize('viewAny', Classroom::class);

        $classrooms = Classroom::with('courseDetails')
            ->orderBy('course')
            ->paginate(10);

        return view('admin.classrooms.classrooms', compact('classrooms'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorize('create', Classroom::class);

        $courses = Course::orderBy('courseNumber')->get();

        $teachers = Classroom::whereNotNull('teacher')
            ->where('teacher', '!=', '')
            ->distinct()
            ->orderBy('teacher')
            ->pluck('teacher');

        return view('admin.classrooms.classrooms-create', compact('courses', 'teachers'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->authorize('create', Classroom::class);

        $data = $this->validateClassroom($request);

        Classroom::create($data);

        return redirect()
            ->route('admin.classrooms.index')
            ->with('success', 'Classroom created succesfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Classroom $classroom)
    {
        $this->authorize('update', $classroom);

        $courses = Course::orderBy('courseNumber')->get();

        $teachers = Classroom::whereNotNull('teacher')
            ->where('teacher', '!=', '')
            ->distinct()
            ->orderBy('teacher')
            ->pluck('teacher');

        return view('admin.classrooms.classrooms-edit', compact('classroom', 'courses', 'teachers'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Classroom $classroom)
    {
        $this->authorize('update', $classroom);

        $data = $this->validateClassroom($request);

        $classroom->update($data);

        return redirect()
            ->route('admin.classrooms.index')
            ->with('success', 'Classroom updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Classroom $classroom)
    {
        $this->authorize('delete', $classroom);

        $classroom->delete();

        return redirect()
            ->route('admin.classrooms.index')
            ->with('success', 'Classroom deleted successfully.');
    }

    private function validateClassroom(Request $request): array
    {
        $data = $request->validate([
            'course' => ['required', 'integer', 'exists:courses,id'],
            'teacher' => ['nullable', 'string', 'max:255'],
            'seats' => ['required', 'integer', 'min:0'],
            'seatsOpen' => ['required', 'integer', 'min:0', 'lte:seats'],
            'fall' => ['required', 'boolean'],
            'winter' => ['required', 'boolean'],
            'spring' => ['required', 'boolean'],
            'summer' => ['required', 'boolean'],
            'timeStart' => ['required', 'date_format:H:i'],
            'timeEnd' => ['required', 'date_format:H:i', 'after:timeStart'],
        ]);
        $data['timeStart'] = (int) substr($data['timeStart'], 0, 2);
        $data['timeEnd'] = (int) substr($data['timeEnd'], 0, 2);

        return $data;
    }
}
