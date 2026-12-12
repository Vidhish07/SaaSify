@extends('layouts.app')
@section('title', 'Menu · FoodFlow')
@section('content')
<div class="shell page">
    <div class="page-head">
        <div>
            <h1>{{ $restaurant->name }} menu</h1>
            <p class="muted">Current categories and items for this restaurant.</p>
        </div>
        <a class="btn btn-ghost" href="{{ route('restaurant.kitchen') }}">Back to kitchen</a>
    </div>
    @foreach($categories as $category)
        <section class="panel" style="margin-bottom:1rem">
            <h2 class="section-title" style="font-size:1.3rem">{{ $category->name }}</h2>
            @forelse($category->items as $item)
                <div class="menu-item">
                    <div>
                        <strong>{{ $item->name }}</strong>
                        @unless($item->is_active)<span class="pill pill-danger">Unavailable</span>@endunless
                        <p class="muted">{{ $item->description }}</p>
                    </div>
                    <div class="price">{{ \App\Support\Money::inr($item->price_paise) }}</div>
                </div>
            @empty
                <p class="muted">No items.</p>
            @endforelse
        </section>
    @endforeach
</div>
@endsection