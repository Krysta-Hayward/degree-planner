@extends('layouts.app')

@section('title', 'Terms - Degree Planner')

@section('content')

    <x-page-header title="Available Terms" description="Browse the academic terms available through Degree Planner." />

    @if ($terms->count())
        <x-table :headers="['Quarter / Year', 'Details']">
            @foreach ($terms as $term)
                <tr>
                    <td>{{ $term->quarterYear }}</td>
                    <td>
                        <a href="{{ route('public.terms.show', ['term' => $term->id]) }}" class="button-links">
                            View Term Details
                        </a>
                    </td>
                </tr>
            @endforeach
        </x-table>

        <x-pagination :items="$terms" />
    @else
        <p>No terms are currently available.</p>
    @endif

@endsection