<!-- All Courses -->
@unless ($user->program)
    <section>
        <h2>All Courses</h2>

        <!-- Schedule conflicts -->
        @foreach (($conflicts ?? []) as $quarterConflicts)
            @foreach ($quarterConflicts as $conflict)
                <p class="plan-status plan-status--missing">
                    ⚠ {{ $conflict['first'] }} and {{ $conflict['second'] }} may meet at the same time
                    ({{ \App\Support\ClassTime::range($conflict['start'], $conflict['end']) }}).
                    Check the days when you register.
                </p>
            @endforeach
        @endforeach

        {{ $catalog->links() }}
        <table>
            <thead>
                <tr>
                    <th>Course</th>
                    <th>Title</th>
                    <th>Credits</th>
                    <th>Prerequisites</th>
                    <th>Offered</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($catalog as $course)
                    <tr>
                        <td data-label="Course">{{ $course->courseNumber }}</td>
                        <td data-label="Title">{{ $course->name }}</td>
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
            </tbody>
        </table>
    </section>
@endunless