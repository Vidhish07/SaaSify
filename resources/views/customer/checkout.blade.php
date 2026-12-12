@extends('layouts.app')
@section('title', 'Checkout · FoodFlow')
@section('content')
<div class="shell page">
    <div class="page-head">
        <div>
            <h1>Checkout</h1>
            <p class="muted">Cash on delivery for this demo flow. Fees are calculated on the server.</p>
        </div>
    </div>
    <div class="grid grid-2">
        <div class="panel">
            <h2 class="section-title" style="font-size:1.25rem;margin-bottom:1rem">Delivery address</h2>
            @if($addresses->isEmpty())
                <p class="muted">Add an address first.</p>
                <a class="btn btn-secondary" href="{{ route('addresses.index') }}">Manage addresses</a>
            @else
                <form class="form" method="POST" action="{{ route('checkout.store') }}">
                    @csrf
                    <label>Address
                        <select name="address_id" required>
                            @foreach($addresses as $address)
                                <option value="{{ $address->id }}" @selected($address->is_default)>
                                    {{ $address->label }} — {{ $address->address_line }}, {{ $address->city }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <input type="hidden" name="payment_method" value="cod">
                    <p class="muted">Payment method: Cash on delivery</p>
                    <button class="btn btn-primary" type="submit">Place COD order</button>
                </form>
            @endif
        </div>
        <div class="panel">
            <h2 class="section-title" style="font-size:1.25rem;margin-bottom:1rem">Order summary</h2>
            @foreach($contents['items'] as $item)
                <div class="menu-item">
                    <span>{{ $item['quantity'] }} × {{ $item['name'] }}</span>
                    <span class="price">{{ \App\Support\Money::inr($item['line_total_paise']) }}</span>
                </div>
            @endforeach
            <div style="margin-top:1rem;font-weight:700">Subtotal {{ \App\Support\Money::inr($contents['subtotal_paise']) }}</div>
            <p class="muted" style="margin-top:.4rem">Tax, delivery, and platform fees are added when the order is created.</p>
        </div>
    </div>
</div>
@endsection