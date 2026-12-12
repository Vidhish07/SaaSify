@extends('layouts.app')
@section('title', 'Restaurants · FoodFlow')
@section('content')
<div class="shell page">
    <div class="page-head">
        <div>
            <h1>Nearby kitchens</h1>
            <p class="muted">Approved restaurants ready to take orders.</p>
        </div>
    </div>
    <form class="search-bar" method="GET" action="{{ route('restaurants.index') }}">
        <input type="search" name="q" value="{{ $search }}" placeholder="Search by name or cuisine">
        <button class="btn btn-secondary" type="submit">Search</button>
    </form>
    @if($restaurants->isEmpty())
        <div class="panel empty">No restaurants match that search yet.</div>
    @else
        <div class="grid grid-3">
            @foreach($restaurants as $restaurant)
                <a class="restaurant-link" href="{{ route('restaurants.show', $restaurant) }}">
                    <span class="pill">{{ $restaurant->cuisine ?: 'Local favourites' }}</span>
                    <h2>{{ $restaurant->name }}</h2>
                    <p class="muted">{{ \Illuminate\Support\Str::limit($restaurant->description, 90) }}</p>
                    <p class="muted" style="margin-top:.6rem">{{ $restaurant->active_branches_count }} active branch(es)</p>
                </a>
            @endforeach
        </div>
        <div style="margin-top:1.5rem">{{ $restaurants->links('pagination.foodflow') }}</div>
    @endif
</div>
@endsection