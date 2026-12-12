<?php

namespace App\Services;

use App\Enums\DeliveryAssignmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryPartner;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DeliveryService
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly AdminAuditLogger $auditLogger,
    ) {}

    public function assign(Order $order, int $partnerId, User $admin): DeliveryAssignment
    {
        $this->assertPlatformAdmin($admin);

        $status = $order->status instanceof OrderStatus
            ? $order->status
            : OrderStatus::from((string) $order->status);

        if ($status !== OrderStatus::ReadyForPickup) {
            throw new InvalidArgumentException('Orders can only be assigned when ready for pickup.');
        }

        $partner = DeliveryPartner::query()->whereKey($partnerId)->firstOrFail();

        return DB::transaction(function () use ($order, $partner, $admin): DeliveryAssignment {
            $existing = DeliveryAssignment::query()->where('order_id', $order->id)->first();

            if ($existing !== null) {
                throw new InvalidArgumentException('This order already has a delivery assignment.');
            }

            $assignment = DeliveryAssignment::query()->create([
                'order_id' => $order->id,
                'delivery_partner_id' => $partner->id,
                'status' => DeliveryAssignmentStatus::Assigned,
                'assignment_method' => 'manual',
                'assigned_at' => now(),
            ]);

            $this->auditLogger->log($admin, 'delivery.assigned', $assignment, [
                'order_id' => $order->id,
                'delivery_partner_id' => $partner->id,
            ]);

            return $assignment;
        });
    }

    public function accept(DeliveryAssignment $assignment, User $partnerUser): DeliveryAssignment
    {
        $this->assertAssignmentPartner($assignment, $partnerUser);

        if ($assignment->status !== DeliveryAssignmentStatus::Assigned) {
            throw new InvalidArgumentException('Assignment cannot be accepted in its current state.');
        }

        $assignment->update([
            'status' => DeliveryAssignmentStatus::Accepted,
            'accepted_at' => now(),
        ]);

        return $assignment->fresh();
    }

    public function pickup(DeliveryAssignment $assignment, User $partnerUser): DeliveryAssignment
    {
        $this->assertAssignmentPartner($assignment, $partnerUser);

        if ($assignment->status !== DeliveryAssignmentStatus::Accepted) {
            throw new InvalidArgumentException('Assignment must be accepted before pickup.');
        }

        return DB::transaction(function () use ($assignment, $partnerUser): DeliveryAssignment {
            $assignment->update([
                'status' => DeliveryAssignmentStatus::PickedUp,
                'picked_up_at' => now(),
            ]);

            $order = $assignment->order;

            if ($order !== null) {
                $this->orderService->transition($order, OrderStatus::PickedUp, $partnerUser, 'Picked up by delivery partner.');
            }

            return $assignment->fresh();
        });
    }

    public function deliver(DeliveryAssignment $assignment, User $partnerUser): DeliveryAssignment
    {
        $this->assertAssignmentPartner($assignment, $partnerUser);

        if ($assignment->status !== DeliveryAssignmentStatus::PickedUp) {
            throw new InvalidArgumentException('Assignment must be picked up before delivery.');
        }

        return DB::transaction(function () use ($assignment, $partnerUser): DeliveryAssignment {
            $assignment->update([
                'status' => DeliveryAssignmentStatus::Delivered,
                'delivered_at' => now(),
            ]);

            $order = $assignment->order;

            if ($order !== null) {
                $this->orderService->transition($order, OrderStatus::Delivered, $partnerUser, 'Delivered to customer.');

                if ($order->payment_status === PaymentStatus::CodPending) {
                    $order->update(['payment_status' => PaymentStatus::CodCollected]);
                }
            }

            return $assignment->fresh();
        });
    }

    private function assertAssignmentPartner(DeliveryAssignment $assignment, User $partnerUser): void
    {
        $partner = $assignment->deliveryPartner;

        if ($partner === null || (int) $partner->user_id !== (int) $partnerUser->id) {
            throw new InvalidArgumentException('You can only update your own delivery assignments.');
        }
    }

    private function assertPlatformAdmin(User $admin): void
    {
        if ($admin->role !== UserRole::PlatformAdmin) {
            throw new InvalidArgumentException('Only platform administrators can assign deliveries.');
        }
    }
}
