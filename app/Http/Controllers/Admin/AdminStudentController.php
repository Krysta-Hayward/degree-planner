<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class AdminStudentController extends Controller
{
    use AuthorizesRequests;
    
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        $students = User::where('role', 'student')
            ->with('advisor')
            ->orderBy('name')
            ->paginate(10);

        $advisors = User::where('role', 'advisor')
            ->orderBy('name')
            ->get();

        return view('admin.students', compact('students', 'advisors'));
    }

    public function updateAdvisor(Request $request, User $student): RedirectResponse
    {
        $this->authorize('assignAdvisor', $student);

        abort_unless($student->role === 'student', 404);

        $validated = $request->validate([
            'advisor_id' => [
                'nullable',
                'integer',
                'exists:users,id',
            ],
        ]);

        $advisorId = $validated['advisor_id'] ?? null;

        if ($advisorId !== null) {
            $advisor = User::findOrFail($advisorId);

            if ($advisor->role !== 'advisor') {
                return back()->withErrors([
                    'advisor_id' => 'The selected user is not an advisor.',
                ]);
            }
        }

        // Update the student's advisor assignment.
        $student->advisor()->sync($advisorId === null ? [] : [$advisorId]);

        return back()->with('status', 'Advisor assignement saved.');
    }
}
