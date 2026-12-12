@extends('layouts.app')
@section('title', $restaurant->name.' menu · FoodFlow')
@section('content')
<div class="shell page">
    <div class="page-head">
        <div>
            <h1>{{ $restaurant->name }}</h1>
            <p class="muted">Ordering from {{ $branch->name }} · {{ $branch->city }}</p>
        </div>
        @auth
            @if(auth()->user()->canShop())
                <a class="btn btn-secondary" href="{{ route('cart.show') }}">Open cart</a>
            @endif
        @endauth
    </div>
    @foreach($categories as $category)
        <section class="panel" style="margin-bottom:1rem">
            <h2 class="section-title" style="font-size:1.35rem;margin-bottom:.4rem">{{ $category->name }}</h2>
            @forelse($category->items as $item)
                <div class="menu-item">
                    <div>
                        <strong>{{ $item->name }}</strong>
                        @if($item->is_veg)<span class="pill" style="margin-left:.4rem">Veg</span>@endif
                        <p class="muted" style="margin:.25rem 0 0">{{ $item->description }}</p>
                    </div>
                    <div style="text-align:right">
                        <div class="price">{{ \App\Support\Money::inr($item->price_paise) }}</div>
                        @auth
                            @if(auth()->user()->canShop())
                                <form method="POST" action="{{ route('cart.items.add') }}" style="margin-top:.5rem">
                                    @csrf
                                    <input type="hidden" name="menu_item_id" value="{{ $item->id }}">
                                    <input type="hidden" name="branch_id" value="{{ $branch->id }}">
                                    <button class="btn btn-primary btn-sm" type="submit">Add</button>
                                </form>
                            @endif
                        @else
                            <a class="btn btn-ghost btn-sm" style="margin-top:.5rem" href="{{ route('login') }}">Log in to add</a>
                        @endauth
                    </div>
                </div>
            @empty
                <p class="muted">No items in this category.</p>
            @endforelse
        </section>
    @endforeach
</div>
@endsection