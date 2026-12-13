<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    // PAY-5: Admin payments listing with filters
    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => 'nullable|in:pending,paid,failed',
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
        ]);

        $payments = Payment::with([
            'order.customer',
            'payer',
        ])
            ->when(isset($validated['status']), function ($query) use ($validated) {
                $query->where('status', $validated['status']);
            })
            ->when(isset($validated['from_date']), function ($query) use ($validated) {
                $query->whereDate('paid_at', '>=', $validated['from_date']);
            })
            ->when(isset($validated['to_date']), function ($query) use ($validated) {
                $query->whereDate('paid_at', '<=', $validated['to_date']);
            })
            ->orderByDesc('paid_at')
            ->paginate(10);

        return response()->json([
            'message' => 'Payments retrieved successfully.',
            'data' => $payments,
        ], 200);
    }
}
