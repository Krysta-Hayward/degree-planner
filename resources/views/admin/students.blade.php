@extends('layouts.app')

@section('title', 'Manage Students - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">
            <h1>Manage Students</h1>
            <p>Assign advisors to student accounts.</p>

            <p>
                <strong>Total students:</strong> {{ $students->total() }}
                <strong>Available advisors:</strong> {{ $advisors->count() }}
            </p>

            <x-table :headers="['Student', 'Email', 'Current Advisor', 'Assign Advisor', '']">
                    @foreach ($students as $student)
                        <tr>
                            <td>{{ $student->name }}</td>
                            <td>{{ $student->email }}</td>
                            <td>
                                {{ $student->advisor->first()?->name ?? 'Not assigned' }}
                            </td>
                            <td>
                                <form action="{{ route('admin.students.advisor.update', $student) }}" method="POST"
                                    >
                                    @csrf
                                    @method('PUT')

                                    <select name="advisor_id">
                                        <option value="">No advisor</option>

                                        @foreach ($advisors as $advisor)
                                            <option value="{{ $advisor->id }}" @selected(
                                                old('advisor_id', $student->advisor->first()?->id)
                                                == $advisor->id
                                            )>
                                                {{ $advisor->name }}
                                            </option>
                                        @endforeach
                                    </select>
                            </td>
                            <td>
                                <button type="submit" class="button-links-primary">
                                    Save Assignment
                                </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
            </x-table>
            <x-pagination :items="$students" />
        </main>
    </div>
@endsection