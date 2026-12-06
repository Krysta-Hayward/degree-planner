@extends('layouts.admin-advisor-dashboards')

@section('heading', 'Needs Attention')

@section('dashboard')
    @if ($flaggedStudents->isEmpty())
        <p>All your students are on track.</p>
    @else
        <x-table :headers="['Student', 'Email', 'Reason', 'Plan']">
                @foreach ($flaggedStudents as $student)
                    <tr>
                        <td>{{ $student->name }}</td>
                        <td>{{ $student->email }}</td>
                        <td>
                            <div class="reason-list">
                                @foreach ($student->reasons as $reason)
                                    <x-plan-status type="missing">{{ $reason }}</x-plan-status>
                                @endforeach
                            </div>
                        </td>
                        <td>
                            @if ($student->mapId)
                                <a href="{{ route('advisor.plans.show', $student->mapId) }}" class="button-links">View plan</a>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @endforeach
        </x-table>
    @endif
@endsection