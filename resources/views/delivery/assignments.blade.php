@extends('layouts.app')
@section('title', 'Deliveries · FoodFlow')
@section('content')
<div class="shell page">
    <div class="page-head">
        <div>
            <h1>Delivery runs</h1>
            <p class="muted">Toggle availability and update pickup / delivery status.</p>
        </div>
        <form method="POST" action="{{ route('delivery.availability') }}">
            @csrf
            <input type="hidden" name="is_available" value="{{ $partner->is_available ? 0 : 1 }}">
            <button class="btn {{ $partner->is_available ? 'btn-leaf' : 'btn-secondary' }}" type="submit">
                {{ $partner->is_available ? 'Online — go offline' : 'Offline — go online' }}
            </button>
        </form>
    </div>
    <div class="panel">
        @forelse($assignments as $assignment)
            <div class="menu-item">
                <div>
                    <strong>{{ $assignment->order?->order_number }}</strong>
                    <p class="muted">{{ $assignment->order?->restaurant?->name }} · {{ $assignment->order?->branch?->name }}</p>
                    <span class="pill">{{ str_replace('_', ' ', $assignment->status->value ?? $assignment->status) }}</span>
                    <p class="muted" style="margin-top:.35rem">
                        @foreach(($assignment->order?->items ?? []) as $item)
                            {{ $item->quantity }}× {{ $item->item_name }}@if(!$loop->last), @endif
                        @endforeach
                    </p>
                </div>
                <div class="inline-actions">
                    @if(($assignment->status->value ?? $assignment->status) === 'assigned')
                        <form method="POST" action="{{ route('delivery.accept', $assignment) }}">@csrf<button class="btn btn-leaf btn-sm" type="submit">Accept</button></form>
                    @endif
                    @if(($assignment->status->value ?? $assignment->status) === 'accepted')
                        <form method="POST" action="{{ route('delivery.pickup', $assignment) }}">@csrf<button class="btn btn-secondary btn-sm" type="submit">Picked up</button></form>
                    @endif
                    @if(($assignment->status->value ?? $assignment->status) === 'picked_up')
                        <form method="POST" action="{{ route('delivery.deliver', $assignment) }}">@csrf<button class="btn btn-primary btn-sm" type="submit">Delivered</button></form>
                    @endif
                </div>
            </div>
        @empty
            <div class="empty">No assignments yet. Ask admin to assign a ready order.</div>
        @endforelse
    </div>
</div>
@endsection