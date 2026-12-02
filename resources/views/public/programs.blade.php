@extends('layouts.app')

@section('title', 'Programs - Degree Planner')

@section('content')

    <x-page-header title="Degree Programs" description="Browse the degree programs available through Degree Planner." />

    <x-table :headers="['Program Name', 'Details']">
        @forelse ($programGroups as $programName => $programRows)
            <tr>
                <td>{{ $programName }}</td>
                <td>
                    <a href="{{ route('public.programs.show', $programRows->first()->id) }}" class="button-links">
                        View Program Details
                    </a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="2">No programs are currently available.</td>
            </tr>
        @endforelse
    </x-table>

@endsection