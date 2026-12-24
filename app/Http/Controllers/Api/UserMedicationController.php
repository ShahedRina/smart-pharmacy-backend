<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserMedication;
use App\Models\FamilyMember;
use App\Models\Prescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Models\MedicationLog;

class UserMedicationController extends Controller
{
    // GET /api/user-medications
    public function index(Request $request)
    {
        $user = $request->user();

        $medications = UserMedication::with([
            'medicine',
            'familyMember',
            'prescription'
        ])
        ->where('account_id', $user->id)
        ->latest('id')
        ->paginate(10);

        return response()->json([
            'status' => true,
            'message' => 'User medications retrieved successfully',
            'data' => $medications
        ], 200);
    }


    // POST /api/user-medications
    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'family_member_id' => 'nullable|exists:family_members,id',
            'medicine_id' => 'required|exists:medicines,id',
            'prescription_id' => 'nullable|exists:prescriptions,id',

            'dosage' => 'required|string|max:50',

            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',

            'qty_on_hand' => 'required|integer|min:0',
            'refill_alert_days' => 'required|integer|min:0',
        ]);

        // Check family member ownership
        if (!empty($data['family_member_id'])) {

            $familyMember = FamilyMember::where('id', $data['family_member_id'])
                ->where('caregiver_id', $user->id)
                ->first();

            if (!$familyMember) {
                return response()->json([
                    'status' => false,
                    'message' => 'You are not authorized to manage this family member'
                ], 403);
            }
        }

        // Check prescription ownership
        if (!empty($data['prescription_id'])) {

            $prescription = Prescription::findOrFail($data['prescription_id']);

            if (
                $prescription->customer_id != $user->id ||
                $prescription->family_member_id != ($data['family_member_id'] ?? null)
            ) {
                return response()->json([
                    'status' => false,
                    'message' => 'You are not authorized to use this prescription'
                ], 403);
            }
        }

        // Create user medication
        $medication = UserMedication::create([
            'account_id' => $user->id,
            'family_member_id' => $data['family_member_id'] ?? null,
            'medicine_id' => $data['medicine_id'],
            'prescription_id' => $data['prescription_id'] ?? null,
            'dosage' => $data['dosage'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?? null,
            'qty_on_hand' => $data['qty_on_hand'],
            'refill_alert_days' => $data['refill_alert_days'],
        ]);

        $medication->load([
            'medicine',
            'familyMember',
            'prescription'
        ]);

        return response()->json([
            'status' => true,
            'message' => 'User medication created successfully',
            'data' => $medication
        ], 201);
    }

    // PUT /api/user-medications/{id}
    public function update(Request $request, int $id)
    {
        $medication = UserMedication::findOrFail($id);
Gate::authorize('update', $medication);

        $data = $request->validate([
            'medicine_id' => 'sometimes|required|exists:medicines,id',
            'prescription_id' => 'sometimes|nullable|exists:prescriptions,id',
            'dosage' => 'sometimes|required|string|max:50',
            'start_date' => 'sometimes|required|date',
            'end_date' => 'sometimes|nullable|date|after:start_date',
            'qty_on_hand' => 'sometimes|required|integer|min:0',
            'refill_alert_days' => 'sometimes|required|integer|min:0',
        ]);

        $startDate = $data['start_date'] ?? $medication->start_date;
        $endDate = array_key_exists('end_date', $data)
            ? $data['end_date']
            : $medication->end_date;

        if ($endDate !== null &&
            \Carbon\Carbon::parse($endDate)->lte(\Carbon\Carbon::parse($startDate))) {
            return response()->json([
                'status' => false,
                'message' => 'End date must be after start date'
            ], 422);
        }

        // Validate prescription ownership and family member association
        if (array_key_exists('prescription_id', $data) &&
            $data['prescription_id'] !== null) {

            $prescription = Prescription::findOrFail($data['prescription_id']);

            if (
                $prescription->customer_id != $medication->account_id ||
                $prescription->family_member_id != $medication->family_member_id
            ) {
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid prescription for this medication'
                ], 403);
            }
        }

        $medication->update($data);

        $medication->load(['medicine', 'familyMember', 'prescription']);

        return response()->json([
            'status' => true,
            'message' => 'User medication updated successfully',
            'data' => $medication
        ], 200);
    }


    // DELETE /api/user-medications/{id}
    public function destroy(int $id)
    {
        $medication = UserMedication::findOrFail($id);
Gate::authorize('delete', $medication);

        $medication->delete();

        return response()->json([
            'status' => true,
            'message' => 'User medication deleted successfully'
        ], 200);
    }

    // PATCH /api/user-medications/{id}/refill
    public function refill(Request $request, int $id)
    {
        $medication = UserMedication::findOrFail($id);

       Gate::authorize('refill', $medication);

        $data = $request->validate([
            'qty_on_hand' => 'required|integer|min:0',
        ]);

        $medication->update([
            'qty_on_hand' => $data['qty_on_hand']
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Medication quantity updated successfully',
            'data' => $medication->fresh()->load('medicine')
        ], 200);
    }


// GET /api/user-medications/{id}/adherence
public function adherence(Request $request, int $id)
{
    $medication = UserMedication::findOrFail($id);

    Gate::authorize('viewAdherence', $medication);

    $data = $request->validate([
        'from' => 'nullable|date',
        'to' => 'nullable|date|after_or_equal:from',
    ]);

    $logsQuery = MedicationLog::whereHas('schedule', function ($query) use ($id) {
        $query->where('user_medication_id', $id);
    });

    if (!empty($data['from'])) {
        $logsQuery->where('scheduled_at', '>=', $data['from'] . ' 00:00:00');
    }

    if (!empty($data['to'])) {
        $logsQuery->where('scheduled_at', '<=', $data['to'] . ' 23:59:59');
    }

    $logs = $logsQuery->get();

    $taken = $logs->where('status', 'taken')->count();
    $skipped = $logs->where('status', 'skipped')->count();
    $missed = $logs->where('status', 'missed')->count();

    $total = $taken + $skipped + $missed;

    $adherence = $total > 0
        ? round(($taken / $total) * 100, 2)
        : 0;

    return response()->json([
        'status' => true,
        'message' => 'Medication adherence report retrieved successfully',
        'data' => [
            'medication_id' => $id,
            'taken' => $taken,
            'skipped' => $skipped,
            'missed' => $missed,
            'total' => $total,
            'adherence_percentage' => $adherence,
        ]
    ], 200);
}



}

