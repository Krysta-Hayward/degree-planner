<!-- Degree Progress: credits and each requirement's status -->
@if ($user->program)
    <section>
        <h2>Degree Progress</h2>

        <!-- Credits completed vs required -->
        <p>
            <strong>{{ $completedCredits }}</strong> of {{ $requiredCredits }} credits completed
            ({{ $creditPercent }}%)
        </p>

        <div class="progress-bar" role="progressbar" aria-valuenow="{{ $creditPercent }}" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-bar__fill" style="width: {{ $creditPercent }}%"></div>
        </div>

        <!-- Each requirement -->
        <p>
            {{ $progress->where('status', 'met')->count() }} met ·
            {{ $progress->where('status', 'in_progress')->count() }} in progress ·
            {{ $progress->where('status', 'not_started')->count() }} not started
        </p>

        <table>
            <thead>
                <tr>
                    <th>Course</th>
                    <th>Title</th>
                    <th>Credits</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($progress as $course)
                    <tr>
                        <td data-label="Course">{{ $course->courseNumber }}</td>
                        <td data-label="Title">{{ $course->name }}</td>
                        <td data-label="Credits">{{ $course->credits }}</td>
                        <td data-label="Status">
                            @if ($course->status === 'met')
                                <span class="plan-status plan-status--ok">Met</span>
                            @elseif ($course->status === 'in_progress')
                                <span class="plan-status plan-status--progress">In progress</span>
                            @else
                                <span class="plan-status">Not started</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endif