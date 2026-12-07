@extends('layouts.app')

@section('title', 'Encode quotation')

@section('actions')
    <a class="btn btn-outline" href="{{ route('rfqs.show', $rfq) }}">&larr; Back to RFQ</a>
@endsection

@section('content')
    @include('procurement.quotations._form')
@endsection
