<x-mail::message>
# Don't forget — your event is coming up!

Hi {{ $attendee->name }},

This is a reminder that **{{ $event->payload['name'] ?? 'your event' }}** starts in **{{ $timeframe }}**.

<x-mail::panel>
**When:** {{ \Carbon\Carbon::createFromTimestamp($event->payload['schedule']['starts_at'] ?? 0)->format('l, F j, Y \a\t g:i A T') }}

**Where:** {{ $event->payload['venue']['name'] ?? '' }}

**Type:** {{ ucfirst($event->type) }}
</x-mail::panel>

See you soon!

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
