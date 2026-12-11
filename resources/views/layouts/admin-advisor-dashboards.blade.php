@extends('layouts.app')

@section('title', ucfirst(auth()->user()->role) . ' Dashboard - Degree Planner')

@section('slimHeader', 'true')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <div class="admin-content admin-main">
            <h1>@yield('heading', ucfirst(auth()->user()->role) . ' Dashboard')</h1>

            @yield('dashboard')
        </div>
    </div>
@endsection