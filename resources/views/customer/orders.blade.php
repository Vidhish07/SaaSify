@extends('layouts.app')
@section('title', 'Orders · FoodFlow')
@section('content')
<div class="shell page">
    <div class="page-head">
        <div>
            <h1>Your orders</h1>
            <p class="muted">Track status from placed to delivered.</p>
        </div>
    </div>
    <div class="panel">
        @forelse($orders as $order)
            <div class="menu-item">
                <div>
                    <strong>{{ $order->order_number }}</strong>
                    <p class="muted">{{ $order->restaurant?->name }} · {{ $order->created_at?->timezone(config('app.timezone'))->format('d M Y, H:i') }}</p>
                    <span class="pill">{{ str_replace('_', ' ', $order->status->value) }}</span>
                </div>
                <div style="text-align:right">
                    <div class="price">{{ \App\Support\Money::inr($order->grand_total_paise) }}</div>
                    <a class="btn btn-ghost btn-sm" style="margin-top:.5rem" href="{{ route('orders.show', $order) }}">Details</a>
                </div>
            </div>
        @empty
            <div class="empty">No orders yet.</div>
        @endforelse
    </div>
    <div style="margin-top:1rem">{{ $orders->links('pagination.foodflow') }}</div>
</div>
@endsection