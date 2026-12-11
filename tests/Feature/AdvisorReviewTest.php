<?php

use App\Models\ProgramMap;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

// tests use the real sqlite file, so every test rolls back
uses(DatabaseTransactions::class);

// Uses makeUser() from StudentAccountTest.php

// Assign a student to an advisor (advisor_students table)
function assignAdvisor(int $advisorId, int $studentId): void
{
    DB::table('advisor_students')->insert([
        'advisor' => $advisorId,
        'student' => $studentId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

// A student's program map with a given status
function makeMap(int $studentId, string $status = 'submitted'): ProgramMap
{
    return ProgramMap::create([
        'student' => $studentId,
        'status' => $status,
    ]);
}

test('an advisor can approve a submitted map of their own student', function () {
    $advisor = makeUser('advisor', 'review-advisor@example.com');
    $student = makeUser('student', 'review-student@example.com');
    assignAdvisor($advisor->id, $student->id);
    $map = makeMap($student->id, 'submitted');

    $this->actingAs($advisor)
        ->post("/advisor/plans/{$map->id}/approve")
        ->assertRedirect();

    expect($map->fresh()->status)->toBe('approved');
});

test('an advisor can request changes on a submitted map of their own student', function () {
    $advisor = makeUser('advisor', 'changes-advisor@example.com');
    $student = makeUser('student', 'changes-student@example.com');
    assignAdvisor($advisor->id, $student->id);
    $map = makeMap($student->id, 'submitted');

    $this->actingAs($advisor)
        ->post("/advisor/plans/{$map->id}/request-changes")
        ->assertRedirect();

    expect($map->fresh()->status)->toBe('changes_requested');
});

test('an advisor can comment on their own student map', function () {
    $advisor = makeUser('advisor', 'comment-advisor@example.com');
    $student = makeUser('student', 'comment-student@example.com');
    assignAdvisor($advisor->id, $student->id);
    $map = makeMap($student->id, 'submitted');

    $this->actingAs($advisor)
        ->post("/advisor/plans/{$map->id}/comments", ['body' => 'Move CIS 111 to winter.'])
        ->assertRedirect();

    expect(DB::table('plan_comments')
        ->where('program_map', $map->id)
        ->where('user_id', $advisor->id)
        ->where('body', 'Move CIS 111 to winter.')
        ->exists())->toBeTrue();
});

test('an advisor cannot approve another advisor student map', function () {
    $advisor = makeUser('advisor', 'own-advisor@example.com');
    $otherAdvisor = makeUser('advisor', 'other-advisor@example.com');
    $student = makeUser('student', 'not-theirs-student@example.com');
    assignAdvisor($advisor->id, $student->id);
    $map = makeMap($student->id, 'submitted');

    $this->actingAs($otherAdvisor)
        ->post("/advisor/plans/{$map->id}/approve")
        ->assertForbidden();

    expect($map->fresh()->status)->toBe('submitted');
});

test('an advisor cannot comment on another advisor student map', function () {
    $advisor = makeUser('advisor', 'own-comment-advisor@example.com');
    $otherAdvisor = makeUser('advisor', 'other-comment-advisor@example.com');
    $student = makeUser('student', 'not-theirs-comment-student@example.com');
    assignAdvisor($advisor->id, $student->id);
    $map = makeMap($student->id, 'submitted');

    $this->actingAs($otherAdvisor)
        ->post("/advisor/plans/{$map->id}/comments", ['body' => 'Should not save.'])
        ->assertForbidden();

    expect(DB::table('plan_comments')->where('program_map', $map->id)->exists())->toBeFalse();
});

test('an advisor cannot approve a map that is still a draft', function () {
    $advisor = makeUser('advisor', 'draft-advisor@example.com');
    $student = makeUser('student', 'draft-student@example.com');
    assignAdvisor($advisor->id, $student->id);
    $map = makeMap($student->id, 'draft');

    $this->actingAs($advisor)
        ->post("/advisor/plans/{$map->id}/approve")
        ->assertForbidden();

    expect($map->fresh()->status)->toBe('draft');
});
