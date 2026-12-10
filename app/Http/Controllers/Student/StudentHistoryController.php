<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\History;
use App\Models\Term;
use App\Support\GradeScale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class StudentHistoryController extends Controller
{
    use RedirectsToDashboard;

    // Record a course the student completed, with a letter grade or a percentage.
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'course' => ['required', 'integer', 'exists:courses,id'],
            'letterGrade' => ['nullable', 'required_without:percentage', 'in:'.implode(',', GradeScale::letters())],
            'percentage' => ['nullable', 'required_without:letterGrade', 'numeric', 'min:0', 'max:100'],
            'season' => ['required', 'in:Fall,Winter,Spring,Summer'],
            'year' => ['required', 'integer', 'min:2000', 'max:'.now()->year],
        ], [
            'letterGrade.required_without' => 'Enter a letter grade or a percentage.',
            'percentage.required_without' => 'Enter a letter grade or a percentage.',
        ]);

        // A percentage is turned into a letter; otherwise use the letter picked
        $letter = isset($data['percentage'])
            ? GradeScale::letterFromPercentage((float) $data['percentage'])
            : $data['letterGrade'];

        // Same format as terms, e.g. "Fall 2025"
        $completed = $data['season'].' '.$data['year'];

        // The term this course was offered in that quarter
        $term = Term::firstOrCreate([
            'quarter' => $data['season'],
            'year' => $data['year'],
        ]);

        if (! $term) {
            return $this->toTop()
                ->withErrors(['course' => 'There is no '.$completed.' term.']);
        }

        // The same course can't be recorded twice for the same quarter
        $alreadyRecorded = DB::table('histories')
            ->where('student', $user->id)
            ->where('course', $data['course'])
            ->where('term', $term->id)
            ->exists();

        if ($alreadyRecorded) {
            return $this->toTop()
                ->withErrors(['course' => 'That course is already recorded for '.$completed.'.']);
        }

        DB::table('histories')->insert([
            'student' => $user->id,
            'course' => $data['course'],
            'term' => $term->id,
            'letterGrade' => $letter,
            'gpa' => GradeScale::points($letter),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->toTop()->with('status', 'Completed course recorded.');
    }

    // Remove a completed course the student recorded
    public function destroy(Request $request, History $history): RedirectResponse
    {
        // Only students who recorded it can remove it.
        Gate::authorize('delete', $history);

        $history->delete();

        return $this->toTop()->with('status', 'Completed course removed.');
    }
}
