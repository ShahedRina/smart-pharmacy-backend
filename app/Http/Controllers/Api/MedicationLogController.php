<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MedicationLog;
use App\Models\UserMedication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use App\Services\NotificationService;

class MedicationLogController extends Controller
{
    public function update(Request $request, int $id)
    {
        $data = $request->validate([
           'status' => 'required|in:taken,skipped,missed',
        ]);

        return DB::transaction(function () use ($request, $id, $data) {

            $log = MedicationLog::where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            // Prevent logging the same dose twice
            if ($log->status !== 'pending') {
                return response()->json([
                    'status' => false,
                    'message' => 'This dose has already been logged.',
                ], 409);
            }

            $schedule = $log->schedule;

            $medication = UserMedication::where(
                'id',
                $schedule->user_medication_id
            )->lockForUpdate()->firstOrFail();

            // Check medication ownership using existing policy
           Gate::authorize('logDose', $medication);

            // Decrease quantity only when dose is taken
            if ($data['status'] === 'taken') {

                if ($medication->qty_on_hand < 1) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Insufficient medication quantity.',
                    ], 409);
                }

                $medication->decrement('qty_on_hand');
            }

            $log->update([
                'status' => $data['status'],
                'logged_by' => $request->user()->id,
                'logged_at' => now(),
            ]);
            // Notify caregiver when a dose is missed
if ($data['status'] === 'missed') {

    $familyMember = $medication->familyMember;

    if ($familyMember && $familyMember->notify_caregiver) {

        $caregiver = \App\Models\User::find(
            $familyMember->caregiver_id
        );

        if ($caregiver) {
            NotificationService::send(
                $caregiver,
                'missed_dose',
                'Missed Medication Dose',
                "A scheduled medication dose was missed for {$familyMember->full_name}.",
                $log->id
            );
        }
    }
}

            return response()->json([
                'status' => true,
                'message' => 'Medication dose logged successfully.',
                'data' => $log->fresh()->load('schedule'),
            ], 200);
        });
    }
}
