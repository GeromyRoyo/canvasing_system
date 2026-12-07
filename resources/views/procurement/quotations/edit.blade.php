@extends('layouts.app')

@section('title', 'Edit '.$quotation->number)

@section('actions')
    <a class="btn btn-outline" href="{{ route('quotations.show', $quotation) }}">&larr; Back to quotation</a>
@endsection

@section('content')
    @include('procurement.quotations._form')
@endsection
