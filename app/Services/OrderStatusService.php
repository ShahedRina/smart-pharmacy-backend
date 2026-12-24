<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderStatusService
{
    // Change order status, save history and send notification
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

            // Get customer
            $customer = User::findOrFail($order->customer_id);

            // Prepare notification body
            $body = "Your order #{$order->id} status changed to {$newStatus}.";

            // Include OTP when order is picked up
            if (
                $newStatus === 'out_for_delivery' &&
                $order->delivery_otp
            ) {
                $body .= " Your delivery OTP is: {$order->delivery_otp}";
            }

            // Send notification
            NotificationService::send(
                $customer,
                'order_status',
                'Order Status Updated',
                $body,
                $order->id
            );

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
            'pharmacist_id' => $pharmacistId
        ]);

        return $this->change(
            $order,
            'confirmed',
            $pharmacistId,
            'Order confirmed by pharmacist.'
        );
    }

    // Prepare order
    public function prepareOrder(int $orderId, int $pharmacistId)
    {
        $order = Order::findOrFail($orderId);

        if ($order->status !== 'confirmed') {
            throw ValidationException::withMessages([
                'status' => 'Only confirmed orders can be prepared.'
            ]);
        }

        return $this->change(
            $order,
            'preparing',
            $pharmacistId,
            'Order preparation started.'
        );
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
