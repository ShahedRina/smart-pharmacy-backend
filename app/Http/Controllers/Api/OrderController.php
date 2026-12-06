<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Medicine;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    /**
     * Get the authenticated user as a User model.
     */
    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();

        if (!$user instanceof User) {
            abort(401, 'Unauthenticated.');
        }

        return $user;
    }

    // 1. Display customer orders
    public function index(Request $request)
    {
        $user = $this->authenticatedUser($request);

        $orders = Order::with(['orderDetails.medicine', 'address'])
            ->where('customer_id', $user->id)
            ->orderByDesc('order_date')
            ->paginate(10);

        return response()->json([
            'message' => 'Orders retrieved successfully',
            'data' => $orders
        ], 200);
    }

    // 2. Create a new order
    public function store(Request $request)
    {
        $user = $this->authenticatedUser($request);

        $validated = $request->validate([
            'address_id' => [
                'required',
                Rule::exists('addresses', 'id')
                    ->where('account_id', $user->id),
            ],

            'family_member_id' => [
                'nullable',
                Rule::exists('family_members', 'id')
                    ->where('caregiver_id', $user->id),
            ],

            'prescription_id' => 'nullable|exists:prescriptions,id',

            'recipient_name' => 'nullable|string|max:120',

            'items' => 'required|array|min:1',

            'items.*.medicine_id' => [
                'required',
                'distinct',
                'exists:medicines,id',
            ],

            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $order = DB::transaction(function () use ($validated, $user) {

            $totalAmount = 0;
            $itemsData = [];

            foreach ($validated['items'] as $item) {

                $medicine = Medicine::findOrFail(
                    $item['medicine_id']
                );

                $unitPrice = $medicine->price;
                $subtotal = $unitPrice * $item['quantity'];

                $totalAmount += $subtotal;

                $itemsData[] = [
                    'medicine_id' => $medicine->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $unitPrice,
                ];
            }

            $order = Order::create([
                'customer_id' => $user->id,
                'family_member_id' => $validated['family_member_id'] ?? null,
                'prescription_id' => $validated['prescription_id'] ?? null,
                'address_id' => $validated['address_id'],
                'recipient_name' => $validated['recipient_name'] ?? $user->name,
                'order_date' => now(),
                'total_amount' => $totalAmount,
                'status' => 'pending',
            ]);

            foreach ($itemsData as $itemData) {
                $order->orderDetails()->create($itemData);
            }

            return $order;
        });

        return response()->json([
            'message' => 'Order created successfully',
            'data' => $order->load('orderDetails.medicine', 'address')
        ], 201);
    }

    // 3. Display a specific order
    public function show(Request $request, int $id)
    {
        $user = $this->authenticatedUser($request);

        $order = Order::with([
            'orderDetails.medicine',
            'address',
            'familyMember',
            'prescription'
        ])
            ->where('customer_id', $user->id)
            ->findOrFail($id);

        return response()->json([
            'message' => 'Order retrieved successfully',
            'data' => $order
        ], 200);
    }

    // 4. Cancel an order
    public function cancel(Request $request, int $id)
    {
        $user = $this->authenticatedUser($request);

        $order = Order::where('customer_id', $user->id)
            ->findOrFail($id);

        if ($order->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => 'Only pending orders can be cancelled.'
            ]);
        }

        $order->update([
            'status' => 'cancelled'
        ]);

        return response()->json([
            'message' => 'Order cancelled successfully',
            'data' => $order
        ], 200);
    }
}
