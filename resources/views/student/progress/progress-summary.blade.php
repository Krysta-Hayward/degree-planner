<!-- Degree Progress: credits and each requirement's status -->
@if ($user->program)
    <section>
        <h2>Degree Progress</h2>

        <!-- Credits completed vs required -->
        <p>
            <strong>{{ $completedCredits }}</strong> of {{ $requiredCredits }} credits completed
            ({{ $creditPercent }}%)
        </p>

        <div class="progress-bar" role="progressbar" aria-valuenow="{{ $creditPercent }}" aria-valuemin="0"
            aria-valuemax="100">
            <div class="progress-bar__fill" style="width: {{ $creditPercent }}%"></div>
        </div>

        <!-- Each requirement -->
        <p>
            {{ $progress->where('status', 'met')->count() }} met ·
            {{ $progress->where('status', 'in_progress')->count() }} in progress ·
            {{ $progress->where('status', 'not_started')->count() }} not started
        </p>

        <x-table :headers="['Course', 'Course Name', 'Credits', 'Status']">
                @foreach ($progress as $course)
                    <tr>
                        <td data-label="Course">{{ $course->courseNumber }}</td>
                        <td data-label="Course Name">{{ $course->name }}</td>
                        <td data-label="Credits">{{ $course->credits }}</td>
                        <td data-label="Status">
                            @if ($course->status === 'met')
                                <x-plan-status type="ok">Met</x-plan-status>
                            @elseif ($course->status === 'in_progress')
                                <x-plan-status type="progress">In progress</x-plan-status>
                            @else
                                <x-plan-status type="missing">Not started</x-plan-status>
                            @endif
                        </td>
                    </tr>
                @endforeach
        </x-table>
        <hr class="divider" />
    </section>
@endif