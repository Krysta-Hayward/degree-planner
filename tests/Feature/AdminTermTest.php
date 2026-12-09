<?php

use App\Models\Course;
use App\Models\Term;
use App\Models\Term_Course;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;

uses(DatabaseTransactions::class);

function termTestUser(string $role): User
{
    $user = new User([
        'name' => ucfirst($role).' Term Test',
        'email' => $role.'-term-test@example.com',
        'password' => Hash::make('password'),
        'role' => $role,
    ]);

    $user->save();

    return $user;
}

function termTestCourse(string $number): int
{
    return Course::create([
        'courseNumber' => $number,
        'name' => $number.' Course',
        'credits' => 5,
        'created_at' => now(),
        'updated_at' => now(),
    ])->id;
}

function termTestCreateTerm(int $courseId, string $quarterYear = 'Fall 2026'): int
{
    [$quarter, $year] = explode(' ', $quarterYear);

    $term = Term::create([
        'quarter' => $quarter,
        'year' => (int) $year,
    ]);

    Term_Course::create([
        'term' => $term->id,
        'course' => $courseId,
    ]);

    return $term->id;
}

test('only admins can open the term forms', function (string $role) {
    $course = termTestCourse('TERM 101');

    $this->actingAs(termTestUser($role))
        ->get('/admin/terms/create')
        ->assertForbidden();

    $this->post('/admin/terms', [
        'quarterYear' => 'Fall 2026',
        'courses' => [$course],
    ])->assertForbidden();

    expect(Term::where('quarterYear', 'Fall 2026')->exists())
        ->toBeFalse();
})->with(['student', 'advisor']);

test('guests are sent to login from the term forms', function () {
    $this->get('/admin/terms/create')
        ->assertRedirect('/login');

    $this->get('/admin/terms')
        ->assertRedirect('/login');
});

test('an admin sees every course on the term create form', function () {
    termTestCourse('TERM 101');
    termTestCourse('TERM 102');

    $this->actingAs(termTestUser('admin'))
        ->get('/admin/terms/create')
        ->assertOk()
        ->assertSee('TERM 101')
        ->assertSee('TERM 102');
});

test('an admin can create a term', function () {
    $course = termTestCourse('TERM 101');

    $this->actingAs(termTestUser('admin'))
        ->post('/admin/terms', [
            'quarterYear' => 'Fall 2026',
            'courses' => [$course],
        ])
        ->assertRedirect('/admin/terms')
        ->assertSessionHas('success');

    $term = Term::where('quarter', 'Fall')
        ->where('year', 2026)
        ->first();

    expect($term)->not->toBeNull()
        ->and($term->courses()->where('course', $course)->exists())->toBeTrue();});

test('a term requires a quarter year and a course', function () {
    $this->actingAs(termTestUser('admin'))
        ->post('/admin/terms', [
            'quarterYear' => '',
            'courses' => [],
        ])
        ->assertSessionHasErrors(['quarterYear', 'courses']);
});

test('a term cannot use a course that does not exist', function () {
    $this->actingAs(termTestUser('admin'))
        ->post('/admin/terms', [
            'quarterYear' => 'Fall 2026',
            'courses' => [999999],
        ])
        ->assertSessionHasErrors('courses.0');
});

test('an admin can edit a term', function () {
    $course = termTestCourse('TERM 101');
    $newCourse = termTestCourse('TERM 102');
    $term = termTestCreateTerm($course, 'Fall 2026');

    $this->actingAs(termTestUser('admin'))
        ->get("/admin/terms/{$term}/edit")
        ->assertOk()
        ->assertSee('Fall 2026')
        ->assertSee('TERM 101');

    $this->put("/admin/terms/{$term}", [
        'quarterYear' => 'Winter 2027',
        'courses' => [$newCourse],
    ])
        ->assertRedirect('/admin/terms')
        ->assertSessionHas('success');

    $updatedTerm = Term::findOrFail($term);

    expect($updatedTerm->quarter)->toBe('Winter')
        ->and($updatedTerm->year)->toBe(2027)
        ->and($updatedTerm->courses()->where('course', $newCourse)->exists())->toBeTrue();
});

test('only admins can edit a term', function (string $role) {
    $course = termTestCourse('TERM 101');
    $term = termTestCreateTerm($course);

    $this->actingAs(termTestUser($role))
        ->put("/admin/terms/{$term}", [
            'quarterYear' => 'Changed Term',
            'courses' => [$course],
        ])
        ->assertForbidden();

    $unchangedTerm = Term::find($term);

    expect($unchangedTerm->quarter)->toBe('Fall')
        ->and($unchangedTerm->year)->toBe(2026);
        
})->with(['student', 'advisor']);

test('an admin can delete a term', function () {
    $course = termTestCourse('TERM 101');
    $term = termTestCreateTerm($course);

    $this->actingAs(termTestUser('admin'))
        ->delete("/admin/terms/{$term}")
        ->assertRedirect('/admin/terms')
        ->assertSessionHas('success');

    expect(Term::where('id', $term)->exists())
        ->toBeFalse();
});

test('the edit term form is filled in with the current quarter and year', function () {
    $course = termTestCourse('TERM 201');
    $term = termTestCreateTerm($course, 'Winter 2027');

    $this->actingAs(termTestUser('admin'))
        ->get("/admin/terms/{$term}/edit")
        ->assertOk()
        ->assertSee('Edit Winter 2027 Term')
        ->assertSee('value="Winter 2027"', false);
});
