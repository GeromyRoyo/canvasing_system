@extends('layouts.vendor')

@section('title', $quotation ? 'Edit quotation '.$quotation->number : 'Submit quotation')

@section('content')
    @include('vendor.quotations._form')
@endsection
