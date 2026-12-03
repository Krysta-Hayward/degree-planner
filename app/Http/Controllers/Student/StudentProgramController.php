<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\PlanRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentProgramController extends Controller
{
    use RedirectsToDashboard;

    // Save the degree program the student picked.
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Submitted or approved plan cannot be changed
        if (PlanRules::isLocked($user->id)) {
            return $this->toTop()->withErrors(['plan' => PlanRules::LOCKED_MESSAGE]);
        }

        $data = $request->validate([
            'program' => ['required', 'string', 'exists:programs,name'],
        ]);

        // a different program means the old plan no longer applies
        if ($user->program !== null && $user->program !== $data['program']) {
            DB::table('plans')->where('student', $user->id)->delete();

            // The plan was cleared
            PlanRules::resetToDraft($user->id);
        }

        $user->program = $data['program'];
        $user->save();

        return $this->toTop()->with('status', 'Degree program saved.');
    }

    // Clear the student's chosen program and program map so they can start over.
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Submitted or approved plan cannot be cleared
        if (PlanRules::isLocked($user->id)) {
            return $this->toTop()->withErrors(['plan' => PlanRules::LOCKED_MESSAGE]);
        }

        $user->program = null;
        $user->save();

        // the old plan belongs to the old program, so start it over too
        DB::table('plans')->where('student', $user->id)->delete();

        // The plan was cleared
        PlanRules::resetToDraft($user->id);

        return $this->toTop()->with('status', 'Degree program and program map cleared.');
    }
}