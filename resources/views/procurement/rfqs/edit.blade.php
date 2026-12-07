@extends('layouts.app')

@section('title', 'Edit '.$rfq->number)

@section('actions')
    <a class="btn btn-outline" href="{{ route('rfqs.show', $rfq) }}">&larr; Back to RFQ</a>
@endsection

@section('content')
    @include('procurement.rfqs._form')
@endsection
