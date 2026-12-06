<!-- Completed Courses: record courses already taken, with grades -->
@if ($user->program)
    <section>
        <h2>Completed Courses</h2>

        <!-- Record a completed course -->
        <form method="POST" action="{{ route('student.history.store') }}" class="history-form">
            @csrf

            <label for="history-course">Course</label>
            <select id="history-course" name="course" required>
                <option value="">Select a course</option>
                @foreach ($requirements as $course)
                    <option value="{{ $course->id }}">{{ $course->courseNumber }} {{ $course->name }}</option>
                @endforeach
            </select>

            <!-- Grade: a letter, or a percentage -->
            <label for="history-grade">Letter grade</label>
            <select id="history-grade" name="letterGrade">
                <option value="">—</option>
                @foreach ($gradeOptions as $grade)
                    <option value="{{ $grade }}" @selected(old('letterGrade') === $grade)>{{ $grade }}</option>
                @endforeach
            </select>

            <label for="history-percentage">or Percentage</label>
            <input type="number" id="history-percentage" name="percentage" min="0" max="100" step="0.1" placeholder="e.g. 92" value="{{ old('percentage') }}">

            <label for="history-season">Quarter</label>
            <select id="history-season" name="season" required>
                <option value="Fall">Fall</option>
                <option value="Winter">Winter</option>
                <option value="Spring">Spring</option>
                <option value="Summer">Summer</option>
            </select>

            <label for="history-year">Year</label>
            <input type="number" id="history-year" name="year" min="2000" max="{{ now()->year }}" value="{{ now()->year }}" required>

            <button type="submit" class="button-links">Record</button>
        </form>

        <!-- What the student has recorded -->
        <table>
            <thead>
                <tr>
                    <th>Course</th>
                    <th>Title</th>
                    <th>Credits</th>
                    <th>Grade</th>
                    <th>Completed</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($history as $row)
                    <tr>
                        <td data-label="Course">{{ $row->courseNumber }}</td>
                        <td data-label="Title">{{ $row->name }}</td>
                        <td data-label="Credits">{{ $row->credits }}</td>
                        <td data-label="Grade">
                            @if ($row->gpa >= 2.0)
                                <span class="plan-status plan-status--ok">{{ $row->letterGrade }}</span>
                            @else
                                <span class="plan-status plan-status--missing">{{ $row->letterGrade }}</span>
                            @endif
                        </td>
                        <td data-label="Completed">{{ $row->completed }}</td>
                        <td data-label="Action">
                            <form method="POST" action="{{ route('student.history.destroy', $row->history_id) }}" class="inline-form">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="button-links">Remove</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">No completed courses recorded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endif