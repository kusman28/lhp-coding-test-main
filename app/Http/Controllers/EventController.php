<?php

namespace App\Http\Controllers;

use App\Mail\AttendeeConfirmed;
use App\Models\Event;
use App\Models\EventAttendee;
use App\Services\GeoService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function __construct(private readonly GeoService $geo) {}

    // -----------------------------------------------------------------------
    // Existing admin/data routes
    // -----------------------------------------------------------------------

    public function index(Request $request): Response
    {
        return Inertia::render('Events/Index', [
            'filters' => [
                'status' => $request->status,
                'from' => $request->input('from', '2023-01-01'),
            ],
            'statuses' => ['draft', 'published', 'cancelled', 'sold_out'],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        [$events, $stats] = $this->loadListing($request);

        return response()->json([
            'data' => $events->items(),
            'current_page' => $events->currentPage(),
            'last_page' => $events->lastPage(),
            'total' => $events->total(),
            'stats' => $stats,
        ]);
    }

    public function show(Event $event): Response
    {
        $event->load('user');

        return Inertia::render('Events/Show', [
            'event' => $event,
        ]);
    }

    public function showRegister(Event $event): Response
    {
        $event->load('images');

        return Inertia::render('Events/Register', [
            'event' => $this->formatForVisual($event),
        ]);
    }

    // -----------------------------------------------------------------------
    // Visual pages
    // -----------------------------------------------------------------------

    public function visualOne(Request $request): Response
    {
        return Inertia::render('Events/VisualOne', [
            'filters' => $this->parseVisualFilters($request),
            'types' => ['concert', 'conference', 'meetup', 'workshop', 'festival', 'sports', 'networking', 'exhibition'],
            'cities' => $this->geo->allCities(),
        ]);
    }

    public function visualTwo(Request $request): Response
    {
        return Inertia::render('Events/VisualTwo', [
            'filters' => $this->parseVisualFilters($request),
            'types' => ['concert', 'conference', 'meetup', 'workshop', 'festival', 'sports', 'networking', 'exhibition'],
            'cities' => $this->geo->allCities(),
        ]);
    }

    /**
     * JSON endpoint consumed by both visual pages via fetch().
     */
    public function visualData(Request $request): JsonResponse
    {
        $start = microtime(true);

        $query = Event::with('images')
            ->where('status', 'published')
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->when($request->from, fn ($q, $f) => $q->where('created_time', '>=', strtotime($f)))
            ->when($request->to, fn ($q, $t) => $q->where('created_time', '<=', strtotime($t) + 86399))
            ->when($request->city, function ($q, $city): void {
                $box = $this->geo->boundingBox($city);
                if ($box !== null) {
                    $q->whereBetween('latitude', [$box[0], $box[1]])
                        ->whereBetween('longitude', [$box[2], $box[3]]);
                }
            })
            ->orderBy('created_time');

        $events = $query->paginate(20)->withQueryString();

        $items = $events->map(fn (Event $e) => $this->formatForVisual($e))->all();

        return response()->json([
            'data' => $items,
            'current_page' => $events->currentPage(),
            'last_page' => $events->lastPage(),
            'total' => $events->total(),
            'ms' => (int) round((microtime(true) - $start) * 1000),
        ]);
    }

    // -----------------------------------------------------------------------
    // Attendee registration
    // -----------------------------------------------------------------------

    /**
     * @throws ValidationException
     */
    public function storeAttendee(Request $request, Event $event): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $attendee = EventAttendee::firstOrCreate(
            ['event_id' => $event->id, 'email' => $validated['email']],
            ['name' => $validated['name'], 'registered_at' => now()],
        );

        if ($attendee->wasRecentlyCreated) {
            Mail::to($attendee->email)->queue(new AttendeeConfirmed($attendee, $event));
        }

        return response()->json([
            'message' => $attendee->wasRecentlyCreated
                ? 'You have been registered. Check your inbox for a confirmation email.'
                : 'You are already registered for this event.',
            'already_registered' => ! $attendee->wasRecentlyCreated,
        ]);
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /**
     * @return array{0: LengthAwarePaginator, 1: array{ms: int, bytes: int}}
     */
    private function loadListing(Request $request): array
    {
        $start = microtime(true);

        $events = Event::with('user')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('created_time')
            ->paginate(50)
            ->withQueryString();

        $stats = [
            'ms' => (int) round((microtime(true) - $start) * 1000),
            'bytes' => strlen((string) json_encode($events->items())),
        ];

        return [$events, $stats];
    }

    /**
     * @return array<string, string|null>
     */
    private function parseVisualFilters(Request $request): array
    {
        return [
            'type' => $request->input('type'),
            'from' => $request->input('from'),
            'to' => $request->input('to'),
            'city' => $request->input('city'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatForVisual(Event $event): array
    {
        /** @var array<string, mixed> $payload */
        $payload = $event->payload ?? [];

        /** @var array<string, mixed> $schedule */
        $schedule = is_array($payload['schedule'] ?? null) ? $payload['schedule'] : [];

        /** @var array<string, mixed> $pricing */
        $pricing = is_array($payload['pricing'] ?? null) ? $payload['pricing'] : [];

        /** @var array<string, mixed> $venue */
        $venueData = is_array($payload['venue'] ?? null) ? $payload['venue'] : [];

        $location = ($event->latitude !== null && $event->longitude !== null)
            ? $this->geo->resolve($event->latitude, $event->longitude)
            : 'Unknown Location';

        return [
            'id' => $event->id,
            'type' => $event->type,
            'status' => $event->status,
            'title' => is_string($payload['name'] ?? null) ? $payload['name'] : 'Untitled Event',
            'description' => is_string($payload['description'] ?? null) ? $payload['description'] : '',
            'organizer' => is_string(($payload['organizer'] ?? [])['name'] ?? null) ? $payload['organizer']['name'] : '',
            'venue' => is_string($venueData['name'] ?? null) ? $venueData['name'] : '',
            'location' => $location,
            'latitude' => $event->latitude,
            'longitude' => $event->longitude,
            'starts_at' => (int) ($schedule['starts_at'] ?? 0),
            'ends_at' => (int) ($schedule['ends_at'] ?? 0),
            'min_price' => is_string($pricing['min_price'] ?? null) ? $pricing['min_price'] : '0',
            'currency' => is_string($pricing['currency'] ?? null) ? $pricing['currency'] : 'USD',
            'capacity' => (int) ($venueData['capacity'] ?? 0),
            'tags' => is_array($payload['tags'] ?? null) ? $payload['tags'] : [],
            'images' => $event->images->map(fn ($img) => [
                'id' => $img->id,
                'path' => $img->path,
                'order' => $img->order,
            ])->all(),
            'attendee_count' => $event->attendees()->count(),
        ];
    }
}
