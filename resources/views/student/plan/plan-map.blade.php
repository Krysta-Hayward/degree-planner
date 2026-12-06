<!-- My Program Map -->
<section>
    <h2>My Program Map</h2>

    @php
        $quarterOrder = function ($quarter) {
            $seasons = ['winter' => 1, 'spring' => 2, 'summer' => 3, 'fall' => 4];
            preg_match('/^([a-z]+)(\d{4})$/i', $quarter, $parts);

            return $parts ? ((int) $parts[2]) * 10 + ($seasons[strtolower($parts[1])] ?? 0) : 0;
        };

        $plannedByQuarter = $planned
            ->groupBy('quarterYear')
            ->sortBy(fn($courses, $quarter) => $quarterOrder($quarter));
    @endphp

    @forelse ($plannedByQuarter as $quarter => $courses)
        <div class="quarter-block">
            <h3>{{ $quarter }} · {{ $courses->sum('credits') }} credits</h3>

            <table>
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Title</th>
                        <th>Credits</th>
                        <th>Current Selected Term</th>
                        @unless ($locked)
                            <th></th>
                        @endunless
                    </tr>
                </thead>
                <tbody>
                    @foreach ($courses as $item)
                        <tr>
                            <td data-label="Course">{{ $item->courseNumber }}</td>
                            <td data-label="Title">{{ $item->name }}</td>
                            <td data-label="Credits">{{ $item->credits }}</td>
                            <td>{{ $item->quarterYear }}</td>
                            @unless ($locked)
                                <td data-label="Action">
                                    @php
                                        $otherTerms = $terms->get($item->course_id, collect())
                                            ->where('id', '!=', $item->term_id);
                                    @endphp

                                    <div class="plan-actions">
                                        @if ($otherTerms->isNotEmpty())
                                            <form method="POST" action="{{ route('student.plan.move', $item->plan_id) }}"
                                                class="plan-actions__move">
                                                @csrf
                                                @method('PATCH')
                                                <select name="term" aria-label="Move {{ $item->courseNumber }} to quarter">
                                                    @foreach ($otherTerms as $term)
                                                        <option value="{{ $term->id }}">{{ $term->quarterYear }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="button-links">Move</button>
                                            </form>
                                        @endif

                                        <form method="POST" action="{{ route('student.plan.remove', $item->plan_id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="button-links">Remove</button>
                                        </form>
                                    </div>
                                </td>
                            @endunless
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <!-- Advisor Comments -->
            @if ($programMap)
                @foreach ($programMap->comments->where('quarter', $quarter) as $comment)
                    <div class="plan-comment">
                        <p>
                            <strong>{{ $comment->author->name }}</strong> ·
                            {{ $comment->created_at->format('M j, Y g:i A') }}
                        </p>
                        <p>{{ $comment->body }}</p>
                    </div>
                @endforeach
            @endif
        </div>
    @empty
        <p>Your program map is empty. Add courses from the list above.</p>
    @endforelse

    <p>Total planned credits: <strong>{{ $planned->sum('credits') }}</strong></p>

    @include('student.plan.plan-review')
</section>