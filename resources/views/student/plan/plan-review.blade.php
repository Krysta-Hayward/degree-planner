<!-- Advisor Review -->
<div class="plan-review-box">
    <h3>Advisor review</h3>

    @if ($status === 'submitted')
        <p><x-plan-status type="ok">Submitted</x-plan-status> Waiting for your advisor to review it.</p>
    @elseif ($status === 'approved')
        <p>
            <x-plan-status type="ok">Approved</x-plan-status>
            by {{ $programMap->reviewer?->name ?? 'your advisor' }}
            on {{ $programMap->reviewed_at?->format('M j, Y') }}
        </p>
    @elseif ($status === 'changes_requested')
        <p>
            <x-plan-status type="missing">Changes requested</x-plan-status>
            Update your plan, then submit it again.
        </p>
    @else
        <p>Draft. Submit your program map when you're ready for your advisor to review it.</p>
    @endif

    @if (!$locked && $planned->isNotEmpty())
        <form method="POST" action="{{ route('student.plan.submit') }}">
            @csrf
            <button type="submit" class="button-links">Submit for review</button>
        </form>
    @endif

    <!-- Advisor Comments -->
    @if ($programMap && $programMap->comments->whereNull('quarter')->isNotEmpty())
        <details class="comments-panel" open>
            <summary>
                Advisor comments ({{ $programMap->comments->whereNull('quarter')->count() }})
            </summary>

            @foreach ($programMap->comments->whereNull('quarter') as $comment)
                <div class="plan-comment">
                    <p>
                        <strong>{{ $comment->author->name }}</strong> ·
                        {{ $comment->created_at->format('M j, Y g:i A') }}
                    </p>
                    <p>{{ $comment->body }}</p>
                </div>
            @endforeach
        </details>
    @endif
</div>