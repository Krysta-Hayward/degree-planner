<!-- Credits completed: progress bar with the percentage -->
<div class="planner-stat planner-stat--credits">
    <p class="planner-stat__label">Credits completed</p>
    <p class="planner-stat__value">{{ $completedCredits }} <span>of {{ $requiredCredits }}</span></p>

    <div class="planner-meter">
        <div class="planner-meter__track" role="progressbar" aria-valuenow="{{ $creditPercent }}" aria-valuemin="0" aria-valuemax="100" aria-label="Credits completed">
            <div class="planner-meter__fill" style="width: {{ $creditPercent }}%"></div>
        </div>
        <strong class="planner-meter__percent">{{ $creditPercent }}%</strong>
    </div>
</div>

<!-- Requirements: met, in progress, not started -->
<div class="planner-stat">
    <p class="planner-stat__label">Requirements</p>
    <p class="planner-stat__value">{{ $progress->where('status', 'met')->count() }} met</p>
    <p class="planner-stat__note">
        {{ $progress->where('status', 'in_progress')->count() }} in progress ·
        {{ $progress->where('status', 'not_started')->count() }} not started
    </p>
</div>