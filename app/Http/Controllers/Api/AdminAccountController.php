<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class AdminAccountController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        // Filter by role
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        // Search by name, email, or phone
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Paginate results
        $accounts = $query
            ->select('id', 'name', 'email', 'phone', 'role', 'created_at')
            ->latest()
            ->paginate(10);

        return response()->json([
            'status' => true,
            'message' => 'Accounts retrieved successfully',
            'data' => $accounts,
        ]);
    }
    public function show($id)
{
    $account = User::with([
        'orders' => function ($query) {
            $query->with([
                'orderDetails.medicine',
                'address',
                'payment',
            ])->latest('order_date');
        }
    ])->find($id);

    if (!$account) {
        return response()->json([
            'status' => false,
            'message' => 'Account not found',
        ], 404);
    }

    return response()->json([
        'status' => true,
        'message' => 'Account details retrieved successfully',
        'data' => [
            'account' => [
                'id' => $account->id,
                'name' => $account->name,
                'email' => $account->email,
                'phone' => $account->phone,
                'role' => $account->role,
                'created_at' => $account->created_at,
            ],
            'orders_count' => $account->orders->count(),
            'orders' => $account->orders,
        ],
    ]);
}
public function stats(Request $request)
{
    $validated = $request->validate([
        'from' => 'nullable|date',
        'to' => 'nullable|date|after_or_equal:from',
    ]);

    $from = $validated['from'] ?? null;
    $to = $validated['to'] ?? null;

    // Orders count grouped by status
    $ordersByStatus = \App\Models\Order::selectRaw('status, COUNT(*) as total')
        ->groupBy('status')
        ->get();

    // Paid revenue within date range
    $paymentsQuery = \App\Models\Payment::where('status', 'paid');

    if ($from) {
        $paymentsQuery->whereDate('paid_at', '>=', $from);
    }

    if ($to) {
        $paymentsQuery->whereDate('paid_at', '<=', $to);
    }

    $paidRevenue = $paymentsQuery->sum('amount');

    // Low stock medicines (threshold = 10)
    $lowStockMedicines = \App\Models\Medicine::where('stock_quantity', '<=', 10)
        ->select('id', 'name', 'stock_quantity')
        ->get();

    // Pending prescriptions count
    $pendingPrescriptions = \App\Models\Prescription::where('status', 'pending')
        ->count();

    return response()->json([
        'status' => true,
        'message' => 'Dashboard statistics retrieved successfully',
        'data' => [
            'orders_by_status' => $ordersByStatus,
            'paid_revenue' => $paidRevenue,
            'low_stock_medicines_count' => $lowStockMedicines->count(),
            'low_stock_medicines' => $lowStockMedicines,
            'pending_prescriptions_count' => $pendingPrescriptions,
        ],
    ]);
}
}
