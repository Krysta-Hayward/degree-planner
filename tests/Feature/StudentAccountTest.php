<?php

use App\Models\Course;
use App\Models\Course_Prerequisite;
use App\Models\Plan;
use App\Models\Program;
use App\Models\Term;
use App\Models\Term_Course;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;

// tests use the real sqlite file, so every test rolls back
uses(DatabaseTransactions::class);

function makeUser(string $role, string $email, ?string $program = null): User
{
    $programId = $program
        ? Program::firstOrCreate(['name' => $program])->id
        : null;
        
    $user = new User([
        'name' => ucfirst($role).' Test',
        'email' => $email,
        'password' => Hash::make('password'),
        'role' => $role,
        'program' => $programId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $user->save();

    return $user;
}

function makeCourse(string $number, string $name = 'Test Course'): int
{
    return Course::create([
        'courseNumber' => $number,
        'name' => $name,
        'credits' => 5,
        'created_at' => now(),
        'updated_at' => now(),
    ])->id;
}

function makeTerm(int $course, string $quarter = 'Fall 2026'): int
{
    [$quarterName, $year] = explode(' ', $quarter);

    $term = Term::create([
        'quarter' => $quarterName,
        'year' => (int) $year,
    ]);

    $termCourse = Term_Course::create([
        'term' => $term->id,
        'course' => $course,
    ]);

    return $termCourse->id;
}

function makeProgram(string $name, int $course): void
{
    $program = Program::firstOrCreate([
        'name' => $name,
    ]);

    $program->courses()->syncWithoutDetaching([
        $course => ['requirement_group' => 'Core'],
    ]);
}

test('guests are sent to login', function () {
    $this->get('/student')->assertRedirect('/login');
});

test('admins cannot open the student page', function () {
    $this->actingAs(makeUser('admin', 'admin-test@example.com'))
        ->get('/student')
        ->assertForbidden();
});

test('a student logging in lands on their degree plan', function () {
    makeUser('student', 'student-test@example.com');

    $this->post('/login', ['email' => 'student-test@example.com', 'password' => 'password'])
        ->assertRedirect(route('student.dashboard'));
});

test('a student with no program is asked to pick one', function () {
    $this->actingAs(makeUser('student', 'student-test@example.com'))
        ->get('/student')
        ->assertOk()
        ->assertSee('You have not picked a program yet.');
});

test('a student can pick a program', function () {
    $course = makeCourse('TEST 101');
    makeProgram('Test Program', $course);
    $student = makeUser('student', 'student-test@example.com');

    $this->actingAs($student)
        ->post('/student/program', ['program' => 'Test Program'])
        ->assertRedirect(route('student.dashboard').'#student-top');

    expect($student->fresh()->program)->toBe(Program::where('name', 'Test Program')->value('id'));
});

test('an unknown program is rejected', function () {
    $this->actingAs(makeUser('student', 'student-test@example.com'))
        ->post('/student/program', ['program' => 'Nope'])
        ->assertSessionHasErrors('program');
});

test('the dashboard shows required courses and prerequisites', function () {
    $intro = makeCourse('TEST 101', 'Intro Testing');
    $next = makeCourse('TEST 201', 'Advanced Testing');
    makeTerm($next);
    makeProgram('Test Program', $intro);
    makeProgram('Test Program', $next);
    Course_Prerequisite::create([
        'course' => $next,
        'prereq' => $intro,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs(makeUser('student', 'student-test@example.com', 'Test Program'))
        ->get('/student')
        ->assertOk()
        ->assertSee('Advanced Testing')
        ->assertSee('TEST 101')
        ->assertSee('Fall 2026');
});

test('a student can add a class to their program map', function () {
    $course = makeCourse('TEST 101');
    $term = makeTerm($course);
    makeProgram('Test Program', $course);
    $student = makeUser('student', 'student-test@example.com', 'Test Program');

    $this->actingAs($student)->post('/student/plan', ['term' => $term])->assertRedirect();
    // adding twice must not duplicate
    $this->actingAs($student)->post('/student/plan', ['term' => $term])->assertRedirect();

    expect(Plan::where('student', $student->id)->where('class', $term)->count())->toBe(1);
});

test('a class outside the student program cannot be added', function () {
    $mine = makeCourse('TEST 101');
    $other = makeCourse('OTHR 101');
    makeProgram('Test Program', $mine);
    $term = makeTerm($other);
    $student = makeUser('student', 'student-test@example.com', 'Test Program');

    $this->actingAs($student)->post('/student/plan', ['term' => $term])->assertSessionHasErrors('term');

    expect(Plan::where('student', $student->id)->count())->toBe(0);
});

test('a student can remove a class from their program map', function () {
    $course = makeCourse('TEST 101');
    $term = makeTerm($course);
    makeProgram('Test Program', $course);
    $student = makeUser('student', 'student-test@example.com', 'Test Program');
    $plan = Plan::create([
        'student' => $student->id,
        'class' => $term,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($student)->delete("/student/plan/{$plan->id}")->assertRedirect();

    expect(Plan::where('id', $plan->id)->exists())->toBeFalse();
});

test('a student cannot remove another student plan', function () {
    $course = makeCourse('TEST 101');
    $term = makeTerm($course);
    $owner = makeUser('student', 'owner-test@example.com', 'Test Program');
    $intruder = makeUser('student', 'intruder-test@example.com', 'Test Program');
    $plan = Plan::create([
        'student' => $owner->id,
        'class' => $term,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($intruder)->delete("/student/plan/{$plan->id}")->assertForbidden();

    expect(Plan::where('id', $plan->id)->exists())->toBeTrue();
});

test('a student with no program still sees the course catalog', function () {
    makeCourse('CATA 101', 'Catalog Course');

    $this->actingAs(makeUser('student', 'student-test@example.com'))
        ->get('/student?page=' . (int) ceil(
            (Course::where('courseNumber', '<=', 'CATA 101')->count()) / 10
        ))
        ->assertOk()
        ->assertSee('Catalog Course');
});

test('a student cannot see another student program map', function () {
    $course = makeCourse('SECR 101', 'Secret Course');
    $term = makeTerm($course, 'Winter 2099');
    $owner = makeUser('student', 'owner-test@example.com', 'Test Program');
    $viewer = makeUser('student', 'viewer-test@example.com', 'Test Program');
    Plan::create([
        'student' => $owner->id,
        'class' => $term,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // the term only appears in the catalog's "Terms Offered", never in a plan row with a Remove button
    $this->actingAs($viewer)
        ->get('/student')
        ->assertOk()
        ->assertSee('Your program map is empty');
});

test('a student can clear their program and program map', function () {
    $course = makeCourse('TEST 101');
    $term = makeTerm($course);
    $student = makeUser('student', 'student-test@example.com', 'Test Program');
    Plan::create([
        'student' => $student->id,
        'class' => $term,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($student)
        ->delete('/student/program')
        ->assertRedirect(route('student.dashboard').'#student-top');

    expect($student->fresh()->program)->toBeNull();
    expect(Plan::where('student', $student->id)->count())->toBe(0);
});

test('a class cannot be added until its prerequisite is on the program map', function () {
    $intro = makeCourse('PREQ 101', 'Intro Course');
    $next = makeCourse('PREQ 201', 'Next Course');
    $introTerm = makeTerm($intro);
    $nextTerm = makeTerm($next, 'Winter 2027');
    makeProgram('Test Program', $intro);
    makeProgram('Test Program', $next);
    Course_Prerequisite::create([
        'course' => $next,
        'prereq' => $intro,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $student = makeUser('student', 'student-test@example.com', 'Test Program');

    // blocked while the prerequisite is missing
    $this->actingAs($student)->post('/student/plan', ['term' => $nextTerm])->assertSessionHasErrors('term');
    expect(Plan::where('student', $student->id)->count())->toBe(0);

    // allowed once the prerequisite is planned
    $this->actingAs($student)->post('/student/plan', ['term' => $introTerm]);
    $this->actingAs($student)->post('/student/plan', ['term' => $nextTerm])->assertSessionHasNoErrors();
    expect(Plan::where('student', $student->id)->count())->toBe(2);
});

test('a prerequisite cannot be removed while a class that needs it is planned', function () {
    $intro = makeCourse('PREQ 101', 'Intro Course');
    $next = makeCourse('PREQ 201', 'Next Course');
    $introTerm = makeTerm($intro);
    $nextTerm = makeTerm($next);
    makeProgram('Test Program', $intro);
    makeProgram('Test Program', $next);
    Course_Prerequisite::create([
        'course' => $next,
        'prereq' => $intro,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $student = makeUser('student', 'student-test@example.com', 'Test Program');
    $introPlan = Plan::create([
        'student' => $student->id,
        'class' => $introTerm,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    Plan::create([
        'student' => $student->id,
        'class' => $nextTerm,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($student)->delete("/student/plan/{$introPlan->id}")->assertSessionHasErrors('plan');

    expect(Plan::where('id', $introPlan->id)->exists())->toBeTrue();
});

test('choosing a different program clears the program map but the same program keeps it', function () {
    $course = makeCourse('TEST 101');
    $other = makeCourse('OTHR 101');
    $term = makeTerm($course);
    makeProgram('Test Program', $course);
    makeProgram('Other Program', $other);
    $student = makeUser('student', 'student-test@example.com', 'Test Program');
    Plan::create([
        'student' => $student->id,
        'class' => $term,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // saving the same program again keeps the map
    $this->actingAs($student)->post('/student/program', ['program' => 'Test Program']);
    expect(Plan::where('student', $student->id)->count())->toBe(1);

    // switching programs starts the map over
    $this->actingAs($student)->post('/student/program', ['program' => 'Other Program']);
    expect(Plan::where('student', $student->id)->count())->toBe(0);
});

test('a student can move a planned class to another quarter it is offered', function () {
    $course = makeCourse('MOVE 101');
    $fall = makeTerm($course, 'Fall 2026');
    $spring = makeTerm($course, 'Spring 2027');
    makeProgram('Test Program', $course);
    $student = makeUser('student', 'student-test@example.com', 'Test Program');
    $plan = Plan::create([
        'student' => $student->id,
        'class' => $fall,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($student)
        ->patch("/student/plan/{$plan->id}", ['term' => $spring])
        ->assertSessionHasNoErrors();

    expect($plan->fresh()->class)->toBe($spring);
});

test('a prerequisite cannot be moved to or after the quarter of a class that needs it', function () {
    $intro = makeCourse('PREQ 101', 'Intro Course');
    $next = makeCourse('PREQ 201', 'Next Course');
    $introFall = makeTerm($intro, 'Fall 2026');
    $introSpring = makeTerm($intro, 'Spring 2027');
    $nextWinter = makeTerm($next, 'Winter 2027');
    makeProgram('Test Program', $intro);
    makeProgram('Test Program', $next);
    Course_Prerequisite::create([
        'course' => $next,
        'prereq' => $intro,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $student = makeUser('student', 'student-test@example.com', 'Test Program');

    $this->actingAs($student)->post('/student/plan', ['term' => $introFall]);
    $this->actingAs($student)->post('/student/plan', ['term' => $nextWinter]);
    $introPlan = Plan::where('student', $student->id)->where('class', $introFall)->first();

    $this->actingAs($student)
        ->patch("/student/plan/{$introPlan->id}", ['term' => $introSpring])
        ->assertSessionHasErrors('term');

    expect($introPlan->fresh()->class)->toBe($introFall);
});
