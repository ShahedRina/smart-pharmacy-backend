<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderStatusService
{
    // Change order status and save status history
    public function change(
        Order $order,
        string $newStatus,
        int $changedBy,
        ?string $note = null
    ): Order {

        $allowedTransitions = [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['preparing', 'cancelled'],
            'preparing' => ['out_for_delivery', 'cancelled'],
            'out_for_delivery' => ['delivered'],
            'delivered' => [],
            'cancelled' => [],
        ];

        return DB::transaction(function () use (
            $order,
            $newStatus,
            $changedBy,
            $note,
            $allowedTransitions
        ) {

            $order = Order::where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentStatus = $order->status;

            // Record the initial pending status
            if (
                $currentStatus === 'pending' &&
                $newStatus === 'pending' &&
                !$order->statusHistory()->exists()
            ) {
                $order->statusHistory()->create([
                    'changed_by' => $changedBy,
                    'status' => $newStatus,
                    'note' => $note,
                    'changed_at' => now(),
                ]);

                return $order;
            }

            // Validate status transition
            if (
                !isset($allowedTransitions[$currentStatus]) ||
                !in_array(
                    $newStatus,
                    $allowedTransitions[$currentStatus],
                    true
                )
            ) {
                abort(409, 'Invalid order status transition.');
            }

            // Update order status
            $order->update([
                'status' => $newStatus,
            ]);

            // Save status history
            $order->statusHistory()->create([
                'changed_by' => $changedBy,
                'status' => $newStatus,
                'note' => $note,
                'changed_at' => now(),
            ]);

            return $order->fresh();
        });
    }

    // Get pharmacist orders
    public function getPharmacistOrders(array $filters = [])
    {
        $query = Order::query();

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderByDesc('order_date')->paginate(10);
    }

    // Confirm order
    public function confirmOrder(int $orderId, int $pharmacistId)
    {
        $order = Order::findOrFail($orderId);

        if ($order->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => 'Only pending orders can be confirmed.'
            ]);
        }

        $order->update([
            'status' => 'confirmed',
            'pharmacist_id' => $pharmacistId
        ]);

        return $order;
    }

    // Prepare order
    public function prepareOrder(int $orderId)
    {
        $order = Order::findOrFail($orderId);

        if ($order->status !== 'confirmed') {
            throw ValidationException::withMessages([
                'status' => 'Only confirmed orders can be prepared.'
            ]);
        }

        $order->update([
            'status' => 'preparing'
        ]);

        return $order;
    }

    // Assign delivery agent
    public function assignDeliveryAgent(
        int $orderId,
        int $deliveryAgentId
    ) {
        $order = Order::findOrFail($orderId);

        if ($order->status !== 'preparing') {
            throw ValidationException::withMessages([
                'status' => 'Order must be preparing before assigning a delivery agent.'
            ]);
        }

        $deliveryAgent = User::find($deliveryAgentId);

        if (!$deliveryAgent || $deliveryAgent->role !== 'delivery') {
            throw ValidationException::withMessages([
                'delivery_agent_id' => 'Selected user is not a delivery agent.'
            ]);
        }

        $order->update([
            'delivery_agent_id' => $deliveryAgentId
        ]);

        return $order;
    }
}
