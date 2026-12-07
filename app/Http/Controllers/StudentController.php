<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Course_Prerequisite;
use App\Models\Enroll;
use App\Models\Plan;
use App\Models\Program;
use App\Models\ProgramMap;
use App\Models\Term;
use App\Models\Term_Course;
use App\Models\History;
use App\Support\Quarter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentController extends Controller
{
    // Letter grade => grade points (4.0 scale)
    private const GRADE_POINTS = [
        'A' => 4.0, 'A-' => 3.7,
        'B+' => 3.3, 'B' => 3.0, 'B-' => 2.7,
        'C+' => 2.3, 'C' => 2.0, 'C-' => 1.7,
        'D+' => 1.3, 'D' => 1.0,
        'F' => 0.0,
    ];

    // Lowest percentage for each letter grade
    private const PERCENT_TO_LETTER = [
        93 => 'A', 90 => 'A-',
        87 => 'B+', 83 => 'B', 80 => 'B-',
        77 => 'C+', 73 => 'C', 70 => 'C-',
        67 => 'D+', 60 => 'D',
        0 => 'F',
    ];

    /**
     * The student's degree plan page: their program, the required courses
     * with prerequisites and offered terms, and their own program map.
     */
    public function dashboard(Request $request)
    {
        $user = $request->user();

        $programs = Program::query()->distinct()->orderBy('name')->pluck('name');

        // every course, used for requirements, prerequisites, terms and progress
        $allCourses = Course::query()
            ->orderBy('courseNumber')
            ->select('id', 'courseNumber', 'name', 'credits')
            ->get();

        $courseIds = $allCourses->pluck('id');

        // every course in the catalog (the story says students see all available courses)
        $catalog = Course::query()
            ->orderBy('courseNumber')
            ->select('id', 'courseNumber', 'name', 'credits')
            ->paginate(10);

        // prerequisites of every course, grouped by course (one query, not one per row)
        $prerequisites = Course::with('prerequisiteCourses')
            ->get()
            ->mapWithKeys(function ($course) {
                $required = $course->prerequisiteCourses->map(function ($prereq) {
                    $prereq->setAttribute('prereq_id', $prereq->id);

                    return $prereq;
                });

                return [$course->id => $required];
            });

        // terms every course is offered, grouped by course
        $terms = Term_Course::with('termDetails')
            ->whereIn('course', $courseIds)
            ->get()
            ->filter(fn($offering) => $offering->termDetails)
            ->map(function ($offering) {
                $term = $offering->termDetails;

                $offering->setAttribute(
                    'quarterYear',
                    ucfirst($term->quarter) . ' ' . $term->year
                );

                return $offering;
            })
            ->groupBy('course');

        // required courses of the student's chosen program
        $requirements = collect();

        if ($user->program) {
            $program = Program::with('courses')->find($user->program);
            $requirements = $program?->courses->sortBy('courseNumber')->values() ?? collect();
        }

        // this student's program map (only their own plan rows)
        $planned = Plan::with(['term.termDetails', 'term.courseDetails'])
            ->where('student', $user->id)
            ->get()
            ->filter(fn($plan) => $plan->term?->termDetails && $plan->term?->courseDetails)
            ->map(function ($plan) {
                $offering = $plan->term;
                $term = $offering->termDetails;
                $course = $offering->courseDetails;

                return (object) [
                    'plan_id' => $plan->id,
                    'term_id' => $offering->id,
                    'course_id' => $course->id,
                    'quarterYear' => ucfirst($term->quarter) . ' ' . $term->year,
                    'courseNumber' => $course->courseNumber,
                    'name' => $course->name,
                    'credits' => $course->credits,
                ];
            });

        // Sort planned courses by year, quarter, then course number
        $planned = $planned
            ->sortBy(fn($item) => $item->courseNumber)
            ->sortBy(fn($item) => Quarter::order($item->quarterYear))
            ->values();

        // Student program map/advisor as reviewer
        $programMap = ProgramMap::where('student', $user->id)
            ->with('reviewer', 'comments.author')
            ->first();

        // Class times for every course, grouped by course (used for display and conflicts)
        $sections = Classroom::query()
            ->whereIn('course', $courseIds)
            ->orderBy('timeStart')
            ->get()
            ->groupBy('course');

        $conflicts = [];

        foreach ($planned->groupBy('quarterYear') as $quarter => $courses) {
            // The season of this quarter "fall" from "fall2026"
            preg_match('/^([a-z]+)/i', $quarter, $match);
            $season = strtolower($match[1] ?? '');

            $courses = $courses->values();

            // Compare every pair of courses in this quarter
            for ($i = 0; $i < $courses->count(); $i++) {
                for ($j = $i + 1; $j < $courses->count(); $j++) {
                    $a = $courses[$i];
                    $b = $courses[$j];

                    // Sections of each course that run in this season
                    $aSections = ($sections[$a->course_id] ?? collect())->filter(fn ($s) => $s->$season ?? false);
                    $bSections = ($sections[$b->course_id] ?? collect())->filter(fn ($s) => $s->$season ?? false);

                    // No class time for one of them: nothing to compare
                    if ($aSections->isEmpty() || $bSections->isEmpty()) {
                        continue;
                    }

                    // A conflict only if every section of one overlaps every section of the other
                    $alwaysOverlap = $aSections->every(
                        fn ($sa) => $bSections->every(
                            fn ($sb) => $sa->timeStart < $sb->timeEnd && $sb->timeStart < $sa->timeEnd
                        )
                    );

                    if ($alwaysOverlap) {
                        $sa = $aSections->first();
                        $sb = $bSections->first();

                        $conflicts[$quarter][] = [
                            'first' => $a->courseNumber,
                            'second' => $b->courseNumber,
                            'start' => max($sa->timeStart, $sb->timeStart),
                            'end' => min($sa->timeEnd, $sb->timeEnd),
                        ];
                    }
                }
            }
        }

        // Courses this student completed, newest first
        $history = History::with('courseDetails', 'termDetails')
            ->where('student', $user->id)
            ->orderByDesc('id')
            ->get()
            ->filter(fn($record) => $record->courseDetails)
            ->map(function ($record) {
                $course = $record->courseDetails;

                return (object) [
                    'history_id' => $record->id,
                    'course_id' => $course->id,
                    'letterGrade' => $record->letterGrade,
                    'gpa' => $record->gpa,
                    'completed' => $record->termDetails
                        ? ucfirst($record->termDetails->quarter).' '.$record->termDetails->year
                        : 'Not specified',
                    'courseNumber' => $course->courseNumber,
                    'name' => $course->name,
                    'credits' => $course->credits,
                ];
            })
            ->values();

        // Required courses completed with a passing grade (2.0 or better)
        $passedCourseIds = $history->where('gpa', '>=', 2.0)->pluck('course_id')->unique()->all();

        // Each required course: met, in progress, or not started
        $plannedIds = $planned->pluck('course_id')->all();

        $progress = $requirements->map(function ($course) use ($passedCourseIds, $plannedIds) {
            if (in_array($course->id, $passedCourseIds)) {
                $course->status = 'met';
            } elseif (in_array($course->id, $plannedIds)) {
                $course->status = 'in_progress';
            } else {
                $course->status = 'not_started';
            }

            return $course;
        });

        // Credits completed toward the program, out of its total
        $requiredCredits = $requirements->sum('credits');
        $completedCredits = $progress->where('status', 'met')->sum('credits');
        $creditPercent = $requiredCredits > 0 ? round($completedCredits / $requiredCredits * 100) : 0;
        // Get this student's enrolled courses.
        $enrolled = Enroll::with(['term', 'courseDetails'])
            ->where('student', $user->id)
            ->orderBy('id')
            ->get();

        // Attach available terms and classroom schedules to each enrolled course.
        foreach ($enrolled as $enrollment) {
            if ($enrollment->term) {
                $enrollment->term->setAttribute(
                    'quarterYear',
                    ucfirst($enrollment->term->quarter) . ' ' . $enrollment->term->year
                );
            }

            $enrollment->setAttribute(
                'availableTerms',
                $terms->get($enrollment->course, collect())
            );

            $enrollment->setAttribute(
                'classroomSchedules',
                $sections->get($enrollment->courseDetails->id, collect())
            );
        }

        return view('student.dashboard', [
            'user' => $user,
            'programs' => $programs,
            'catalog' => $catalog,
            'requirements' => $requirements,
            'prerequisites' => $prerequisites,
            'terms' => $terms,
            'planned' => $planned,
            'plannedTermIds' => $planned->pluck('term_id')->all(),
            'plannedCourseIds' => $planned->pluck('course_id')->all(),
            'programMap' => $programMap,
            'sections' => $sections,
            'conflicts' => $conflicts,
            'history' => $history,
            'gradeOptions' => array_keys(self::GRADE_POINTS),
            'progress' => $progress,
            'requiredCredits' => $requiredCredits,
            'completedCredits' => $completedCredits,
            'creditPercent' => $creditPercent,
            'passedCourseIds' => $passedCourseIds,
            'enrolled' => $enrolled,
        ]);
    }

    /**
     * Save the degree program the student picked.
     */
    public function selectProgram(Request $request): RedirectResponse
    {
        // Submitted or approved plan cannot be cleared
        $map = ProgramMap::where('student', $request->user()->id)->first();

        if ($map && ! $map->isEditable()) {
            return $this->toTop()
                ->withErrors(['plan' => 'Your program map is under review or approved and can\'t be changed.']);
        }

        $data = $request->validate([
            'program' => ['required', 'string', 'exists:programs,name'],
        ]);

        $user = $request->user();

        $selectedProgram = Program::where('name', $data['program'])->firstOrFail();

        // a different program means the old plan no longer applies
        if ($user->program !== null && $user->program !== $selectedProgram->id) {
            Plan::where('student', $user->id)->delete();

            // The plan was cleared
            ProgramMap::where('student', $user->id)->update([
                'status' => 'draft',
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);
        }

        $user->program = $selectedProgram->id;
        $user->save();

        return $this->toTop()->with('status', 'Degree program saved.');
    }

    /**
     * Clear the student's chosen program and program map so they can start over.
     */
    public function clearProgram(Request $request): RedirectResponse
    {
        // Submitted or approved plan cannot be cleared
        $map = ProgramMap::where('student', $request->user()->id)->first();

        if ($map && ! $map->isEditable()) {
            return $this->toTop()
                ->withErrors(['plan' => 'Your program map is under review or approved and can\'t be changed.']);
        }

        $user = $request->user();
        $user->program = null;
        $user->save();

        // the old plan belongs to the old program, so start it over too
        DB::table('plans')->where('student', $user->id)->delete();

        // The plan was cleared
        ProgramMap::where('student', $user->id)->update([
            'status' => 'draft',
            'reviewed_by' => null,
            'reviewed_at' => null,
        ]);

        return $this->toTop()->with('status', 'Degree program and program map cleared.');
    }

    /**
     * Add a course (a term it is offered) to the student's program map.
     */
    public function addToPlan(Request $request): RedirectResponse
    {
        // A submitted or approved program map can't be changed
        $map = ProgramMap::where('student', $request->user()->id)->first();

        if ($map && ! $map->isEditable()) {
            return $this->toTop()
                ->withErrors(['plan' => 'Your program map is under review or approved and can\'t be changed.']);
        }

        $data = $request->validate([
            'term' => ['required', 'integer', 'exists:term_courses,id'],
        ]);

        $user = $request->user();

        $offering = Term_Course::with('courseDetails', 'termDetails')
            ->findOrFail($data['term']);

        $courseId = $offering->course;

        // only courses from the student's own program can be planned
        $inProgram = $user->program 
            ? Program::find($user->program)?->courses()
                ->where('courses.id', $courseId)
                ->exists()
            : false;

        if (! $inProgram) {
            return $this->toTop()
                ->withErrors(['term' => 'That class is not part of your degree program.']);
        }

        // A course already passed doesn't need planning
        if ($this->passedCourseIds($user->id)->contains($courseId)) {
            return $this->toTop()
                ->withErrors(['term' => 'You already completed that course.']);
        }

        // A course can only be on the plan once; use Move to change its quarter
        $alreadyPlanned = Plan::where('student', $user->id)
            ->whereHas('term', fn ($query) => $query->where('course', $courseId))
            ->exists();

        if ($alreadyPlanned) {
            return $this->toTop()
                ->withErrors(['term' => 'That course is already on your program map. Use Move to change its quarter.']);
        }

        // every prerequisite has to be on the student's program map first (or already passed)
        $missing = $this->missingPrerequisites($user->id, $courseId);

        if ($missing->isNotEmpty()) {
            return $this->toTop()
                ->withErrors(['term' => 'Add '.$missing->join(', ').' to your program map first.']);
        }

        // Planned prerequisites must be in an earlier quarter
        $newQuarter = strtolower($offering->termDetails->quarter) . $offering->termDetails->year;

        $prereqQuarters = Plan::where('student', $user->id)
            ->whereHas('term.courseDetails.requiredBy', fn($query) => $query->where('courses.id', $courseId))
            ->with('term.termDetails')
            ->get()
            ->map(
                fn($plan) =>
                    strtolower($plan->term->termDetails->quarter) . $plan->term->termDetails->year
            );

        foreach ($prereqQuarters as $prereqQuarter) {
            if (Quarter::order($prereqQuarter) >= Quarter::order($newQuarter)) {
                return $this->toTop()
                    ->withErrors(['term' => 'Pick a quarter after '.$prereqQuarter.', when its prerequisite is planned.']);
            }
        }

        Plan::firstOrCreate([
            'student' => $user->id,
            'class' => $offering->id,
        ]);

        return $this->toTop()->with('status', 'Added to your program map.');
    }

    /**
     * Remove a course from the student's program map.
     */
    public function removeFromPlan(Request $request, Plan $plan): RedirectResponse
    {
        // A submitted or approved program map can't be changed
        $map = ProgramMap::where('student', $request->user()->id)->first();

        if ($map && ! $map->isEditable()) {
            return $this->toTop()
                ->withErrors(['plan' => 'Your program map is under review or approved and can\'t be changed.']);
        }

        // a student can never change another student's program map
        abort_if((int) $plan->student !== $request->user()->id, 403);

        $courseId = Term_Course::whereKey($plan->class)->value('course');

        // If the student already passed it, planned courses that need it are still covered
        $alreadyPassed = $this->passedCourseIds($plan->student)->contains($courseId);

        if (! $alreadyPassed) {
            // a class that is still on the map may need this one as a prerequisite
            $dependents = Plan::with(['term.courseDetails'])
                ->where('student', $plan->student)
                ->get()
                ->filter(function ($planned) use ($courseId) {
                    return Course_Prerequisite::where('course', $planned->term->course)
                        ->where('prereq', $courseId)
                        ->exists();
                })
                ->map(fn($planned) => $planned->term->courseDetails->courseNumber);

            if ($dependents->isNotEmpty()) {
                return $this->toTop()
                    ->withErrors(['plan' => 'Remove '.$dependents->unique()->join(', ').' first, it needs this class.']);
            }
        }

        $plan->delete();

        return $this->toTop()->with('status', 'Removed from your program map.');
    }

    /**
     * Move a course in the student's program map to a different quarter.
     */
    public function movePlan(Request $request, Plan $plan): RedirectResponse
    {
        // A submitted or approved program map can't be changed
        $map = ProgramMap::where('student', $request->user()->id)->first();

        if ($map && ! $map->isEditable()) {
            return $this->toTop()
                ->withErrors(['plan' => 'Your program map is under review or approved and can\'t be changed.']);
        }

        // A student can only move courses in their own program map
        abort_if((int) $plan->student !== $request->user()->id, 403);

        $data = $request->validate([
            'term' => ['required', 'integer', 'exists:term_courses,id'],
        ]);

        // The new quarter must be an offering of the same course
        $currentCourse = Term_Course::whereKey($plan->class)->value('course');
        $newCourse = Term_Course::whereKey($data['term'])->value('course');

        if ($currentCourse !== $newCourse) {
            return $this->toTop()
                ->withErrors(['term' => 'You can only move a course to another quarter it is offered.']);
        }

        $newQuarter = Term_Course::whereKey($data['term'])
            ->with('termDetails')
            ->first()
            ?->termDetails?->quarter . ' ' . Term_Course::whereKey($data['term'])
                ->with('termDetails')
                ->first()
                ?->termDetails?->year;
        $studentId = $request->user()->id;

        // This course's planned prerequisites must still come before its new quarter
        $prereqQuarters = DB::table('plans')
            ->join('term_courses', 'plans.class', '=', 'term_courses.id')
            ->join('terms', 'term_courses.term', '=', 'terms.id')
            ->join('course_prerequisites', 'course_prerequisites.prereq', '=', 'term_courses.course')
            ->where('plans.student', $studentId)
            ->where('course_prerequisites.course', $currentCourse)
            ->selectRaw("terms.quarter || ' ' || terms.year as quarterYear")
            ->pluck('quarterYear');

        foreach ($prereqQuarters as $prereqQuarter) {
            if (Quarter::order($prereqQuarter) >= Quarter::order($newQuarter)) {
                return $this->toTop()
                    ->withErrors(['term' => 'Pick a quarter after '.$prereqQuarter.', when its prerequisite is planned.']);
            }
        }

        // Courses that need this one must still come after its new quarter, unless it's already passed
        if (! $this->passedCourseIds($studentId)->contains($currentCourse)) {
            $dependentQuarters = DB::table('plans')
                ->join('term_courses', 'plans.class', '=', 'term_courses.id')
                ->join('terms', 'term_courses.term', '=', 'terms.id')
                ->join('course_prerequisites', 'course_prerequisites.course', '=', 'term_courses.course')
                ->where('plans.student', $studentId)
                ->where('course_prerequisites.prereq', $currentCourse)
                ->selectRaw("terms.quarter || ' ' || terms.year as quarterYear")
                ->pluck('quarterYear');

            foreach ($dependentQuarters as $dependentQuarter) {
                if (Quarter::order($newQuarter) >= Quarter::order($dependentQuarter)) {
                    return $this->toTop()
                        ->withErrors(['term' => 'Pick a quarter before '.$dependentQuarter.', when a course that needs this one is planned.']);
                }
            }
        }

        $plan->update(['class' => $data['term']]);

        return $this->toTop()->with('status', 'Course moved.');
    }

    /**
     * Record a course the student completed, with a letter grade or a percentage.
     */
    public function storeHistory(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'course' => ['required', 'integer', 'exists:courses,id'],
            'letterGrade' => ['nullable', 'required_without:percentage', 'in:'.implode(',', array_keys(self::GRADE_POINTS))],
            'percentage' => ['nullable', 'required_without:letterGrade', 'numeric', 'min:0', 'max:100'],
            'season' => ['required', 'in:Fall,Winter,Spring,Summer'],
            'year' => ['required', 'integer', 'min:2000', 'max:'.now()->year],
        ], [
            'letterGrade.required_without' => 'Enter a letter grade or a percentage.',
            'percentage.required_without' => 'Enter a letter grade or a percentage.',
        ]);

        // A percentage is turned into a letter; otherwise use the letter picked
        $letter = isset($data['percentage'])
            ? $this->letterFromPercentage((float) $data['percentage'])
            : $data['letterGrade'];

        // Same format as terms, e.g. "Fall 2025"
        $completed = $data['season'].' '.$data['year'];

        $term = Term::firstOrCreate([
            'quarter' => $data['season'],
            'year' => $data['year']
        ]);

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
            'letterGrade' => $letter,
            'gpa' => self::GRADE_POINTS[$letter],
            'term' => $term->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->toTop()->with('status', 'Completed course recorded.');
    }

    /**
     * Remove a completed course the student recorded.
     */
    public function destroyHistory(Request $request, int $history): RedirectResponse
    {
        $deleted = DB::table('histories')
            ->where('id', $history)
            ->where('student', $request->user()->id)
            ->delete();

        abort_if($deleted === 0, 404);

        return $this->toTop()->with('status', 'Completed course removed.');
    }

    /* {{ Marquis }} */
    // Submit program map to advisor
    public function submitPlan(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Can't submit an empty plan
        if (! DB::table('plans')->where('student', $user->id)->exists()) {
            return $this->toTop()
                ->withErrors(['plan' => 'Add courses to your program map before submitting.']);
        }

        // The student's map, created as a draft the first time
        $map = ProgramMap::firstOrCreate(['student' => $user->id]);

        // Only drafts, or plans sent back, can be submitted
        if (! $map->isEditable()) {
            return $this->toTop()
                ->withErrors(['plan' => 'Your program map is already submitted or approved.']);
        }

        $map->update(['status' => 'submitted']);

        return $this->toTop()->with('status', 'Program map submitted to your advisor.');
    }

    /**
     * Course numbers of prerequisites the student has not put on their program map yet.
     */
    private function missingPrerequisites(int $studentId, int $courseId)
    {
        $plannedCourseIds = Plan::where('student', $studentId)
            ->with('term')
            ->get()
            ->pluck('term.course')
            ->filter();

        // Planned or passed both count as covered
        $coveredCourseIds = $plannedCourseIds->merge($this->passedCourseIds($studentId))->unique();

        return Course::findOrFail($courseId)
            ->prerequisiteCourses()
            ->whereNotIn('courses.id', $coveredCourseIds)
            ->orderBy('courseNumber')
            ->pluck('courseNumber');
    }

    /**
     * Courses the student completed with a passing grade (2.0 or better).
     */
    private function passedCourseIds(int $studentId)
    {
        return DB::table('histories')
            ->where('student', $studentId)
            ->where('gpa', '>=', 2.0)
            ->pluck('course');
    }

    /**
     * Turn a percentage into a letter grade, e.g. 92 => "A-".
     */
    private function letterFromPercentage(float $percentage): string
    {
        foreach (self::PERCENT_TO_LETTER as $minimum => $letter) {
            if ($percentage >= $minimum) {
                return $letter;
            }
        }

        return 'F';
    }

    /**
     * Send the student back to the top of their plan page after an action.
     */
    private function toTop(): RedirectResponse
    {
        return redirect(route('student.dashboard').'#student-top');
    }

    /**
     * Enroll the logged-in student in a course for a selected term.
     */
    public function enroll(Request $request, Classroom $classroom): RedirectResponse
    {
        $course = $classroom->courseDetails;

        abort_if(! $course, 404);

        // Validate the selected term.
        $data = $request->validate([
            'term' => ['required', 'integer', 'exists:term_courses,id'],
        ]);

        // Make sure the selected term belongs to this classroom's course.
        $term = Term_Course::with('termDetails')
            ->where('id', $data['term'])
            ->where('course', $course->id)
            ->first();

        if (! $term) {
            return redirect()->back()->with(
                'error',
                'The selected term is not available for this course.'
            );
        }

        // Prevent duplicate enrollment in the same course.
        $existingEnrollment = Enroll::where('student', $request->user()->id)
            ->where('course', $course->id)
            ->first();

        if ($existingEnrollment) {
            return redirect()
                ->route('class-details', ['classroom' => $classroom->id])
                ->with('error', 'You are already enrolled in this course.');
        }

        // Check for overlapping classroom schedules.
        // Check for overlapping classroom schedules in the same quarter.
        $studentId = $request->user()->id;

        // Get the quarter/year of the term the student selected.
        $selectedQuarter = ucfirst($term->termDetails->quarter) . ' ' . $term->termDetails->year;

        // Find courses the student is already enrolled in for that same quarter/year.
        $season = strtolower(explode(' ', $selectedQuarter)[0]);
        $year = (int) explode(' ', $selectedQuarter)[1];

        $enrolledCourses = Enroll::join('terms', 'enrolls.term_id', '=', 'terms.id')
            ->where('enrolls.student', $studentId)
            ->where('terms.quarter', $season)
            ->where('terms.year', $year)
            ->pluck('enrolls.course');

        // Get their existing classroom schedules for that quarter.
        $season = strtolower(explode(' ', $selectedQuarter)[0]);

        $existingClassrooms = Classroom::whereIn('course', $enrolledCourses)
            ->where($season, true)
            ->get();

        foreach ($existingClassrooms as $existingClass) {
            if (
                $classroom->timeStart &&
                $classroom->timeEnd &&
                $existingClass->timeStart &&
                $existingClass->timeEnd &&
                $classroom->timeStart < $existingClass->timeEnd &&
                $classroom->timeEnd > $existingClass->timeStart
            ) {
                return redirect()->back()->with(
                    'error',
                    'You cannot enroll in this class because it overlaps with another class in your schedule for '.$selectedQuarter.'.'
                );
            }
        }

        // Save the course and selected term.
        Enroll::create([
            'student' => $request->user()->id,
            'course' => $course->id,
            'term_id' => $term->termDetails->id,
        ]);

        // Automatically update the student's program map.
        $studentId = $request->user()->id;

        $programMap = ProgramMap::where('student', $studentId)->first();

        // Only update the program map if it is still editable.
        if (! $programMap || $programMap->isEditable()) {

            // Find this course's existing program map entry, if one exists.
            $existingPlan = Plan::where('student', $studentId)
                ->whereIn(
                    'class',
                    Term::where('course', $course->id)->select('id')
                )
                ->first();

            if ($existingPlan) {
                // Move the existing course to the selected term.
                $existingPlan->update([
                    'class' => $term->id,
                ]);
            } else {
                // Add the course to the program map.
                Plan::create([
                    'student' => $studentId,
                    'class' => $term->id,
                ]);
            }
        }

        return redirect()
            ->route('class-details', ['classroom' => $classroom->id])
            ->with('success', 'Successfully enrolled in '.$course->courseNumber.' for '.$selectedQuarter.'.');
    }
}
