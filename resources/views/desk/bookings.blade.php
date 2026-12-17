@extends('layouts.desk')

@section('title', $heading)

@section('content')
    <livewire:desk.bookings-page :type="$type" />
@endsection
