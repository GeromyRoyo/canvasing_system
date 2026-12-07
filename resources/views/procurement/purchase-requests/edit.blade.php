@extends('layouts.app')

@section('title', 'Edit '.$purchase_request->number)

@section('actions')
    <a class="btn btn-outline" href="{{ route('purchase-requests.show', $purchase_request) }}">&larr; Back to request</a>
@endsection

@section('content')
    @include('procurement.purchase-requests._form')
@endsection
