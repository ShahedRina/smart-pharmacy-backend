<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Validation\ValidationException;
use App\Models\User;

class OrderStatusService
{
    public function getPharmacistOrders(array $filters = [])
    {
        $query = Order::query();

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderByDesc('order_date')->paginate(10);
    }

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
        'pharmacist_id' => $pharmacistId,
    ]);

    return $order;
}

public function prepareOrder(int $orderId)
{
    $order = Order::findOrFail($orderId);

    if ($order->status !== 'confirmed') {
        throw ValidationException::withMessages([
            'status' => 'Only confirmed orders can be prepared.'
        ]);
    }

    $order->update([
        'status' => 'preparing',
    ]);

    return $order;
}

public function assignDeliveryAgent(int $orderId, int $deliveryAgentId)
{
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
        'delivery_agent_id' => $deliveryAgentId,
    ]);

    return $order;
}


}

