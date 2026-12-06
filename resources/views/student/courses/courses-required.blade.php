<!-- Required Courses -->
@if ($user->program)
    <section>
        <h2>Required Courses</h2>

        @php
            $remaining = $requirements->reject(fn ($course) => in_array($course->id, $coveredCourseIds));
        @endphp

        <p>
            {{ $requirements->count() - $remaining->count() }} of
            {{ $requirements->count() }} required courses planned
        </p>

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
                @forelse ($remaining as $course)
                    <tr>
                        <td data-label="Course">{{ $course->courseNumber }}</td>
                        <td data-label="Title">{{ $course->name }}</td>
                        <td data-label="Credits">{{ $course->credits }}</td>
                        <td data-label="Prerequisites">
                            @forelse ($prerequisites->get($course->id, collect()) as $prereq)
                                @if (in_array($prereq->prereq_id, $coveredCourseIds))
                                    <span class="plan-status plan-status--ok">{{ $prereq->courseNumber }}</span>
                                @else
                                    <span class="plan-status plan-status--missing">{{ $prereq->courseNumber }}</span>
                                @endif
                            @empty
                                None
                            @endforelse
                        </td>
                        <td data-label="Offered">
                            @php
                                $courseTerms = $terms->get($course->id, collect());

                                $missing = $prerequisites->get($course->id, collect())
                                ->reject(fn ($prereq) => in_array($prereq->prereq_id, $coveredCourseIds))
                                ->pluck('courseNumber');
                            @endphp

                            @if ($courseTerms->isEmpty())
                                Not scheduled yet
                            @elseif ($locked)
                                {{ $courseTerms->pluck('quarterYear')->join(', ') }}
                            @else
                                <form method="POST" action="{{ route('student.plan.add') }}" class="plan-actions__move">
                                    @csrf
                                    <select name="term" aria-label="Quarter for {{ $course->courseNumber }}">
                                        @foreach ($courseTerms as $term)
                                            <option value="{{ $term->id }}">{{ $term->quarterYear }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="button-links">Add</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            @if ($requirements->isEmpty())
                                No courses are listed for this program yet.
                            @else
                                All required courses are on your program map.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endif