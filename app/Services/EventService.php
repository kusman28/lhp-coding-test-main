<?php

namespace App\Services;

use App\Http\Requests\Events\EventListingRequest;
use App\Http\Requests\Events\VisualDataRequest;
use App\Mail\AttendeeConfirmed;
use App\Models\Event;
use App\Models\EventAttendee;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Mail;

class EventService
{
    public const EVENT_TYPES = [
        'concert', 'conference', 'meetup', 'workshop',
        'festival', 'sports', 'networking', 'exhibition',
    ];

    public function __construct(private readonly GeoService $geo) {}

    /**
     * @return array{0: LengthAwarePaginator, 1: array{ms: int, bytes: int}}
     */
    public function listing(EventListingRequest $request): array
    {
        $start = microtime(true);

        $events = Event::with('user')
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('created_time')
            ->paginate(50)
            ->withQueryString();

        $stats = [
            'ms' => (int) round((microtime(true) - $start) * 1000),
            'bytes' => \strlen((string) \json_encode($events->items())),
        ];

        return [$events, $stats];
    }

    public function visualQuery(VisualDataRequest $request): LengthAwarePaginator
    {
        return Event::with('images')
            ->where('status', 'published')
            ->when($request->input('type'), fn ($q, $t) => $q->where('type', $t))
            ->when($request->input('from'), fn ($q, $f) => $q->where('created_time', '>=', \strtotime($f)))
            ->when($request->input('to'), fn ($q, $t) => $q->where('created_time', '<=', \strtotime($t) + 86399))
            ->when($request->input('city'), function ($q, string $city): void {
                $box = $this->geo->boundingBox($city);
                if ($box !== null) {
                    $q->whereBetween('latitude', [$box[0], $box[1]])
                        ->whereBetween('longitude', [$box[2], $box[3]]);
                }
            })
            ->orderBy('created_time')
            ->paginate(20)
            ->withQueryString();
    }

    /**
     * @return array<string, string|null>
     */
    public function parseVisualFilters(VisualDataRequest $request): array
    {
        return [
            'type' => $request->input('type'),
            'from' => $request->input('from'),
            'to' => $request->input('to'),
            'city' => $request->input('city'),
        ];
    }

    /**
     * @return list<string>
     */
    public function allCities(): array
    {
        return $this->geo->allCities();
    }

    /**
     * @return array<string, mixed>
     */
    public function formatForVisual(Event $event): array
    {
        /** @var array<string, mixed> $payload */
        $payload = $event->payload ?? [];

        /** @var array<string, mixed> $schedule */
        $schedule = \is_array($payload['schedule'] ?? null) ? $payload['schedule'] : [];

        /** @var array<string, mixed> $pricing */
        $pricing = \is_array($payload['pricing'] ?? null) ? $payload['pricing'] : [];

        /** @var array<string, mixed> $venueData */
        $venueData = \is_array($payload['venue'] ?? null) ? $payload['venue'] : [];

        $location = ($event->latitude !== null && $event->longitude !== null)
            ? $this->geo->resolve($event->latitude, $event->longitude)
            : 'Unknown Location';

        return [
            'id' => $event->id,
            'type' => $event->type,
            'status' => $event->status,
            'title' => \is_string($payload['name'] ?? null) ? $payload['name'] : 'Untitled Event',
            'description' => \is_string($payload['description'] ?? null) ? $payload['description'] : '',
            'organizer' => \is_string(($payload['organizer'] ?? [])['name'] ?? null) ? $payload['organizer']['name'] : '',
            'venue' => \is_string($venueData['name'] ?? null) ? $venueData['name'] : '',
            'location' => $location,
            'latitude' => $event->latitude,
            'longitude' => $event->longitude,
            'starts_at' => (int) ($schedule['starts_at'] ?? 0),
            'ends_at' => (int) ($schedule['ends_at'] ?? 0),
            'min_price' => \is_string($pricing['min_price'] ?? null) ? $pricing['min_price'] : '0',
            'currency' => \is_string($pricing['currency'] ?? null) ? $pricing['currency'] : 'USD',
            'capacity' => (int) ($venueData['capacity'] ?? 0),
            'tags' => \is_array($payload['tags'] ?? null) ? $payload['tags'] : [],
            'images' => $event->images->map(fn ($img) => [
                'id' => $img->id,
                'path' => $img->path,
                'order' => $img->order,
            ])->all(),
            'attendee_count' => $event->attendees()->count(),
        ];
    }

    public function registerAttendee(Event $event, string $name, string $email): EventAttendee
    {
        $attendee = EventAttendee::firstOrCreate(
            ['event_id' => $event->id, 'email' => $email],
            ['name' => $name, 'registered_at' => now()],
        );

        if ($attendee->wasRecentlyCreated) {
            Mail::to($attendee->email)->queue(new AttendeeConfirmed($attendee, $event));
        }

        return $attendee;
    }
}
