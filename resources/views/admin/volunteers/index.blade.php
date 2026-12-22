@extends('admin.layouts.app')
@section('title','Manage Volunteers')
@section('page-title','Manage Volunteers')

@push('styles')
@include('admin.volunteers._assets')
@endpush

@section('content')
@include('admin.volunteers._listing')
@endsection

@push('scripts')
@include('admin.volunteers._scripts')
@endpush
