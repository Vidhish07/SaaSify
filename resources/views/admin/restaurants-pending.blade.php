@extends('layouts.app')
@section('title', 'Pending restaurants · FoodFlow')
@section('content')
<div class="shell page">
    <div class="page-head">
        <div>
            <h1>Restaurant approvals</h1>
            <p class="muted">Review applications before they appear in discovery.</p>
        </div>
        <div class="inline-actions">
            <a class="btn btn-ghost" href="{{ route('admin.orders') }}">Orders</a>
        </div>
    </div>
    <div class="panel">
        @forelse($restaurants as $restaurant)
            <div class="menu-item">
                <div>
                    <strong>{{ $restaurant->name }}</strong>
                    <p class="muted">Owner: {{ $restaurant->owner?->name }} · {{ $restaurant->owner?->email }}</p>
                    <p class="muted">{{ $restaurant->description }}</p>
                </div>
                <div class="inline-actions">
                    <form method="POST" action="{{ route('admin.restaurants.approve', $restaurant) }}">@csrf<button class="btn btn-leaf btn-sm" type="submit">Approve</button></form>
                    <form method="POST" action="{{ route('admin.restaurants.reject', $restaurant) }}" data-confirm="Reject this restaurant?">
                        @csrf
                        <input type="hidden" name="reason" value="Does not meet platform guidelines.">
                        <button class="btn btn-ghost btn-sm" type="submit">Reject</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="empty">No pending restaurants. Spice Route is already approved in the demo seed.</div>
        @endforelse
    </div>
</div>
@endsection