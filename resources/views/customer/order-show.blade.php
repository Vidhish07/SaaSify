@extends('layouts.app')
@section('title', 'Order '.$order->order_number.' · FoodFlow')
@section('content')
<div class="shell page">
    <div class="page-head">
        <div>
            <h1>{{ $order->order_number }}</h1>
            <p class="muted">{{ $order->restaurant?->name }} · {{ $order->branch?->name }}</p>
            <span class="pill">{{ str_replace('_', ' ', $order->status->value) }}</span>
            <span class="pill pill-warn">{{ str_replace('_', ' ', $order->payment_status->value) }}</span>
        </div>
        <div class="inline-actions">
            @can('cancel', $order)
                @if(in_array($order->status, [\App\Enums\OrderStatus::Placed, \App\Enums\OrderStatus::Accepted], true))
                    <form method="POST" action="{{ route('orders.cancel', $order) }}" data-confirm="Cancel this order?">
                        @csrf
                        <button class="btn btn-ghost" type="submit">Cancel order</button>
                    </form>
                @endif
            @endcan
            <a class="btn btn-secondary" href="{{ route('orders.index') }}">All orders</a>
        </div>
    </div>
    <div class="grid grid-2">
        <div class="panel">
            <h2 class="section-title" style="font-size:1.25rem;margin-bottom:1rem">Items</h2>
            @foreach($order->items as $item)
                <div class="menu-item">
                    <span>{{ $item->quantity }} × {{ $item->item_name }}</span>
                    <span class="price">{{ \App\Support\Money::inr($item->line_total_paise) }}</span>
                </div>
            @endforeach
            <div style="margin-top:1rem;display:grid;gap:.35rem">
                <div style="display:flex;justify-content:space-between"><span class="muted">Subtotal</span><span>{{ \App\Support\Money::inr($order->subtotal_paise) }}</span></div>
                <div style="display:flex;justify-content:space-between"><span class="muted">Tax</span><span>{{ \App\Support\Money::inr($order->tax_paise) }}</span></div>
                <div style="display:flex;justify-content:space-between"><span class="muted">Delivery</span><span>{{ \App\Support\Money::inr($order->delivery_fee_paise) }}</span></div>
                <div style="display:flex;justify-content:space-between"><span class="muted">Platform fee</span><span>{{ \App\Support\Money::inr($order->platform_fee_paise) }}</span></div>
                <div style="display:flex;justify-content:space-between;font-weight:800"><span>Total</span><span>{{ \App\Support\Money::inr($order->grand_total_paise) }}</span></div>
            </div>
        </div>
        <div class="panel">
            <h2 class="section-title" style="font-size:1.25rem;margin-bottom:1rem">Timeline</h2>
            <ul class="timeline">
                @foreach($order->statusHistories as $history)
                    <li>
                        <strong>{{ str_replace('_', ' ', $history->to_status->value ?? $history->to_status) }}</strong>
                        <div class="muted">{{ $history->created_at?->timezone(config('app.timezone'))->format('d M Y, H:i') }}</div>
                        @if($history->note)<div class="muted">{{ $history->note }}</div>@endif
                    </li>
                @endforeach
            </ul>
            @if($order->deliveryAssignment)
                <p style="margin-top:1rem" class="muted">Delivery: {{ str_replace('_', ' ', $order->deliveryAssignment->status->value ?? $order->deliveryAssignment->status) }}</p>
            @endif
        </div>
    </div>
</div>
@endsection