<?php

use App\Models\Enroll;
use App\Models\Plan;
use App\Models\ProgramMap;
use App\Models\Term;
use App\Models\Term_Course;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

// tests use the real sqlite file, so every test rolls back
uses(DatabaseTransactions::class);

// Uses makeUser(), makeCourse(), makeTerm() and makeProgram() from StudentAccountTest.php

// A classroom for a course that meets in fall at the given hours
function makeFallClassroom(int $course, int $start, int $end): int
{
    return DB::table('classrooms')->insertGetId([
        'course' => $course,
        'teacher' => 'Test Teacher',
        'seats' => 30,
        'seatsOpen' => 30,
        'fall' => true,
        'winter' => false,
        'spring' => false,
        'summer' => false,
        'timeStart' => $start,
        'timeEnd' => $end,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

/* Locked program map */

test('a student cannot add a course to a submitted program map', function () {
    $course = makeCourse('LOCK 101', 'Locked Course');
    makeProgram('Lock Program', $course);
    $term = makeTerm($course, 'Fall 2027');
    $student = makeUser('student', 'lock-add@example.com', 'Lock Program');
    ProgramMap::create(['student' => $student->id, 'status' => 'submitted']);

    $this->actingAs($student)
        ->post('/student/plan', ['term' => $term])
        ->assertSessionHasErrors('plan');

    expect(Plan::where('student', $student->id)->exists())->toBeFalse();
});

test('a student cannot remove a course from a submitted program map', function () {
    $course = makeCourse('LOCK 102', 'Locked Course Two');
    makeProgram('Lock Program', $course);
    $term = makeTerm($course, 'Fall 2027');
    $student = makeUser('student', 'lock-remove@example.com', 'Lock Program');
    $plan = Plan::create(['student' => $student->id, 'class' => $term]);
    ProgramMap::create(['student' => $student->id, 'status' => 'submitted']);

    $this->actingAs($student)
        ->delete("/student/plan/{$plan->id}")
        ->assertSessionHasErrors('plan');

    expect(Plan::whereKey($plan->id)->exists())->toBeTrue();
});

test('a student cannot clear their program while the map is approved', function () {
    $course = makeCourse('LOCK 103', 'Locked Course Three');
    makeProgram('Lock Program', $course);
    $student = makeUser('student', 'lock-clear@example.com', 'Lock Program');
    ProgramMap::create(['student' => $student->id, 'status' => 'approved']);

    $this->actingAs($student)
        ->delete('/student/program')
        ->assertSessionHasErrors('plan');

    expect($student->fresh()->program)->not->toBeNull();
});

/* Completed courses */

test('a student can record a completed course with a letter grade', function () {
    $course = makeCourse('HIST 201', 'History Letter');
    makeProgram('History Program', $course);
    $student = makeUser('student', 'history-letter@example.com', 'History Program');

    $this->actingAs($student)
        ->post('/student/history', [
            'course' => $course,
            'letterGrade' => 'B+',
            'season' => 'Fall',
            'year' => 2025,
        ])
        ->assertSessionHasNoErrors();

    $row = DB::table('histories')->where('student', $student->id)->where('course', $course)->first();

    expect($row)->not->toBeNull();
    expect($row->letterGrade)->toBe('B+');
    expect((float) $row->gpa)->toBe(3.3);
    expect(Term::find($row->term)?->year)->toBe(2025);
});

test('a percentage is turned into a letter grade', function () {
    $course = makeCourse('HIST 202', 'History Percent');
    makeProgram('History Program', $course);
    $student = makeUser('student', 'history-percent@example.com', 'History Program');

    $this->actingAs($student)
        ->post('/student/history', [
            'course' => $course,
            'percentage' => 92,
            'season' => 'Spring',
            'year' => 2025,
        ])
        ->assertSessionHasNoErrors();

    $row = DB::table('histories')->where('student', $student->id)->where('course', $course)->first();

    expect($row->letterGrade)->toBe('A-');
    expect((float) $row->gpa)->toBe(3.7);
});

test('a student can remove their own completed course', function () {
    $course = makeCourse('HIST 203', 'History Remove');
    $student = makeUser('student', 'history-remove@example.com');
    $term = Term::firstOrCreate(['quarter' => 'Fall', 'year' => 2025]);

    $historyId = DB::table('histories')->insertGetId([
        'student' => $student->id,
        'course' => $course,
        'term' => $term->id,
        'letterGrade' => 'A',
        'gpa' => 4.0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($student)
        ->delete("/student/history/{$historyId}")
        ->assertSessionHasNoErrors();

    expect(DB::table('histories')->where('id', $historyId)->exists())->toBeFalse();
});

test('a student cannot remove another student completed course', function () {
    $course = makeCourse('HIST 204', 'History Other');
    $owner = makeUser('student', 'history-owner@example.com');
    $other = makeUser('student', 'history-other@example.com');
    $term = Term::firstOrCreate(['quarter' => 'Fall', 'year' => 2025]);

    $historyId = DB::table('histories')->insertGetId([
        'student' => $owner->id,
        'course' => $course,
        'term' => $term->id,
        'letterGrade' => 'A',
        'gpa' => 4.0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($other)
        ->delete("/student/history/{$historyId}")
        ->assertForbidden();

    expect(DB::table('histories')->where('id', $historyId)->exists())->toBeTrue();
});

/* Enrollment */

test('enrollment is rejected when the class overlaps one already taken that quarter', function () {
    $student = makeUser('student', 'enroll-overlap@example.com');
    $term = Term::create(['quarter' => 'Fall', 'year' => 2031]);

    // Already enrolled in course A, 9:00 to 11:00
    $courseA = makeCourse('ENR 101', 'Enroll A');
    makeFallClassroom($courseA, 9, 11);
    Term_Course::create(['term' => $term->id, 'course' => $courseA]);
    Enroll::create(['student' => $student->id, 'course' => $courseA, 'term_id' => $term->id]);

    // Course B meets 10:00 to 12:00 the same quarter
    $courseB = makeCourse('ENR 102', 'Enroll B');
    $classroomB = makeFallClassroom($courseB, 10, 12);
    $offeringB = Term_Course::create(['term' => $term->id, 'course' => $courseB]);

    $this->actingAs($student)
        ->post("/student/enroll/{$classroomB}", ['term' => $offeringB->id])
        ->assertSessionHas('error');

    expect(Enroll::where('student', $student->id)->where('course', $courseB)->exists())->toBeFalse();
});

test('enrollment succeeds for a class that does not overlap and adds it to the program map', function () {
    $student = makeUser('student', 'enroll-ok@example.com');
    $term = Term::create(['quarter' => 'Fall', 'year' => 2031]);

    // Already enrolled in course A, 9:00 to 11:00
    $courseA = makeCourse('ENR 201', 'Enroll C');
    makeFallClassroom($courseA, 9, 11);
    Term_Course::create(['term' => $term->id, 'course' => $courseA]);
    Enroll::create(['student' => $student->id, 'course' => $courseA, 'term_id' => $term->id]);

    // Course B meets 13:00 to 15:00, no overlap
    $courseB = makeCourse('ENR 202', 'Enroll D');
    $classroomB = makeFallClassroom($courseB, 13, 15);
    $offeringB = Term_Course::create(['term' => $term->id, 'course' => $courseB]);

    $this->actingAs($student)
        ->post("/student/enroll/{$classroomB}", ['term' => $offeringB->id])
        ->assertSessionHas('success');

    expect(Enroll::where('student', $student->id)->where('course', $courseB)->where('term_id', $term->id)->exists())->toBeTrue();
    expect(Plan::where('student', $student->id)->where('class', $offeringB->id)->exists())->toBeTrue();
});
