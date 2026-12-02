@extends('layouts.app')

@section('title', 'Manage Advisors - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">
            <h1>Manage Advisors</h1>
            <p>View advisor accounts and their assigned students.</p>

            <p>
                <strong>Total advisors:</strong> {{ $advisors->total() }}
            </p>

            @if ($advisors->isEmpty())
                <p>No advisor accounts found.</p>
            @else
                <x-table :headers="['Name', 'Email', 'Assigned Students', 'Actions']">
                        @foreach ($advisors as $advisor)
                            <tr>
                                <td>{{ $advisor->name }}</td>
                                <td>{{ $advisor->email }}</td>
                                <td>{{ $advisor->students_count }}</td>
                                <td>
                                    <a href="{{ route('admin.advisors.details', ['advisor' => $advisor->id]) }}" class="button-links">
                                        View Students
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                </x-table>
            @endif
            <x-pagination :items="$advisors" />
        </main>
    </div>
@endsection