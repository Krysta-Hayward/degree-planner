@extends('layouts.app')

@section('title', $program->name . ' Details - Degree Planner')

@section('content')
    <div class="public-catalog">
        <h1>{{ $program->name }}</h1>

        <p class="catalog-description">
            Required courses for this degree program.
        </p>

        <x-table :headers="['Course Number', 'Course Name', 'Credits', 'Terms Offered']">
                @forelse ($programRows as $row)
                    @if ($row->courseDetails)
                        <tr>
                            <td>{{ $row->courseDetails->courseNumber }}</td>
                            <td>{{ $row->courseDetails->name }}</td>
                            <td>{{ $row->courseDetails->credits }}</td>
                            <td>
                                @forelse ($row->courseDetails->terms as $term)
                                    {{ $term->quarterYear }}@if (!$loop->last), @endif
                                @empty
                                    Not scheduled
                                @endforelse
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="4">No required courses found.</td>
                    </tr>
                @endforelse
        </x-table>

        <a href="{{ route('public.programs') }}" class="button-links">Back to Programs</a>
    </div>
@endsection