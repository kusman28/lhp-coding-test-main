<?php

namespace App\Mail;

use App\Models\Event;
use App\Models\EventAttendee;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EventReminder extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly EventAttendee $attendee,
        public readonly Event $event,
        public readonly string $timeframe, // '3 days' or '24 hours'
    ) {}

    public function envelope(): Envelope
    {
        /** @var array<string, mixed> $payload */
        $payload = $this->event->payload ?? [];
        $title = is_string($payload['name'] ?? null) ? $payload['name'] : 'Event';

        return new Envelope(
            subject: "Reminder: {$title} is in {$this->timeframe}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.event-reminder',
        );
    }
}
