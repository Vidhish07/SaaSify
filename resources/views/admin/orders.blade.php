@extends('layouts.app')
@section('title', 'Admin orders · FoodFlow')
@section('content')
<div class="shell page">
    <div class="page-head">
        <div>
            <h1>Platform orders</h1>
            <p class="muted">Monitor lifecycle and assign delivery when ready.</p>
        </div>
    </div>
    <div class="panel">
        <table class="table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Restaurant</th>
                    <th>Status</th>
                    <th>Assign rider</th>
                </tr>
            </thead>
            <tbody>
                @foreach($orders as $order)
                    <tr>
                        <td>
                            <strong>{{ $order->order_number }}</strong>
                            <div class="muted">{{ $order->customer?->name }} · {{ \App\Support\Money::inr($order->grand_total_paise) }}</div>
                        </td>
                        <td>{{ $order->restaurant?->name }}</td>
                        <td>
                            <span class="pill">{{ str_replace('_', ' ', $order->status->value) }}</span>
                            @if($order->deliveryAssignment)
                                <div class="muted">Rider assigned</div>
                            @endif
                        </td>
                        <td>
                            @if($order->status === \App\Enums\OrderStatus::ReadyForPickup && !$order->deliveryAssignment)
                                <form method="POST" action="{{ route('admin.orders.assign', $order) }}" class="inline-actions">
                                    @csrf
                                    <select name="delivery_partner_id" required style="border:1px solid var(--line);border-radius:.7rem;padding:.4rem">
                                        <option value="">Select partner</option>
                                        @foreach($partners as $partner)
                                            <option value="{{ $partner->id }}">{{ $partner->user?->name }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-primary btn-sm" type="submit">Assign</button>
                                </form>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div style="margin-top:1rem">{{ $orders->links('pagination.foodflow') }}</div>
</div>
@endsection