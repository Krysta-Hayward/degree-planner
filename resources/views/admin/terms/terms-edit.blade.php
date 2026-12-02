@extends('layouts.app')

@section('title', 'Edit ' . $term->quarterYear . ' - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">

            <x-page-header title="Edit {{ $term->quarterYear }} Term" description="Update the term information below."/>

            <form method="POST" action="{{ route('admin.terms.update', $term) }}">
                @csrf
                @method('PUT')

                @include('admin.terms.terms-form')
                </div>
            </form>
        </main>
    </div>
@endsection