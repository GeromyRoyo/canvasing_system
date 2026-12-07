@extends('layouts.app')

@section('title', 'Reports')

@section('content')
    <div class="section-title">
        <div>
            <h2>Procurement reports</h2>
            <p class="muted small">Print or export any report to PDF for records and submission.</p>
        </div>
    </div>

    <div class="item-grid">
        @foreach ($types as $type => $label)
            <a class="item-card" href="{{ route('reports.show', $type) }}">
                <div class="row-between">
                    <h3>{{ $label }}</h3>
                    <span class="chip">PDF</span>
                </div>
                <div class="item-meta">
                    <span class="muted small">View, print and export</span>
                </div>
                <span class="item-link">Open report &rarr;</span>
            </a>
        @endforeach
    </div>
@endsection
