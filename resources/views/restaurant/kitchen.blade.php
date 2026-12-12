@extends('layouts.app')
@section('title', 'Kitchen · FoodFlow')
@section('content')
<div class="shell page">
    <div class="page-head">
        <div>
            <h1>Kitchen board</h1>
            <p class="muted">Accept, prepare, and mark orders ready for pickup.</p>
        </div>
        <a class="btn btn-ghost" href="{{ route('restaurant.menu') }}">View menu</a>
    </div>
    <div class="panel">
        <table class="table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Status</th>
                    <th>Total</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td>
                            <strong>{{ $order->order_number }}</strong>
                            <div class="muted">{{ $order->branch?->name }}</div>
                            <div class="muted">
                                @foreach($order->items as $item)
                                    {{ $item->quantity }}× {{ $item->item_name }}@if(!$loop->last), @endif
                                @endforeach
                            </div>
                        </td>
                        <td>{{ $order->customer?->name }}</td>
                        <td><span class="pill">{{ str_replace('_', ' ', $order->status->value) }}</span></td>
                        <td>{{ \App\Support\Money::inr($order->grand_total_paise) }}</td>
                        <td>
                            <div class="inline-actions">
                                @if($order->status === \App\Enums\OrderStatus::Placed)
                                    <form method="POST" action="{{ route('restaurant.orders.accept', $order) }}">@csrf<button class="btn btn-leaf btn-sm" type="submit">Accept</button></form>
                                    <form method="POST" action="{{ route('restaurant.orders.reject', $order) }}" data-confirm="Reject this order?">@csrf<button class="btn btn-ghost btn-sm" type="submit">Reject</button></form>
                                @endif
                                @if($order->status === \App\Enums\OrderStatus::Accepted)
                                    <form method="POST" action="{{ route('restaurant.orders.prepare', $order) }}">@csrf<button class="btn btn-secondary btn-sm" type="submit">Start prep</button></form>
                                @endif
                                @if($order->status === \App\Enums\OrderStatus::Preparing)
                                    <form method="POST" action="{{ route('restaurant.orders.ready', $order) }}">@csrf<button class="btn btn-primary btn-sm" type="submit">Ready</button></form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">No kitchen orders yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:1rem">{{ $orders->links('pagination.foodflow') }}</div>
</div>
@endsection