@extends('layouts.app')

@section('title', 'Create Term - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">
            
            <x-page-header title="Create Term" description="Add a new term to the Degree Planner." />

            <form method="POST" action="{{ route('admin.terms.store') }}">
                @csrf

                @include('admin.terms.terms-form')
                </div>
            </form>
        </main>
    </div>
@endsection