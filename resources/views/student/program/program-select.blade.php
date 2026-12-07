<!-- My Degree Program -->
<section>
    <h2>My Degree Program</h2>

    @if ($user->program)
        <p>Selected program: <strong>{{ \App\Models\Program::find($user->program)?->name ?? 'Not selected' }}</strong></p>

        @unless ($locked)
            <form method="POST" action="{{ route('student.program.clear') }}" class="inline-form">
                @csrf
                @method('DELETE')
                <button type="submit"
                    data-confirm="Changing your program will remove every course from your program map. Continue?"
                    data-confirm-title="Change Program" data-confirm-button="Change Program">
                    Change Program
                </button>
            </form>
        @endunless
    @else
        <p>You have not picked a program yet.</p>

        <form method="POST" action="{{ route('student.program.select') }}">
            @csrf
            <label for="program">Choose your program</label>
            <select id="program" name="program" required>
                <option value="">Select a program</option>
                @foreach ($programs as $name)
                    <option value="{{ $name }}">{{ $name }}</option>
                @endforeach
            </select>
            <button type="submit" class="button-links">Save Program</button>
        </form>
    @endif
</section>