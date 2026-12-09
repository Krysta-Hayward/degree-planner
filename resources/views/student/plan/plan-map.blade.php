<!-- Program Map: one card per quarter, one row per course -->
<section class="planner-map" id="my-program-map" aria-label="My Program Map">
    @php
        $plannedByQuarter = $planned
            ->groupBy('quarterYear')
            ->sortBy(fn ($_, $quarter) => \App\Support\Quarter::order($quarter));
    @endphp

    @if ($plannedByQuarter->isEmpty())
        <div class="planner-empty">
            <p>Your program map is empty. Add courses from the <strong>Required courses</strong> tab.</p>
            @unless ($locked)
                <button type="button" class="button-links" data-open-tab="required">Add a course</button>
            @endunless
        </div>
    @else
        <div class="planner-quarters">
            @foreach ($plannedByQuarter as $quarter => $courses)
                @php
                    // Courses in this quarter whose class times always overlap
                    $quarterConflicts = $conflicts[$quarter] ?? [];
                    $conflictNumbers = collect($quarterConflicts)->flatMap(fn ($c) => [$c['first'], $c['second']])->all();

                    // Advisor comments on this quarter
                    $termId = \App\Models\Term_Course::find($courses->first()->term_id)?->term;
                    $quarterComments = $programMap?->comments->where('quarter', $termId) ?? collect();
                @endphp

                <section class="planner-quarter" aria-label="{{ $quarter }}">
                    <div class="planner-quarter__head">
                        <h3>{{ $quarter }}</h3>
                        <span>{{ $courses->sum('credits') }} credits</span>
                    </div>

                    <!-- Courses -->
                    <ul class="planner-quarter__list">
                        @foreach ($courses as $item)
                            @php
                                $hasConflict = in_array($item->courseNumber, $conflictNumbers);
                                $otherTerms = $terms->get($item->course_id, collect())->where('id', '!=', $item->term_id);
                                $itemPrereqs = $prerequisites->get($item->course_id, collect());
                            @endphp

                            <li>
                                <details class="planner-course {{ $hasConflict ? 'planner-course--conflict' : '' }}">
                                    <summary>
                                        <span>
                                            <strong>{{ $item->courseNumber }}</strong>
                                            <span class="planner-course__name">{{ $item->name }} · {{ $item->credits }} cr</span>
                                            @if ($hasConflict)
                                                <span class="planner-badge planner-badge--danger">Time conflict</span>
                                            @endif
                                        </span>
                                        <span class="planner-course__toggle">{{ $locked ? 'Details' : 'Move' }}</span>
                                    </summary>

                                    <div class="planner-course__body">
                                        <p>
                                            @if ($itemPrereqs->isEmpty())
                                                No prerequisites.
                                            @else
                                                Requires
                                                {{ $itemPrereqs->map(fn ($p) => $p->courseNumber.($plannedQuarterOf->get($p->prereq_id) ? ' ('.$plannedQuarterOf->get($p->prereq_id).')' : ''))->join(', ') }}
                                            @endif
                                        </p>

                                        @unless ($locked)
                                            <div class="planner-course__actions">
                                                @if ($otherTerms->isNotEmpty())
                                                    <form method="POST" action="{{ route('student.plan.move', $item->plan_id) }}" class="planner-inline-form">
                                                        @csrf
                                                        @method('PATCH')
                                                        <label for="move-{{ $item->plan_id }}">Move to</label>
                                                        <select id="move-{{ $item->plan_id }}" name="term">
                                                            @foreach ($otherTerms as $term)
                                                                <option value="{{ $term->id }}">{{ $term->quarterYear }}</option>
                                                            @endforeach
                                                        </select>
                                                        <button type="submit" class="button-links">Move</button>
                                                    </form>
                                                @else
                                                    <span class="planner-muted">Only offered in {{ $quarter }}.</span>
                                                @endif

                                                <form method="POST" action="{{ route('student.plan.remove', $item->plan_id) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="button-links planner-remove">Remove</button>
                                                </form>
                                            </div>
                                        @endunless
                                    </div>
                                </details>
                            </li>
                        @endforeach
                    </ul>

                    <!-- Schedule conflicts -->
                    @foreach ($quarterConflicts as $conflict)
                        <p class="planner-quarter__note planner-note--danger">
                            {{ $conflict['first'] }} and {{ $conflict['second'] }} may meet at the same time
                            ({{ \App\Support\ClassTime::range($conflict['start'], $conflict['end']) }}).
                        </p>
                    @endforeach

                    <!-- Advisor comments on this quarter -->
                    @foreach ($quarterComments as $comment)
                        <p class="planner-quarter__note planner-note--warn">
                            <strong>{{ $comment->author->name }}:</strong> {{ $comment->body }}
                        </p>
                    @endforeach
                </section>
            @endforeach

            <!-- Add another course -->
            @unless ($locked)
                <div class="planner-quarter planner-quarter--add">
                    <p>Need another course?</p>
                    <button type="button" class="button-links" data-open-tab="required">Add a course</button>
                </div>
            @endunless
        </div>
    @endif
</section>