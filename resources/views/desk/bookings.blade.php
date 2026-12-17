@php
    $bookingType = \App\Enums\VisitType::tryFrom((string) ($type ?? request()->route('type') ?? request('type')));
@endphp

@extends('layouts.desk')

@section('title', $bookingType?->heading() ?? 'الحجوزات')

@section('content')
    <livewire:desk.bookings-page :type="$bookingType?->value" />
@endsection
