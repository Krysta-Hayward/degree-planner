<!-- My Program Map -->
<section>
    <h2 id="my-program-map">My Program Map</h2>

    @php
      $plannedByQuarter = $planned
                            ->groupBy('quarterYear')
                            ->sortBy(fn($_, $quarter) => \App\Support\Quarter::order($quarter));
    @endphp

    @forelse ($plannedByQuarter as $quarter => $courses)
        <div class="quarter-block">
            <h3>{{ $quarter }} · {{ $courses->sum('credits') }} credits</h3>

            <x-table :headers="$locked ? ['Course', 'Title', 'Credits', 'Current Selected Term'] : ['Course', 'Title', 'Credits', 'Current Selected Term', 'Action']">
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
            </x-table>

            <!-- Advisor Comments -->
            @if ($programMap)
                @php
                  $termId = \App\Models\Term_Course::find($courses->first()->term_id)?->term;
                  $quarterComments = $programMap?->comments->where('quarter', $termId) ?? collect();
                @endphp
                @foreach ($quarterComments as $comment)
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
    <hr class="divider" />
</section>