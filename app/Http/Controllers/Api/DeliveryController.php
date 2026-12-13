<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Payment;

class DeliveryController extends Controller
{
    // DLV-1: Get assigned delivery orders
    public function index(Request $request)
    {
        $orders = Order::with(['address'])
            ->where('delivery_agent_id', $request->user()->id)
            ->orderByDesc('order_date')
            ->paginate(10);

        return response()->json([
            'message' => 'Delivery orders retrieved successfully',
            'data' => $orders
        ], 200);
    }

    // DLV-2: Pickup order and generate OTP
    public function pickup(
        Request $request,
        int $id,
        OrderStatusService $statusService
    ) {
        return DB::transaction(function () use (
            $request,
            $id,
            $statusService
        ) {
            $order = Order::whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            // Check order assignment
            abort_unless(
                (int) $order->delivery_agent_id === (int) $request->user()->id,
                403,
                'This order is not assigned to you.'
            );

            // Generate a 6-digit OTP
            $otp = str_pad(
                (string) random_int(0, 999999),
                6,
                '0',
                STR_PAD_LEFT
            );

            $order->update([
                'delivery_otp' => $otp
            ]);

            // Change status to out_for_delivery
            $order = $statusService->change(
                $order,
                'out_for_delivery',
                $request->user()->id,
                'Order picked up by delivery agent.'
            );

            return response()->json([
                'message' => 'Order picked up successfully',
                'delivery_otp' => $otp,
                'data' => $order->fresh(['address'])
            ], 200);
        });
    }

    // DLV-3: Deliver order using OTP
    public function deliver(
        Request $request,
        int $id,
        OrderStatusService $statusService
    ) {
        $validated = $request->validate([
            'otp' => 'required|string|size:6',
            'recipient_name' => 'required|string|max:120',
        ]);

        return DB::transaction(function () use (
            $request,
            $id,
            $validated,
            $statusService
        ) {
            $order = Order::whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            // Check order assignment
            abort_unless(
                (int) $order->delivery_agent_id === (int) $request->user()->id,
                403,
                'This order is not assigned to you.'
            );

            // Verify OTP
            if (
                !$order->delivery_otp ||
                !hash_equals((string) $order->delivery_otp, $validated['otp'])
            ) {
                return response()->json([
                    'message' => 'Invalid OTP.'
                ], 422);
            }

            // Change status to delivered
            $order = $statusService->change(
                $order,
                'delivered',
                $request->user()->id,
                'Order delivered successfully.'
            );

            // Save delivery information and clear OTP
            $order->update([
                'recipient_name' => $validated['recipient_name'],
                'delivered_at' => now(),
                'delivery_otp' => null,
            ]);

            return response()->json([
                'message' => 'Order delivered successfully',
                'data' => $order->fresh(['address'])
            ], 200);
        });
    }


    // PAY-4: Confirm cash collection by delivery agent
    public function collect(Request $request, int $id)
    {
        $user = $request->user();

        if (!$user) {
            abort(401, 'Unauthenticated.');
        }

        return DB::transaction(function () use ($user, $id) {

            // Lock the order while processing the collection
            $order = Order::where('delivery_agent_id', $user->id)
                ->lockForUpdate()
                ->findOrFail($id);

            $payment = Payment::where('order_id', $order->id)
                ->lockForUpdate()
                ->first();

            if (!$payment) {
                return response()->json([
                    'message' => 'No payment found for this order.',
                ], 404);
            }

            if ($payment->method !== 'cash') {
                return response()->json([
                    'message' => 'This payment is not cash.',
                ], 422);
            }

            if ($payment->status === 'paid') {
                return response()->json([
                    'message' => 'Payment has already been collected.',
                ], 409);
            }

            if ($payment->status !== 'pending') {
                return response()->json([
                    'message' => 'Only pending payments can be collected.',
                ], 422);
            }

            $payment->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            return response()->json([
                'message' => 'Cash payment collected successfully.',
                'data' => $payment->fresh(),
            ], 200);
        });
    }

}
