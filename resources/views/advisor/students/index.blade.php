@extends('layouts.admin-advisor-dashboards')

@section('heading', 'My Students')

@section('dashboard')
    @if ($students->isEmpty())
        <p>No students are assigned to you yet.</p>
    @else
        <x-table :headers="['Name', 'Email']">
                @foreach ($students as $student)
                    <tr>
                        <td>{{ $student->name }}</td>
                        <td>{{ $student->email }}</td>
                    </tr>
                @endforeach
        </x-table>
    @endif
@endsection