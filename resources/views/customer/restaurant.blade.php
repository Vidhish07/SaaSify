@extends('layouts.app')
@section('title', $restaurant->name.' · FoodFlow')
@section('content')
<div class="shell page">
    <div class="page-head">
        <div>
            <p class="pill">{{ $restaurant->cuisine ?: 'Restaurant' }}</p>
            <h1>{{ $restaurant->name }}</h1>
            <p class="muted">{{ $restaurant->description }}</p>
        </div>
        <a class="btn btn-ghost" href="{{ route('restaurants.index') }}">All restaurants</a>
    </div>
    <h2 class="section-title" style="font-size:1.4rem;margin-bottom:1rem">Choose a branch</h2>
    <div class="grid grid-2">
        @forelse($restaurant->branches as $branch)
            <div class="panel">
                <h3 style="margin:0 0 .35rem;font-family:var(--font-display)">{{ $branch->name }}</h3>
                <p class="muted">{{ $branch->address_line }}, {{ $branch->city }}</p>
                <a class="btn btn-primary btn-sm" style="margin-top:1rem" href="{{ route('restaurants.menu', [$restaurant, $branch]) }}">View menu</a>
            </div>
        @empty
            <div class="panel empty">No active branches yet.</div>
        @endforelse
    </div>
</div>
@endsection