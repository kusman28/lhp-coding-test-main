<?php

namespace App\Mail;

use App\Models\Event;
use App\Models\EventAttendee;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AttendeeConfirmed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly EventAttendee $attendee,
        public readonly Event $event,
    ) {}

    public function envelope(): Envelope
    {
        /** @var array<string, mixed> $payload */
        $payload = $this->event->payload ?? [];
        $title = is_string($payload['name'] ?? null) ? $payload['name'] : 'Event';

        return new Envelope(
            subject: "You're registered: {$title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.attendee-confirmed',
        );
    }
}
