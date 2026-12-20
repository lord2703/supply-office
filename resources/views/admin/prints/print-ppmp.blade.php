{{-- Project Procurement Management Plan, printed sideways. Needs $ppmp. --}}
@extends('admin.prints.form-layout')
@section('title', $ppmp->ppmp_no . ' — Project Procurement Management Plan')
@section('landscape', '1')
@section('sheet-class', 'long')
@section('styles')<link rel="stylesheet" href="{{ versioned_asset('css/ppmp.css') }}">@endsection
@section('heading')@include('partials.ppmp-title')@endsection
@section('form')
    <div class="ppmp-paper">@include('partials.ppmp-sheet', ['rows' => 5])</div>
@endsection
