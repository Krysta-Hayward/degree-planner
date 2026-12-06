<!-- Advisor Review -->
<div class="plan-review-box">
    <h3>Advisor review</h3>

    @if ($status === 'submitted')
        <p><span class="plan-status">Submitted</span> Waiting for your advisor to review it.</p>
    @elseif ($status === 'approved')
        <p>
            <span class="plan-status plan-status--ok">Approved</span>
            by {{ $programMap->reviewer?->name ?? 'your advisor' }}
            on {{ $programMap->reviewed_at?->format('M j, Y') }}
        </p>
    @elseif ($status === 'changes_requested')
        <p>
            <span class="plan-status plan-status--missing">Changes requested</span>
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