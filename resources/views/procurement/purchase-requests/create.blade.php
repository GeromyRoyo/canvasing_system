@extends('layouts.app')

@section('title', 'New purchase request')

@section('actions')
    <a class="btn btn-outline" href="{{ route('purchase-requests.index') }}">&larr; Back to requests</a>
@endsection

@section('content')
    @include('procurement.purchase-requests._form')
@endsection
