@extends('layout.master')
@section('title', $place->name)
@section('content')
    <div class="narrow page-block">
        <a class="back-link" href="{{ auth()->user()?->isAdmin() && $place->status === 'pending' ? route('requests.index') : route('home').'#discover' }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to places</a>
        <h1 class="visually-hidden">{{ $place->name }}</h1>
        @include('places.detail')
    </div>
@endsection
