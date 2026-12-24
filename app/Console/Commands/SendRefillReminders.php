<?php

namespace App\Console\Commands;

use App\Models\UserMedication;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class SendRefillReminders extends Command
{
    protected $signature = 'medications:refill-reminders';

    protected $description = 'Send daily medication refill reminders';

    public function handle(): int
    {
        $today = now()->toDateString();
        $sent = 0;

        UserMedication::with(['schedules', 'account'])
            ->whereNotNull('refill_alert_days')
            ->where('refill_alert_days', '>', 0)
            ->where('qty_on_hand', '>=', 0)
            ->whereDate('start_date', '<=', $today)
            ->where(function ($query) use ($today) {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $today);
            })
            ->chunkById(100, function ($medications) use (&$sent, $today) {

                foreach ($medications as $medication) {

                    // Calculate the number of scheduled doses per week
                    $weeklyDoses = 0;

                    foreach ($medication->schedules as $schedule) {
                        $days = $schedule->days_of_week;

                        if (is_string($days)) {
                            $days = json_decode($days, true) ?? [];
                        }

                        $weeklyDoses += count($days);
                    }

                    if ($weeklyDoses === 0) {
                        continue;
                    }

                    // Calculate average daily doses
                    $dailyDoses = $weeklyDoses / 7;

                    // Estimate remaining days of medication
                    $remainingDays = $medication->qty_on_hand / $dailyDoses;

                    if ($remainingDays > $medication->refill_alert_days) {
                        continue;
                    }

                    // Prevent duplicate reminders on the same day
                    $alreadySent = Notification::where(
                        'account_id',
                        $medication->account_id
                    )
                        ->where('type', 'refill_reminder')
                        ->where('reference_id', $medication->id)
                        ->whereDate('created_at', $today)
                        ->exists();

                    if ($alreadySent) {
                        continue;
                    }

                    $account = $medication->account;

                    if (!$account) {
                        continue;
                    }

                    NotificationService::send(
                        $account,
                        'refill_reminder',
                        'Medication Refill Reminder',
                        "Your medication is running low. Remaining quantity: {$medication->qty_on_hand}. Please refill it soon.",
                        $medication->id
                    );

                    $sent++;
                }
            });

        $this->info("Sent {$sent} refill reminders.");

        return self::SUCCESS;
    }
}


