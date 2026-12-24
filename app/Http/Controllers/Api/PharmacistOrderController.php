<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OrderStatusService;
use Illuminate\Http\Request;

class PharmacistOrderController extends Controller
{
    protected $orderStatusService;

    public function __construct(OrderStatusService $orderStatusService)
    {
        $this->orderStatusService = $orderStatusService;
    }

    public function index(Request $request)
    {
        $orders = $this->orderStatusService->getPharmacistOrders(
            $request->only('status')
        );

        return response()->json([
            'message' => 'Orders retrieved successfully',
            'data' => $orders
        ], 200);
    }

public function confirm(Request $request, $id)
{
    $order = $this->orderStatusService->confirmOrder(
        $id,
        $request->user()->id
    );

    return response()->json([
        'message' => 'Order confirmed successfully',
        'data' => $order
    ], 200);
}

public function prepare(Request $request, $id)
{
    $order = $this->orderStatusService->prepareOrder(
        $id,
        $request->user()->id
    );

    return response()->json([
        'message' => 'Order moved to preparing successfully',
        'data' => $order
    ], 200);
}


public function assign(Request $request, $id)
{
    $validated = $request->validate([
        'delivery_agent_id' => 'required|integer|exists:users,id',
    ]);

    $order = $this->orderStatusService->assignDeliveryAgent(
        $id,
        $validated['delivery_agent_id']
    );

    return response()->json([
        'message' => 'Delivery agent assigned successfully',
        'data' => $order
    ], 200);
}


}
