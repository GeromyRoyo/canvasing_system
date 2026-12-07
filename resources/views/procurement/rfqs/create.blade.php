@extends('layouts.app')

@section('title', 'Create RFQ')

@section('actions')
    <a class="btn btn-outline" href="{{ route('rfqs.index') }}">&larr; Back to RFQs</a>
@endsection

@section('content')
    @include('procurement.rfqs._form')
@endsection
