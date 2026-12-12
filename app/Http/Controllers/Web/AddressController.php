<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        $addresses = CustomerAddress::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get();

        return view('customer.addresses', compact('addresses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:64'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:32'],
            'address_line' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:128'],
            'state' => ['nullable', 'string', 'max:128'],
            'postal_code' => ['nullable', 'string', 'max:32'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();

        if ($request->boolean('is_default')) {
            CustomerAddress::query()->where('user_id', $user->id)->update(['is_default' => false]);
        }

        CustomerAddress::query()->create([
            ...$data,
            'user_id' => $user->id,
            'is_default' => $request->boolean('is_default'),
        ]);

        return back()->with('success', 'Address saved.');
    }

    public function destroy(Request $request, CustomerAddress $address): RedirectResponse
    {
        abort_unless((int) $address->user_id === (int) $request->user()->id, 403);
        $address->delete();

        return back()->with('success', 'Address removed.');
    }
}
