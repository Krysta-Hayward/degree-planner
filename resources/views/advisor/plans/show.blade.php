@extends('layouts.admin-advisor-dashboards')

@section('heading', 'Review Program Map')

@section('dashboard')
        <h2>{{ $programMap->owner->name }}</h2>
        <p>Status: {{ ucfirst(str_replace('_', ' ', $programMap->status)) }}</p>
        <p>Program: {{ $programName ?? 'Not Selected'}}</p>

    <!-- Planned Courses -->
        <h3>Planned Courses</h3>
        @if ($coursesByQuarter->isEmpty())
        <p>This student hasn't planned any courses yet.</p>
        @else
            @foreach ($coursesByQuarter as $quarter => $courses)
                @php
                    $quarterComments = $programMap->comments->where('quarter', $termIds[$quarter]);
                    $isOpen = (string) session('openPanel') === (string) $termIds[$quarter]
                        || ($errors->has('body') && (string) old('quarter') === (string) $termIds[$quarter]);
                @endphp

                 <details class="review-panel" id="panel-{{ $termIds[$quarter] }}" @if ($isOpen) open @endif>
                    <summary>
                        <span class="review-panel__title">{{ $quarter }}</span>
                        <span class="badge">{{ $courses->count() }} {{ Str::plural('course', $courses->count()) }}</span>
                        <span class="badge">{{ $courses->sum('credits') }} credits</span>
                        @if ($quarterComments->isNotEmpty())
                            <span class="badge badge--warn">{{ $quarterComments->count() }} {{ Str::plural('comment', $quarterComments->count()) }}</span>
                        @endif
                    </summary>

                    <div class="review-panel__body">
                        <x-table :headers="['Course', 'Name', 'Credits']">
                                @foreach ($courses as $course)
                                    <tr>
                                        <td>{{ $course->courseNumber }}</td>
                                        <td>{{ $course->name }}</td>
                                        <td>{{ $course->credits }}</td>
                                    </tr>
                                @endforeach
                        </x-table>

                        <!-- Comments about this quarter -->
                        @foreach ($quarterComments as $comment)
                            <div class="plan-comment">
                                <p><strong>{{ $comment->author->name }}</strong> · {{ $comment->created_at->format('M j, Y g:i A') }}</p>
                                <p>{{ $comment->body }}</p>
                            </div>
                        @endforeach

                        <!-- Comment box for this quarter -->
                        @can('comment', $programMap)
                            <form method="POST" action="{{ route('advisor.plans.comments.store', $programMap) }}" class="review-panel__comment">
                                @csrf
                                <input type="hidden" name="quarter" value="{{ $termIds[$quarter] }}">
                                <label for="body-{{ $termIds[$quarter] }}">Comment on {{ $quarter }}</label>
                                <div class="review-panel__comment-row">
                                    <textarea name="body" id="body-{{ $termIds[$quarter] }}" rows="2"></textarea>
                                    <button type="submit">Post comment</button>
                                </div>
                            </form>
                        @endcan
                    </div>
                </details>
            @endforeach
        @endif


        <!-- Program Requirements-->
        <h3>Review</h3>
        <details class="review-panel">
            <summary>
                <span class="review-panel__title">Program requirements</span>
                @if ($programName && $requirements->isNotEmpty())
                    <span class="badge">{{ $requirements->whereNotNull('plannedIn')->count() }} of {{ $requirements->count() }} planned</span>
                @endif
            </summary>

            <div class="review-panel__body">
                @if (!$programName)
                    <p>This student hasn't selected a program yet.</p>
                @elseif ($requirements->isEmpty())
                    <p>No requirements found for {{ $programName }}.</p>
                @else
                    <p>{{ $requirements->whereNotNull('plannedIn')->count() }} of {{ $requirements->count() }} required courses planned</p>

                    <x-table :headers="['Course', 'Name', 'Credits', 'Planned']">
                            @foreach ($requirements as $course)
                                <tr>
                                    <td>{{ $course->courseNumber }}</td>
                                    <td>{{ $course->name }}</td>
                                    <td>{{ $course->credits }}</td>
                                    <td>
                                        @if ($course->plannedIn)
                                            <x-plan-status type="ok">{{ $course->plannedIn }}</x-plan-status>
                                        @else
                                            <x-plan-status type="missing">Not planned</x-plan-status>
                                        @endif
                                    </td>
                                </tr>
                             @endforeach
                    </x-table>
                @endif
            </div>
        </details>

    <!-- Program Prerequisites-->
        @php
            $missingPrereqs = $prerequisites->whereNull('prereqPlannedIn')->count();
        @endphp
        <details class="review-panel">
            <summary>
                <span class="review-panel__title">Prerequisites</span>
                @if ($missingPrereqs > 0)
                    <span class="badge badge--missing">{{ $missingPrereqs }} missing</span>
                @endif
            </summary>

            <div class="review-panel__body">
                @if ($prerequisites->isEmpty())
                    <p>None of the planned courses have prerequisites.</p>
                @else
                    <x-table :headers="['Course', 'Requires', 'Prerequisite']">
                            @foreach ($prerequisites as $row)
                                <tr>
                                    <td>{{ $row->course_number }}</td>
                                    <td>{{ $row->prereq_number }}</td>
                                    <td>
                                        @if ($row->prereqPlannedIn)
                                            <x-plan-status type="ok">Planned in {{ $row->prereqPlannedIn }}</x-plan-status>
                                        @else
                                            <x-plan-status type="missing">Missing from plan</x-plan-status>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </x-table>
                @endif
            </div>
        </details>

    <!--Comments-->
        <details class="review-panel" id="panel-general" @if (session('openPanel') === 'general' || ($errors->has('body') && ! old('quarter'))) open @endif>
            <summary>
                <span class="review-panel__title">General comments</span>
                <span class="badge">{{ $programMap->comments->whereNull('quarter')->count() }}</span>
            </summary>

            <div class="review-panel__body">
                @forelse ($programMap->comments->whereNull('quarter') as $comment)
                    <div class="plan-comment">
                        <p><strong>{{ $comment->author->name }}</strong> · {{ $comment->created_at->format('M j, Y g:i A') }}</p>
                        <p>{{ $comment->body }}</p>
                    </div>
                @empty
                    <p>No general comments.</p>
                @endforelse

                @can('comment', $programMap)
                    <form method="POST" action="{{ route('advisor.plans.comments.store', $programMap) }}" class="review-panel__comment">
                        @csrf
                        <label for="body">Add a comment about the whole plan</label>
                        <div class="review-panel__comment-row">
                            <textarea name="body" id="body" rows="3">{{ old('body') }}</textarea>
                            <button type="submit">Post comment</button>
                        </div>

                        <x-alert-messages field="body" />
                    </form>
                @endcan
            </div>
        </details>

        <x-alert-messages />

        @can('review', $programMap)
            <div class="review-actions">
                <!-- Approve button -->
                <form method="POST" action="{{ route('advisor.plans.approve', $programMap) }}">
                    @csrf
                    <button type="submit" class="button-links-primary">Approve</button>
                </form>

                <!-- Request Change button -->
                <form method="POST" action="{{ route('advisor.plans.changes', $programMap) }}">
                    @csrf
                    <button type="submit" class="button-links">Request changes</button>
                </form>
            </div>
        @endcan

        <a href="{{ route('advisor.plans.index') }}" class="button-links">Back to plan reviews</a>
@endsection