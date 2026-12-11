<!-- Completed Courses: record courses already taken, with a letter grade or a percentage -->
<section class="planner-section" id="history-course" aria-label="Completed courses">

    <!-- Record a completed course -->
    <form method="POST" action="{{ route('student.history.store') }}" class="planner-history-form">
        @csrf

        <div class="planner-field planner-field--wide">
            <label for="history-course-select">Course</label>
            <select id="history-course-select" name="course" required>
                <option value="">Select a course</option>
                @foreach ($requirements as $course)
                    <option value="{{ $course->id }}" @selected((string) old('course') === (string) $course->id)>
                        {{ $course->courseNumber }} · {{ $course->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Grade: a letter, or a percentage -->
        <div class="planner-field">
            <label for="history-grade">Letter grade</label>
            <select id="history-grade" name="letterGrade">
                <option value="">—</option>
                @foreach ($gradeOptions ?? \App\Support\GradeScale::letters() as $grade)
                    <option value="{{ $grade }}" @selected(old('letterGrade') === $grade)>{{ $grade }}</option>
                @endforeach
            </select>
        </div>

        <span class="planner-field__or">or</span>

        <div class="planner-field">
            <label for="history-percentage">Percentage</label>
            <div class="planner-percent">
                <input type="number" id="history-percentage" name="percentage" min="0" max="100" step="0.1"
                    placeholder="92" value="{{ old('percentage') }}">
                <span aria-hidden="true">%</span>
            </div>
        </div>

        <div class="planner-field">
            <label for="history-season">Quarter</label>
            <select id="history-season" name="season" required>
                @foreach (['Fall', 'Winter', 'Spring', 'Summer'] as $season)
                    <option value="{{ $season }}" @selected(old('season') === $season)>{{ $season }}</option>
                @endforeach
            </select>
        </div>

        <div class="planner-field">
            <label for="history-year">Year</label>
            <input type="number" id="history-year" name="year" min="2000" max="{{ now()->year }}"
                value="{{ old('year', now()->year) }}" required>
        </div>

        <button type="submit" class="button-links-primary">Record</button>
    </form>

    <p class="planner-muted planner-hint">
        Pick a letter grade or type a percentage. A percentage is changed to a letter when it's saved, e.g. 92% becomes A-.
    </p>

    <!-- Form errors -->
    @if ($errors->hasAny(['course', 'letterGrade', 'percentage', 'season', 'year']) && old('season'))
        <div class="planner-note planner-note--danger">
            @foreach (['course', 'letterGrade', 'percentage', 'season', 'year'] as $field)
                @error($field)
                    <p>{{ $message }}</p>
                @enderror
            @endforeach
        </div>
    @endif

    <!-- What the student has recorded -->
    @if ($history->isEmpty())
        <p class="planner-empty">No completed courses recorded yet.</p>
    @else
        <div class="planner-table-wrap">
            <table class="planner-table">
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Name</th>
                        <th>Credits</th>
                        <th>Grade</th>
                        <th>Completed</th>
                        <th><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($history as $row)
                        <tr>
                            <td data-label="Course"><strong>{{ $row->courseNumber }}</strong></td>
                            <td data-label="Name">{{ $row->name }}</td>
                            <td data-label="Credits">{{ $row->credits }}</td>
                            <td data-label="Grade">
                                <span class="planner-badge planner-badge--{{ $row->gpa >= 2.0 ? 'ok' : 'danger' }}">{{ $row->letterGrade }}</span>
                            </td>
                            <td data-label="Completed">{{ $row->completed }}</td>
                            <td data-label="Actions">
                                <form method="POST" action="{{ route('student.history.destroy', $row->history_id) }}" class="inline-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="button-links planner-remove">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>