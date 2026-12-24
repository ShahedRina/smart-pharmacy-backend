<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\MedicationSchedule;
use App\Models\MedicationLog;
use Carbon\Carbon;

class GenerateDailyDoseLogs extends Command
{
    protected $signature = 'doses:generate';

    protected $description = 'Generate daily medication dose logs';

    public function handle(): int
    {
        $today = Carbon::today();

        $dayName = strtolower($today->format('l'));

        $schedules = MedicationSchedule::with('userMedication')->get();

        $created = 0;

        foreach ($schedules as $schedule) {

            $medication = $schedule->userMedication;

            if (!$medication) {
                continue;
            }

            // Check medication start date
            if ($today->lt(Carbon::parse($medication->start_date)->startOfDay())) {
                continue;
            }

            // Check medication end date
            if (
                $medication->end_date &&
                $today->gt(Carbon::parse($medication->end_date)->startOfDay())
            ) {
                continue;
            }

            // Check scheduled days
            $days = $schedule->days_of_week;

            if (!in_array($dayName, $days)) {
                continue;
            }

            // Build today's scheduled datetime
            $scheduledAt = Carbon::parse(
                $today->toDateString() . ' ' . $schedule->dose_time
            );

            // Prevent duplicate logs
            $exists = MedicationLog::where('schedule_id', $schedule->id)
                ->where('scheduled_at', $scheduledAt)
                ->exists();

            if ($exists) {
                continue;
            }

            MedicationLog::create([
                'schedule_id' => $schedule->id,
                'logged_by' => null,
                'scheduled_at' => $scheduledAt,
                'status' => 'pending',
                'logged_at' => null,
            ]);

            $created++;
        }

        $this->info("Generated {$created} medication logs.");

        return self::SUCCESS;
    }
}
