<x-mail::message>
# You're registered!

Hi {{ $attendee->name }},

Great news — you're now on the attendee list for **{{ $event->payload['name'] ?? 'this event' }}**.

<x-mail::panel>
**When:** {{ \Carbon\Carbon::createFromTimestamp($event->payload['schedule']['starts_at'] ?? 0)->format('l, F j, Y \a\t g:i A T') }}

**Where:** {{ $event->payload['venue']['name'] ?? '' }}

**Type:** {{ ucfirst($event->type) }}
</x-mail::panel>

We'll send you a reminder 3 days before and again 24 hours before the event.

See you there!

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
