@extends('layouts.app')
@section('title', 'Addresses · FoodFlow')
@section('content')
<div class="shell page">
    <div class="page-head">
        <div>
            <h1>Delivery addresses</h1>
            <p class="muted">Saved places used at checkout.</p>
        </div>
    </div>
    <div class="grid grid-2">
        <div class="panel">
            @forelse($addresses as $address)
                <div class="menu-item">
                    <div>
                        <strong>{{ $address->label }}</strong>
                        @if($address->is_default)<span class="pill">Default</span>@endif
                        <p class="muted">{{ $address->recipient_name }} · {{ $address->phone }}</p>
                        <p class="muted">{{ $address->address_line }}, {{ $address->city }}</p>
                    </div>
                    <form method="POST" action="{{ route('addresses.destroy', $address) }}" data-confirm="Delete this address?">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-ghost btn-sm" type="submit">Delete</button>
                    </form>
                </div>
            @empty
                <div class="empty">No addresses yet.</div>
            @endforelse
        </div>
        <div class="panel">
            <h2 class="section-title" style="font-size:1.25rem;margin-bottom:1rem">Add address</h2>
            <form class="form" method="POST" action="{{ route('addresses.store') }}">
                @csrf
                <label>Label<input name="label" required placeholder="Home"></label>
                <label>Recipient<input name="recipient_name" required></label>
                <label>Phone<input name="phone" required></label>
                <label>Address line<input name="address_line" required></label>
                <label>City<input name="city" required></label>
                <label>State<input name="state"></label>
                <label>Postal code<input name="postal_code"></label>
                <label style="display:flex;align-items:center;gap:.5rem"><input type="checkbox" name="is_default" value="1"> Make default</label>
                <button class="btn btn-primary" type="submit">Save address</button>
            </form>
        </div>
    </div>
</div>
@endsection