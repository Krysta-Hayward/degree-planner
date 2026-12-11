@extends('layouts.app')

@section('title', 'Database - Degree Planner')

@section('content')

    <x-page-header title="Database Overview" description="View the records currently stored in the degree planner." />

        <section>
            <h2>Database Tables</h2>

            <x-table :headers="['Table Name', 'Records', 'Actions']">
                    @foreach ($tables as $name => $count)
                        <tr>
                            <td>{{ ucwords(str_replace('_', ' ', $name)) }}</td>
                            <td>{{ $count }}</td>
                            <td>
                                <a href="{{ route('admin.data', ['table' => $name]) }}" class="button-links">
                                    View Records
                                </a>
                            </td>
                        </tr>
                    @endforeach
            </x-table>
        </section>

        @if ($selectedTable)
            <section>
                <h2>{{ ucwords(str_replace('_', ' ', $selectedTable)) }}</h2>
                <p><a href="{{ route('admin.data') }}" class="button-links">Collapse table view</a></p>
                @if ($selectedTable && $records instanceof \Illuminate\Pagination\LengthAwarePaginator)
                    <x-pagination :items="$records" />
                @endif

                @if ($records->isEmpty())
                    <p>No records found in this table.</p>
                @else
                        <x-table :headers="array_map(fn($column) => ucwords(str_replace('_', ' ', $column)), $columns)">
                            @foreach ($records as $record)
                                <tr>
                                        @foreach ($columns as $column)
                                            <td>{{ $record->$column ?? '' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                        </x-table>
                @endif
            </section>
        @endif
@endsection