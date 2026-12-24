<?php

namespace App\Console\Commands;

use App\Models\MedicationLog;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class MarkMissedDoses extends Command
{
    protected $signature = 'doses:mark-missed';

    protected $description = 'Mark overdue medication doses as missed';

    public function handle()
    {
        $count = 0;

        MedicationLog::with([
            'schedule.userMedication.familyMember',
        ])
        ->where('status', 'pending')
        ->where('scheduled_at', '<', now()->subHour())
        ->chunkById(100, function ($logs) use (&$count) {

            foreach ($logs as $log) {

                // Update only if the dose is still pending
                $updated = MedicationLog::where('id', $log->id)
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'missed',
                    ]);

                if (!$updated) {
                    continue;
                }

                $count++;

                $medication = $log->schedule->userMedication;
                $familyMember = $medication->familyMember;

                if (
                    $familyMember &&
                    $familyMember->notify_caregiver
                ) {
                    $caregiver = User::find(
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
        });

        $this->info("Marked {$count} medication doses as missed.");

        return self::SUCCESS;
    }
}