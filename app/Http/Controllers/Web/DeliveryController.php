<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryPartner;
use App\Services\DeliveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class DeliveryController extends Controller
{
    public function __construct(
        private readonly DeliveryService $deliveryService,
    ) {}

    public function assignments(Request $request): View
    {
        $partner = DeliveryPartner::query()->firstOrCreate(
            ['user_id' => $request->user()->id],
            ['is_available' => false, 'verification_status' => 'verified'],
        );

        $assignments = DeliveryAssignment::query()
            ->where('delivery_partner_id', $partner->id)
            ->with(['order.restaurant', 'order.branch', 'order.items'])
            ->latest('id')
            ->get();

        return view('delivery.assignments', compact('partner', 'assignments'));
    }

    public function availability(Request $request): RedirectResponse
    {
        $partner = DeliveryPartner::query()->firstOrCreate(
            ['user_id' => $request->user()->id],
            ['verification_status' => 'verified'],
        );

        $partner->update([
            'is_available' => $request->boolean('is_available'),
        ]);

        return back()->with('success', $partner->is_available ? 'You are online.' : 'You are offline.');
    }

    public function accept(Request $request, DeliveryAssignment $assignment): RedirectResponse
    {
        return $this->run($request, fn () => $this->deliveryService->accept($assignment, $request->user()), 'Assignment accepted.');
    }

    public function pickup(Request $request, DeliveryAssignment $assignment): RedirectResponse
    {
        return $this->run($request, fn () => $this->deliveryService->pickup($assignment, $request->user()), 'Marked as picked up.');
    }

    public function deliver(Request $request, DeliveryAssignment $assignment): RedirectResponse
    {
        return $this->run($request, fn () => $this->deliveryService->deliver($assignment, $request->user()), 'Delivered.');
    }

    private function run(Request $request, callable $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $success);
    }
}
