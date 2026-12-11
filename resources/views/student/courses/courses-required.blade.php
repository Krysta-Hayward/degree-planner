<!-- Required Courses: required courses not planned or passed yet -->
@php
    $remaining = $requirements->reject(fn ($course) => in_array($course->id, $coveredCourseIds));
@endphp

<section class="planner-section" id="required-courses" aria-label="Required courses">
    <p class="planner-muted">
        @if ($requirements->isEmpty())
            No courses are listed for this program yet.
        @else
            {{ $requirements->count() - $remaining->count() }} of {{ $requirements->count() }} required courses planned or completed
        @endif
    </p>

    @if ($requirements->isNotEmpty() && $remaining->isEmpty())
        <p class="planner-empty">All required courses are on your program map or completed.</p>
    @elseif ($remaining->isNotEmpty())
        <div class="planner-table-wrap">
            <table class="planner-table">
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Name</th>
                        <th>Credits</th>
                        <th>Prerequisites</th>
                        <th>Add to</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($remaining as $course)
                        @php
                            $courseTerms = $terms->get($course->id, collect());
                            $coursePrereqs = $prerequisites->get($course->id, collect());
                            $missing = $coursePrereqs
                                ->reject(fn ($prereq) => in_array($prereq->prereq_id, $coveredCourseIds))
                                ->pluck('courseNumber');
                        @endphp

                        <tr>
                            <td data-label="Course"><strong>{{ $course->courseNumber }}</strong></td>
                            <td data-label="Name">
                                {{ $course->name }}
                                <span class="planner-offered">
                                    @if ($courseTerms->isEmpty())
                                        Not scheduled yet
                                    @else
                                        Offered {{ $courseTerms->pluck('quarterYear')->join(', ') }}
                                    @endif
                                </span>
                            </td>
                            <td data-label="Credits">{{ $course->credits }}</td>
                            <td data-label="Prerequisites">
                                @forelse ($coursePrereqs as $prereq)
                                    @if (in_array($prereq->prereq_id, $coveredCourseIds))
                                        <span class="planner-badge planner-badge--ok">{{ $prereq->courseNumber }}</span>
                                    @else
                                        <span class="planner-badge planner-badge--danger">{{ $prereq->courseNumber }} missing</span>
                                    @endif
                                @empty
                                    None
                                @endforelse
                            </td>
                            <td data-label="Add to">
                                @if ($locked)
                                    <span class="planner-muted">Plan locked</span>
                                @elseif ($courseTerms->isEmpty())
                                    <span class="planner-muted">—</span>
                                @elseif ($missing->isNotEmpty())
                                    <span class="planner-muted">Add {{ $missing->join(', ') }} first</span>
                                @else
                                    <form method="POST" action="{{ route('student.plan.add') }}" class="planner-inline-form">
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
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <!-- Every requirement and its status, hidden until opened -->
    @if ($progress->isNotEmpty())
        <details class="planner-more">
            <summary>See every requirement and its status</summary>
            <ul class="planner-list">
                @foreach ($progress as $course)
                    <li>
                        <span><strong>{{ $course->courseNumber }}</strong> {{ $course->name }}</span>
                        @if ($course->status === 'met')
                            <span class="planner-badge planner-badge--ok">Met</span>
                        @elseif ($course->status === 'in_progress')
                            <span class="planner-badge planner-badge--info">In progress</span>
                        @else
                            <span class="planner-badge planner-badge--neutral">Not started</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </details>
    @endif
</section>