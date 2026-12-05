@extends('layouts.admin-advisor-dashboards')

@section('heading', 'Plan Reviews')

@section('dashboard')
    <x-alert-messages />

    @if ($maps->isEmpty())
        <p>No plans waiting for review.</p>
    @else
        <x-table :headers="['Student', 'Submitted', '']">
                @foreach ($maps as $map)
                    <tr>
                        <td>{{ $map->owner->name }}</td>
                        <td>{{ $map->updated_at->format('M j, Y') }}</td>
                        <td><a href="{{ route('advisor.plans.show', $map) }}" class="button-links">Review</a></td>
                    </tr>
                @endforeach
        </x-table>
    @endif
@endsection