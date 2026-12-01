@php
$startTime = isset($classroom) && $classroom->timeStart !== null
    ? (str_contains((string) $classroom->timeStart, ':')
        ? substr((string) $classroom->timeStart, 0, 5)
        : sprintf('%02d:00', $classroom->timeStart))
    : '';

$endTime = isset($classroom) && $classroom->timeEnd !== null
    ? (str_contains((string) $classroom->timeEnd, ':')
        ? substr((string) $classroom->timeEnd, 0, 5)
        : sprintf('%02d:00', $classroom->timeEnd))
    : '';
@endphp
<x-form-actions :item="$classroom ?? null" :index-route="route('admin.classrooms.index')"
    create-label="Create Classroom" update-label="Update Classroom" />
    <x-form-field name="course" label="Course">
        <select name="course" id="course" required>
            <option value="">Select a course</option>

            @foreach ($courses as $courseOption)
                <option value="{{ $courseOption->id }}" {{ old('course', $classroom->course ?? '') == $courseOption->id ? 'selected' : '' }}>
                    {{ $courseOption->courseNumber }} - {{ $courseOption->name }}
                </option>
            @endforeach
        </select>
    </x-form-field>

    <x-form-field name="teacher" label="Teacher">
        <select name="teacher" id="teacher" class="searchable-select">
            <option value="">Select a teacher</option>

            @foreach ($teachers as $teacherOption)
                <option value="{{ $teacherOption }}" {{ old('teacher', $classroom->teacher ?? '') == $teacherOption ? 'selected' : '' }}>
                    {{ $teacherOption }}
                </option>
            @endforeach
        </select>
    </x-form-field>

    <x-form-field name="seats" label="Total Seats">
        <input type="number" name="seats" id="seats" min="0" value="{{ old('seats', $classroom->seats ?? 0) }}"
            required>
    </x-form-field>

    <x-form-field name="seatsOpen" label="Open Seats">
        <input type="number" name="seatsOpen" id="seatsOpen" min="0"
            value="{{ old('seatsOpen', $classroom->seatsOpen ?? 0) }}" required>
    </x-form-field>

    <div class="classroom-options">

        <fieldset>
            <legend>Terms Available</legend>

            @foreach (['fall' => 'Fall', 'winter' => 'Winter', 'spring' => 'Spring', 'summer' => 'Summer'] as $field => $label)
                <div class="form-group">
                    <input type="hidden" name="{{ $field }}" value="0">

                    <label>
                        <input type="checkbox" name="{{ $field }}" value="1" {{ old($field, $classroom->$field ?? 0) ? 'checked' : '' }}>

                        {{ $label }}
                    </label>
                </div>
            @endforeach
        </fieldset>

        <fieldset>
            <legend>Class Schedule</legend>

            <x-form-field name="timeStart" label="Start Time">
                <input type="time" name="timeStart" id="timeStart"
                    value="{{ old('timeStart', $startTime) }}" required>
            </x-form-field>

            <x-form-field name="timeEnd" label="End Time">
                <input type="time" name="timeEnd" id="timeEnd"
                    value="{{ old('timeEnd', $endTime) }}" required>
            </x-form-field>
        </fieldset>

    </div>