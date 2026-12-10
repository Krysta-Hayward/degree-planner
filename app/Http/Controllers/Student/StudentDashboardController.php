<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Enroll;
use App\Models\Program;
use App\Models\ProgramMap;
use App\Services\DegreeProgress;
use App\Services\ScheduleConflicts;
use App\Support\GradeScale;
use App\Support\Quarter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentDashboardController extends Controller
{
    // Student degree dashboard
    public function index(Request $request)
    {
        $user = $request->user();

        $programs = Program::query()->distinct()->orderBy('name')->pluck('name');

        // every course, used for requirements, prerequisites, terms and progress
        $allCourses = DB::table('courses')
            ->orderBy('courseNumber')
            ->select('id', 'courseNumber', 'name', 'credits')
            ->get();

        $courseIds = $allCourses->pluck('id');

        // every course in the catalog (the story says students see all available courses)
        $catalog = DB::table('courses')
            ->orderBy('courseNumber')
            ->select('id', 'courseNumber', 'name', 'credits')
            ->paginate(10);

        // prerequisites of every course, grouped by course (one query, not one per row)
        $prerequisites = DB::table('course_prerequisites')
            ->join('courses', 'course_prerequisites.prereq', '=', 'courses.id')
            ->whereIn('course_prerequisites.course', $courseIds)
            ->select('course_prerequisites.course as course_id', 'courses.id as prereq_id', 'courses.courseNumber', 'courses.name')
            ->get()
            ->groupBy('course_id');

        // terms every course is offered, grouped by course
        $terms = DB::table('term_courses')
            ->join('terms', 'term_courses.term', '=', 'terms.id')
            ->whereIn('term_courses.course', $courseIds)
            ->orderBy('terms.year')
            ->orderByRaw(Quarter::orderBySql('terms.quarter'))
            ->select(
                'term_courses.id',
                'term_courses.course',
                'terms.quarter',
                'terms.year'
            )
            ->selectRaw("terms.quarter || ' ' || terms.year as quarterYear")
            ->get()
            ->groupBy('course');

        // required courses of the student's chosen program
        $requirements = collect();

        if ($user->program) {
            $requiredIds = Program::find($user->program)
                ?->courses()
                ->pluck('courses.id') ?? collect();

            $requirements = $allCourses->whereIn('id', $requiredIds)->values();
        }

        // this student's program map (only their own plan rows)
        $planned = DB::table('plans')
            ->join('term_courses', 'plans.class', '=', 'term_courses.id')
            ->join('terms', 'term_courses.term', '=', 'terms.id')
            ->join('courses', 'term_courses.course', '=', 'courses.id')
            ->where('plans.student', $user->id)
            ->orderBy('terms.year')
            ->orderByRaw(Quarter::orderBySql('terms.quarter'))
            ->orderBy('courses.courseNumber')
            ->select(
                'plans.id as plan_id',
                'term_courses.id as term_id',
                'courses.id as course_id',
                'courses.courseNumber',
                'courses.name',
                'courses.credits'
            )
            ->selectRaw("terms.quarter || ' ' || terms.year as quarterYear")
            ->get();

        $plannedCourseIds = $planned->pluck('course_id')->all();

        // Student program map/advisor as reviewer
        $programMap = ProgramMap::where('student', $user->id)
            ->with('reviewer', 'comments.author')
            ->first();

        // Class times for every course, grouped by course (used for display and conflicts)
        $sections = DB::table('classrooms')
            ->whereIn('course', $courseIds)
            ->orderBy('timeStart')
            ->get()
            ->groupBy('course');

        // Planned courses in the same quarter whose times always overlap
        $conflicts = ScheduleConflicts::find($planned, $sections);

        // Courses this student completed, newest first
        $history = DB::table('histories')
            ->join('courses', 'histories.course', '=', 'courses.id')
            ->join('terms', 'histories.term', '=', 'terms.id')
            ->where('histories.student', $user->id)
            ->orderByDesc('histories.id')
            ->select(
                'histories.id as history_id',
                'histories.course as course_id',
                'histories.letterGrade',
                'histories.gpa',
                'courses.courseNumber',
                'courses.name',
                'courses.credits'
            )
            ->selectRaw("terms.quarter || ' ' || terms.year as completed")
            ->get();

        // Courses completed with a passing grade (2.0 or better)
        $passedCourseIds = $history->where('gpa', '>=', GradeScale::PASSING)->pluck('course_id')->unique()->all();

        // Met / in progress / not started, and credits completed
        $degree = DegreeProgress::calculate($requirements, $passedCourseIds, $plannedCourseIds);

        // Get this student's enrolled courses.
        $enrolled = Enroll::with('term')
            ->where('student', $user->id)
            ->orderBy('id')
            ->get();

        return view('student.dashboard', [
            'user' => $user,
            'programs' => $programs,
            'catalog' => $catalog,
            'requirements' => $requirements,
            'prerequisites' => $prerequisites,
            'terms' => $terms,
            'planned' => $planned,
            'plannedCourseIds' => $plannedCourseIds,
            'programMap' => $programMap,
            'sections' => $sections,
            'conflicts' => $conflicts,
            'history' => $history,
            'gradeOptions' => GradeScale::letters(),
            'progress' => $degree['progress'],
            'requiredCredits' => $degree['requiredCredits'],
            'completedCredits' => $degree['completedCredits'],
            'creditPercent' => $degree['creditPercent'],
            'passedCourseIds' => $passedCourseIds,
            'enrolled' => $enrolled,
        ]);
    }
}
