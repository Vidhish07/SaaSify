@extends('layouts.app')
@section('title', 'Cart · FoodFlow')
@section('content')
<div class="shell page">
    <div class="page-head">
        <div>
            <h1>Your cart</h1>
            <p class="muted">
                @if($branch)
                    Branch: {{ $branch->name }} · {{ $branch->restaurant?->name }}
                @else
                    Add items from a restaurant menu to get started.
                @endif
            </p>
        </div>
        @if(count($contents['items']))
            <a class="btn btn-primary" href="{{ route('checkout.show') }}">Checkout</a>
        @endif
    </div>
    <div class="panel">
        @forelse($contents['items'] as $item)
            <div class="menu-item">
                <div>
                    <strong>{{ $item['name'] }}</strong>
                    <p class="muted">{{ \App\Support\Money::inr($item['unit_price_paise']) }} each</p>
                </div>
                <div style="text-align:right">
                    <div class="price">{{ \App\Support\Money::inr($item['line_total_paise']) }}</div>
                    <form method="POST" action="{{ route('cart.items.update', $item['cart_item_id']) }}" class="inline-actions" style="margin-top:.5rem;justify-content:flex-end">
                        @csrf
                        @method('PATCH')
                        <input type="number" name="quantity" min="0" value="{{ $item['quantity'] }}" style="width:4rem;border:1px solid var(--line);border-radius:.6rem;padding:.35rem">
                        <button class="btn btn-ghost btn-sm" type="submit">Update</button>
                    </form>
                    <form method="POST" action="{{ route('cart.items.remove', $item['cart_item_id']) }}" style="margin-top:.35rem">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-ghost btn-sm" type="submit">Remove</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="empty">Cart is empty. <a href="{{ route('restaurants.index') }}">Browse restaurants</a></div>
        @endforelse
        @if(count($contents['items']))
            <div style="display:flex;justify-content:space-between;margin-top:1rem;font-weight:800">
                <span>Subtotal</span>
                <span>{{ \App\Support\Money::inr($contents['subtotal_paise']) }}</span>
            </div>
        @endif
    </div>
</div>
@endsection