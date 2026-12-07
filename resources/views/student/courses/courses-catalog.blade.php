<!-- All Courses -->
@unless ($user->program)
    <section>
        <h2>All Courses</h2>

        <!-- Schedule conflicts -->
        @foreach (($conflicts ?? []) as $quarterConflicts)
            @foreach ($quarterConflicts as $conflict)
                <x-plan-status type="missing" as="p">
                    ⚠ {{ $conflict['first'] }} and {{ $conflict['second'] }} may meet at the same time
                    ({{ \App\Support\ClassTime::range($conflict['start'], $conflict['end']) }}).
                    Check the days when you register.
                </x-plan-status>
            @endforeach
        @endforeach

        <x-pagination :items="$catalog" />
        <x-table :headers="['Course', 'Course Name', 'Credits', 'Prerequisites', 'Offered']">
                @forelse ($catalog as $course)
                    <tr>
                        <td data-label="Course">{{ $course->courseNumber }}</td>
                        <td data-label="Course Name">{{ $course->name }}</td>
                        <td data-label="Credits">{{ $course->credits }}</td>
                        <td data-label="Prerequisites">
                            @forelse ($prerequisites->get($course->id, collect()) as $prereq)
                                {{ $prereq->courseNumber }}@if (!$loop->last), @endif
                            @empty
                                None
                            @endforelse
                        </td>
                        <td data-label="Terms Offered">
                            @forelse ($terms->get($course->id, collect()) as $term)
                                {{ $term->quarterYear }}@if (!$loop->last), @endif
                            @empty
                                Not scheduled yet
                            @endforelse
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">No courses have been added yet.</td>
                    </tr>
                @endforelse
        </x-table>
        <hr class="divider" />
    </section>
@endunless