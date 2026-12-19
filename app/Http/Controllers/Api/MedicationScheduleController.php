<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserMedication;
use App\Models\MedicationSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MedicationScheduleController extends Controller
{
    // POST /api/user-medications/{id}/schedules
    public function store(Request $request, int $id)
    {
        $medication = UserMedication::findOrFail($id);

        // Check medication ownership
        Gate::authorize('update', $medication);

        // Validate request data
        $data = $request->validate([
            'dose_time' => [
                'required',
                'date_format:H:i',
            ],

            'days_of_week' => [
                'required',
                'array',
                'min:1',
            ],

            'days_of_week.*' => [
                'required',
                'string',
                'distinct',
                'in:saturday,sunday,monday,tuesday,wednesday,thursday,friday',
            ],
        ]);

        // Create medication schedule
        $schedule = MedicationSchedule::create([
            'user_medication_id' => $medication->id,
            'dose_time' => $data['dose_time'],
            'days_of_week' => $data['days_of_week'],
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Medication schedule created successfully',
            'data' => $schedule,
        ], 201);
    }


    // PUT /api/schedules/{id}
    public function update(Request $request, int $id)
    {
        $schedule = MedicationSchedule::findOrFail($id);

        $medication = $schedule->userMedication;

        // Check medication ownership
        Gate::authorize('update', $medication);

        $data = $request->validate([
            'dose_time' => [
                'sometimes',
                'required',
                'date_format:H:i',
            ],

            'days_of_week' => [
                'sometimes',
                'required',
                'array',
                'min:1',
            ],

            'days_of_week.*' => [
                'required',
                'string',
                'distinct',
                'in:saturday,sunday,monday,tuesday,wednesday,thursday,friday',
            ],
        ]);

        $schedule->update($data);

        return response()->json([
            'status' => true,
            'message' => 'Medication schedule updated successfully',
            'data' => $schedule->fresh(),
        ], 200);
    }


    // DELETE /api/schedules/{id}
    public function destroy(int $id)
    {
        $schedule = MedicationSchedule::findOrFail($id);

        $medication = $schedule->userMedication;

        // Check medication ownership
        Gate::authorize('delete', $medication);

        $schedule->delete();

        return response()->json([
            'status' => true,
            'message' => 'Medication schedule deleted successfully',
        ], 200);
    }

    // GET /api/doses/today
    public function today(Request $request)
    {
        $user = $request->user();

        // Get current day and date
        $today = strtolower(now()->format('l'));
        $todayDate = now()->toDateString();

        // Retrieve today's medication schedules
        $schedules = MedicationSchedule::with([
            'userMedication.medicine',
            'userMedication.familyMember',
        ])
        ->whereJsonContains('days_of_week', $today)
        ->whereHas('userMedication', function ($query) use ($user, $todayDate) {

            $query->where('account_id', $user->id)
                ->whereDate('start_date', '<=', $todayDate)
                ->where(function ($q) use ($todayDate) {
                    $q->whereNull('end_date')
                      ->orWhereDate('end_date', '>=', $todayDate);
                });
        })
        ->orderBy('dose_time')
        ->get();

        return response()->json([
            'status' => true,
            'message' => 'Today doses retrieved successfully',
            'data' => $schedules,
        ], 200);
    }



}

