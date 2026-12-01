<?php

use App\Models\User;
use App\Models\Course;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(DatabaseTransactions::class);

function courseTestUser(string $role): User
{
    return User::create([
        'name' => ucfirst($role) . ' Course Test',
        'email' => $role. '-course-test@coursetest.com',
        'password' => Hash::make('password'),
        'role' => $role,
    ]);
}

function courseTestCreateCourse(
    string $number,
    string $name = 'Test Course',
    int $credits = 5
): int {
    return Course::create([
        'courseNumber' => $number,
        'name' => $name,
        'credits' => $credits,
    ])->id;
}

test('only admins can open the course forms', function (string $role) {
    $this->actingAs(courseTestUser($role))
        ->get('/admin/courses/create')
        ->assertForbidden();

    $this->post('/admin/courses', [
        'courseNumber' => 'TST 101',
        'name' => 'Test Course',
        'credits' => 5,
    ])->assertForbidden();

    expect(Course::where('courseNumber', 'TST 101')->exists())
        ->toBeFalse();
})->with(['student', 'advisor']);

test('guests are sent to login from the course forms', function () {
    $this->get('/admin/courses/create')
        ->assertRedirect('/login');

    $this->get('/admin/courses')
        ->assertRedirect('/login');
});

test('an admin can view the course list', function () {
    courseTestCreateCourse('TST 101', 'Introduction to Testing');

    $this->actingAs(courseTestUser('admin'))
        ->get('/admin/courses')
        ->assertOk()
        ->assertSee('Manage Courses')
        ->assertSee('Total courses:')
        ->assertSee('Create Course');
});

test('an admin can open the course create form', function () {
    $this->actingAs(courseTestUser('admin'))
        ->get('/admin/courses/create')
        ->assertOk();
});

test('an admin can create a course', function () {
    $this->actingAs(courseTestUser('admin'))
        ->post('/admin/courses', [
            'courseNumber' => 'TST 101',
            'name' => 'Introduction to Testing',
            'credits' => 5,
        ])
        ->assertRedirect('/admin/courses')
        ->assertSessionHas('success');

    $course = Course::where('courseNumber', 'TST 101')->first();

    expect($course)->not->toBeNull();
    expect($course->name)->toBe('Introduction to Testing');
    expect((int) $course->credits)->toBe(5);
});

test('a course requires a course number, name, and credits', function () {
    $this->actingAs(courseTestUser('admin'))
        ->post('/admin/courses', [
            'courseNumber' => '',
            'name' => '',
            'credits' => '',
        ])
        ->assertSessionHasErrors([
            'courseNumber',
            'name',
            'credits',
        ]);
});

test('a course number cannot be reused', function () {
    courseTestCreateCourse('TST 101');

    $this->actingAs(courseTestUser('admin'))
        ->post('/admin/courses', [
            'courseNumber' => 'TST 101',
            'name' => 'Duplicate Course',
            'credits' => 5,
        ])
        ->assertSessionHasErrors('courseNumber');
});

test('course credits cannot be negative', function () {
    $this->actingAs(courseTestUser('admin'))
        ->post('/admin/courses', [
            'courseNumber' => 'TST 101',
            'name' => 'Invalid Credits Course',
            'credits' => -5,
        ])
        ->assertSessionHasErrors('credits');
});

test('an admin can edit a course', function () {
    $course = courseTestCreateCourse(
        'TST 101',
        'Old Course Name',
        5
    );

    $this->actingAs(courseTestUser('admin'))
        ->get("/admin/courses/{$course}/edit")
        ->assertOk()
        ->assertSee('Old Course Name');

    $this->put("/admin/courses/{$course}", [
        'courseNumber' => 'TST 102',
        'name' => 'Updated Course Name',
        'credits' => 5,
    ])
        ->assertRedirect('/admin/courses')
        ->assertSessionHas('success');

    $updated = Course::where('id', $course)->first();

    expect($updated->courseNumber)->toBe('TST 102');
    expect($updated->name)->toBe('Updated Course Name');
    expect((int) $updated->credits)->toBe(5);
});

test('only admins can edit a course', function (string $role) {
    $course = courseTestCreateCourse('TST 101');

    $this->actingAs(courseTestUser($role))
        ->put("/admin/courses/{$course}", [
            'courseNumber' => 'HACK 101',
            'name' => 'Changed Course',
            'credits' => 5,
        ])
        ->assertForbidden();

    expect(Course::where('id', $course)->value('courseNumber'))
        ->toBe('TST 101');
})->with(['student', 'advisor']);

test('an admin can delete a course', function () {
    $course = courseTestCreateCourse('TST 101');

    $this->actingAs(courseTestUser('admin'))
        ->delete("/admin/courses/{$course}")
        ->assertRedirect('/admin/courses')
        ->assertSessionHas('success');

    expect(Course::where('id', $course)->exists())
        ->toBeFalse();
});
