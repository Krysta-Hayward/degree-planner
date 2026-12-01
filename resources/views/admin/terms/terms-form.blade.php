@php
$selectedCourses = old('courses', $selectedCourses ?? []);
$selectedCourses = array_map('strval', $selectedCourses);
@endphp

@if ($errors->any())
    <div class="alert-error">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<x-form-actions :item="$term ?? null" :index-route="route('admin.terms.index')"
    create-label="Create Term" update-label="Update Term" />


<x-form-field name="quarterYear" label="Quarter / Year">
    <input type="text" id="quarterYear" name="quarterYear" value="{{ old('quarterYear', $term->quarterYear ?? '') }}"
        placeholder="Example: Fall 2026" required>
</x-form-field>

    @error('quarterYear')
        <p class="error-message">{{ $message }}</p>
    @enderror

<div class="prereq-selector">
    <div class="prereq-list">
        <label for="available-courses">Available Courses</label>
        <select id="available-courses" multiple size="12"></select>
    </div>

    <div>
        <button type="button" id="add-course" title="Add selected courses">
            &gt;
        </button>

        <button type="button" id="remove-course" title="Remove selected courses">
            &lt;
        </button>
    </div>

    <div class="prereq-list">
        <label for="selected-courses">Selected Courses</label>
        <select name="courses[]" id="selected-courses" multiple size="12" required></select>
    </div>
</div>

@error('courses')
    <p class="error-message">{{ $message }}</p>
@enderror

@error('courses.*')
    <p class="error-message">{{ $message }}</p>
@enderror

<script>
    const allCourses = @json($courses->map(fn($course) => [
    'id' => (string) $course->id,
    'label' => $course->courseNumber . ' - ' . $course->name,
])->values());

    const availableList = document.getElementById('available-courses');
    const selectedList = document.getElementById('selected-courses');

    let selectedIds = @json($selectedCourses);

    function renderLists() {
        availableList.innerHTML = '';
        selectedList.innerHTML = '';

        allCourses.forEach(course => {
            const option = new Option(course.label, course.id);

            if (selectedIds.includes(course.id)) {
                selectedList.add(option);
            } else {
                availableList.add(option);
            }
        });
    }

    function updateSelectedIds() {
        selectedIds = Array.from(selectedList.options)
            .map(option => option.value);
    }

    function moveSelected(source, destination) {
            Array.from(source.selectedOptions).forEach(option => {
                const movedOption = new Option(option.text, option.value);

                destination.add(movedOption);

                // Remove the original option from the source list.
                option.remove();
            });

            updateSelectedIds();
        }

    document.getElementById('add-course').addEventListener('click', () => {
        moveSelected(availableList, selectedList);
    });

    document.getElementById('remove-course').addEventListener('click', () => {
        moveSelected(selectedList, availableList);
    });

    selectedList.form.addEventListener('submit', () => {
        Array.from(selectedList.options).forEach(option => {
            option.selected = true;
        });
    });

    renderLists();
</script>