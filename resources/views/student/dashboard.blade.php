@extends('layouts.app')

@section('title', 'My Degree Plan - Degree Planner')

@section('content')

    <div class="student-page planner" id="student-top">
        @php
            $status = $programMap?->status ?? 'draft';
            $locked = in_array($status, ['submitted', 'approved']);

            $plannedQuarterOf = $planned->pluck('quarterYear', 'course_id');
            $coveredCourseIds = array_merge($plannedCourseIds, $passedCourseIds);

            // Open the Completed tab when the completed-course form came back with errors
            $startTab = old('season') ? 'completed' : 'map';
        @endphp

        <!-- Page title -->
        <div class="planner__header">
            <div>
                <h1>My Degree Plan</h1>
                @if ($user->program)
                    <p class="planner__subtitle">
                        {{ \App\Models\Program::find($user->program)?->name ?? 'Not selected' }}

                        @unless ($locked)
                            ·
                            <form method="POST" action="{{ route('student.program.clear') }}" class="inline-form">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="planner__link-button"
                                    data-confirm="Changing your program will remove every course from your program map. Continue?"
                                    data-confirm-title="Change Program" data-confirm-button="Change Program">
                                    Change program
                                </button>
                            </form>
                        @endunless
                    </p>
                @else
                    <p class="planner__subtitle">Welcome, {{ $user->name }}.</p>
                @endif
            </div>

            <!-- Submit for review -->
            @if ($user->program && ! $locked && $planned->isNotEmpty())
                <form method="POST" action="{{ route('student.plan.submit') }}">
                    @csrf
                    <button type="submit" class="button-links-primary planner__submit">Submit for review</button>
                </form>
            @endif
        </div>

        <x-alert-messages />

        @if (! $user->program)
            <!-- No program yet: pick one and browse the catalog -->
            @include('student.program.program-select')
            @include('student.courses.courses-catalog')
            @include('student.enroll.enroll-list')
        @else
            <!-- Summary cards: credits, requirements, planned, advisor review -->
            <div class="planner-stats">
                @include('student.progress.progress-summary')
                @include('student.plan.plan-review')
            </div>

            <!-- General advisor comments -->
            @if ($programMap && $programMap->comments->whereNull('quarter')->isNotEmpty())
                <div class="planner-comments">
                    <h2>Advisor comments</h2>
                    @foreach ($programMap->comments->whereNull('quarter') as $comment)
                        <div class="planner-note planner-note--warn">
                            <strong>{{ $comment->author->name }}</strong> · {{ $comment->created_at->format('M j, Y') }}
                            <p>{{ $comment->body }}</p>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- Tabs -->
            <div class="planner-tabs" data-start-tab="{{ $startTab }}" data-force-tab="{{ old('season') ? 'true' : 'false' }}">
                <div class="planner-tabs__list" role="tablist" aria-label="Plan sections">
                    <button type="button" role="tab" id="tab-map" aria-controls="panel-map" data-tab="map">Program map</button>
                    <button type="button" role="tab" id="tab-required" aria-controls="panel-required" data-tab="required">Required courses</button>
                    <button type="button" role="tab" id="tab-completed" aria-controls="panel-completed" data-tab="completed">Completed</button>
                    <button type="button" role="tab" id="tab-enrolled" aria-controls="panel-enrolled" data-tab="enrolled">Enrolled</button>
                </div>

                <!-- Program map -->
                <div class="planner-tabs__panel" role="tabpanel" id="panel-map" aria-labelledby="tab-map" @if ($startTab !== 'map') hidden @endif>
                    @include('student.plan.plan-map')
                </div>

                <!-- Required courses -->
                <div class="planner-tabs__panel" role="tabpanel" id="panel-required" aria-labelledby="tab-required" hidden>
                    @include('student.courses.courses-required')
                </div>

                <!-- Completed courses -->
                <div class="planner-tabs__panel" role="tabpanel" id="panel-completed" aria-labelledby="tab-completed" @if ($startTab !== 'completed') hidden @endif>
                    @include('student.histories.histories-index')
                </div>

                <!-- Enrolled courses -->
                <div class="planner-tabs__panel" role="tabpanel" id="panel-enrolled" aria-labelledby="tab-enrolled" hidden>
                    @include('student.enroll.enroll-list')
                </div>
            </div>
        @endif

        <script>
            // Start at the top after saving, adding or removing.
            if ('scrollRestoration' in history) {
                history.scrollRestoration = 'manual';
            }
            window.scrollTo(0, 0);

            // Tabs: remember the open tab so it stays open after a form is sent
            (function () {
                const tabsBox = document.querySelector('.planner-tabs');
                if (!tabsBox) return;

                const tabs = Array.from(tabsBox.querySelectorAll('[role="tab"]'));
                const names = tabs.map(tab => tab.dataset.tab);

                function showTab(name, focus) {
                    tabs.forEach(tab => {
                        const isOpen = tab.dataset.tab === name;
                        tab.setAttribute('aria-selected', isOpen ? 'true' : 'false');
                        tab.tabIndex = isOpen ? 0 : -1;
                        document.getElementById('panel-' + tab.dataset.tab).hidden = !isOpen;
                        if (isOpen && focus) tab.focus();
                    });
                    try { sessionStorage.setItem('plannerTab', name); } catch (e) {}
                }

                // Which tab to start on
                let saved = null;
                try { saved = sessionStorage.getItem('plannerTab'); } catch (e) {}
                const start = tabsBox.dataset.forceTab === 'true' || !names.includes(saved)
                    ? tabsBox.dataset.startTab
                    : saved;
                showTab(start, false);

                // Click a tab
                tabs.forEach(tab => tab.addEventListener('click', () => showTab(tab.dataset.tab, false)));

                // Arrow keys move between tabs
                tabsBox.querySelector('[role="tablist"]').addEventListener('keydown', event => {
                    const current = names.indexOf(document.activeElement.dataset.tab);
                    if (current === -1) return;
                    if (event.key === 'ArrowRight') showTab(names[(current + 1) % names.length], true);
                    if (event.key === 'ArrowLeft') showTab(names[(current - 1 + names.length) % names.length], true);
                });

                // Links and buttons elsewhere that open a tab, e.g. "Add a course"
                document.querySelectorAll('[data-open-tab]').forEach(link => {
                    link.addEventListener('click', event => {
                        event.preventDefault();
                        showTab(link.dataset.openTab, true);
                    });
                });
            })();
        </script>
    </div>
@endsection