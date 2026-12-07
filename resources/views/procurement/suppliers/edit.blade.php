@extends('layouts.app')

@section('title', 'Edit '.$supplier->displayName())

@section('actions')
    <a class="btn btn-outline" href="{{ route('suppliers.show', $supplier) }}">&larr; Back to supplier</a>
@endsection

@section('content')
    @include('procurement.suppliers._form')
@endsection
