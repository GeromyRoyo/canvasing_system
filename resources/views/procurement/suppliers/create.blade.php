@extends('layouts.app')

@section('title', 'Register supplier')

@section('actions')
    <a class="btn btn-outline" href="{{ route('suppliers.index') }}">&larr; Back to suppliers</a>
@endsection

@section('content')
    @include('procurement.suppliers._form')
@endsection
