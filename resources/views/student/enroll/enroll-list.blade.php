<!-- My Enrolled Courses -->
<section>
    <h2 id="my-enrolled-courses">My Enrolled Courses</h2>

    <x-table :headers="['Course', 'Course Name', 'Credits', 'Prerequisites', 'Term', 'Class Times']">
            @forelse ($enrolled as $enrollment)
                @php
        $course = $enrollment->courseDetails;
                @endphp

                @if ($course)
                    <tr>
                        <td>{{ $course->courseNumber }}</td>
                        <td>{{ $course->name }}</td>
                        <td>{{ $course->credits }}</td>

                        <td>
                            {{ $prerequisites->get($course->id, collect())->pluck('courseNumber')->join(', ') ?: 'None' }}
                        </td>

                        <td>
                            {{ $enrollment->term ? $enrollment->term->quarter.' '.$enrollment->term->year : 'Not specified' }}
                        </td>

                        <td>
                            @forelse ($sections->get($course->id, collect()) as $classroom)
                                @if ($classroom->timeStart && $classroom->timeEnd)
                                    <div>
                                        {{ \App\Support\ClassTime::range($classroom->timeStart, $classroom->timeEnd) }}
                                    </div>
                                @else
                                    <div>Not scheduled</div>
                                @endif
                            @empty
                                Not scheduled
                            @endforelse
                        </td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="6">You are not enrolled in any courses.</td>
                </tr>
            @endforelse
    </x-table>
</section>