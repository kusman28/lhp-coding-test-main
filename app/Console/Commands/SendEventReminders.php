<?php

namespace App\Console\Commands;

use App\Mail\EventReminder;
use App\Models\EventAttendee;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendEventReminders extends Command
{
    protected $signature = 'events:send-reminders';

    protected $description = 'Send reminder emails to attendees 3 days and 24 hours before their events';

    public function handle(): int
    {
        $now = Carbon::now();

        // 3-day window: events starting between 72h and 73h from now
        $this->sendReminders(
            from: $now->copy()->addHours(72),
            to: $now->copy()->addHours(73),
            column: 'reminder_3d_sent',
            timeframe: '3 days',
        );

        // 24-hour window: events starting between 24h and 25h from now
        $this->sendReminders(
            from: $now->copy()->addHours(24),
            to: $now->copy()->addHours(25),
            column: 'reminder_24h_sent',
            timeframe: '24 hours',
        );

        $this->info('Command finished');

        return self::SUCCESS;
    }

    private function sendReminders(Carbon $from, Carbon $to, string $column, string $timeframe): void
    {
        EventAttendee::with('event')
            ->where($column, false)
            ->whereHas('event', function ($query) use ($from, $to): void {
                $query->whereBetween('created_time', [$from->timestamp, $to->timestamp]);
            })
            ->chunkById(200, function ($attendees) use ($column, $timeframe): void {
                foreach ($attendees as $attendee) {
                    Mail::to($attendee->email)->queue(
                        new EventReminder($attendee, $attendee->event, $timeframe)
                    );

                    $attendee->update([$column => true]);
                }
            });
    }
}
