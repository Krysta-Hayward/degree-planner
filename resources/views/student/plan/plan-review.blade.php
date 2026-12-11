<!-- Planned: courses, quarters, credits -->
<div class="planner-stat">
    <p class="planner-stat__label">Planned</p>
    <p class="planner-stat__value">{{ $planned->count() }} {{ Str::plural('course', $planned->count()) }}</p>
    <p class="planner-stat__note">
        {{ $planned->pluck('quarterYear')->unique()->count() }} {{ Str::plural('quarter', $planned->pluck('quarterYear')->unique()->count()) }} ·
        {{ $planned->sum('credits') }} credits
    </p>
</div>

<!-- Advisor Review: status -->
@php
    $statusBadge = [
        'draft' => ['Draft', 'neutral'],
        'submitted' => ['Submitted', 'info'],
        'changes_requested' => ['Changes requested', 'warn'],
        'approved' => ['Approved', 'ok'],
    ][$status] ?? ['Draft', 'neutral'];

    $hasConflicts = collect($conflicts ?? [])->flatten(1)->isNotEmpty();
@endphp

<div class="planner-stat">
    <p class="planner-stat__label">Advisor review</p>
    <p class="planner-stat__badge">
        <span class="planner-badge planner-badge--{{ $statusBadge[1] }}">{{ $statusBadge[0] }}</span>
    </p>
    <p class="planner-stat__note">
        @if ($status === 'submitted')
            Waiting for your advisor to review it.
        @elseif ($status === 'approved')
            By {{ $programMap->reviewer?->name ?? 'your advisor' }} on {{ $programMap->reviewed_at?->format('M j, Y') }}
        @elseif ($status === 'changes_requested')
            Update your plan, then submit it again.
        @elseif ($hasConflicts)
            Fix the time conflicts, then submit.
        @else
            Submit when your plan is ready.
        @endif
    </p>
</div>