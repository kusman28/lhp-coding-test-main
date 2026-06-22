<?php

namespace App\Http\Controllers;

use App\Http\Requests\Events\EventListingRequest;
use App\Http\Requests\Events\StoreAttendeeRequest;
use App\Http\Requests\Events\VisualDataRequest;
use App\Models\Event;
use App\Services\EventService;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function __construct(private readonly EventService $events)
    {
    }

    public function index(EventListingRequest $request): Response
    {
        return Inertia::render('Events/Index', [
            'filters' => [
                'status' => $request->input('status'),
                'from' => $request->input('from', '2023-01-01'),
            ],
            'statuses' => ['draft', 'published', 'cancelled', 'sold_out'],
        ]);
    }

    public function data(EventListingRequest $request): JsonResponse
    {
        [$paginator, $stats] = $this->events->listing($request);

        return response()->json([
            'data' => $paginator->items(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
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
            'event' => $this->events->formatForVisual($event),
        ]);
    }

    public function visualOne(VisualDataRequest $request): Response
    {
        return Inertia::render('Events/VisualOne', [
            'filters' => $this->events->parseVisualFilters($request),
            'types' => EventService::EVENT_TYPES,
            'cities' => $this->events->allCities(),
        ]);
    }

    public function visualTwo(VisualDataRequest $request): Response
    {
        return Inertia::render('Events/VisualTwo', [
            'filters' => $this->events->parseVisualFilters($request),
            'types' => EventService::EVENT_TYPES,
            'cities' => $this->events->allCities(),
        ]);
    }

    public function visualData(VisualDataRequest $request): JsonResponse
    {
        $start = microtime(true);

        $paginator = $this->events->visualQuery($request);
        $items = collect($paginator->items())
            ->map(fn (Event $e) => $this->events->formatForVisual($e))
            ->all();

        return response()->json([
            'data' => $items,
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
            'ms' => (int) round((microtime(true) - $start) * 1000),
        ]);
    }

    public function storeAttendee(StoreAttendeeRequest $request, Event $event): JsonResponse
    {
        $attendee = $this->events->registerAttendee(
            $event,
            $request->input('name'),
            $request->input('email'),
        );

        return response()->json([
            'message' => $attendee->wasRecentlyCreated
                ? 'You have been registered. Check your inbox for a confirmation email.'
                : 'You are already registered for this event.',
            'already_registered' => ! $attendee->wasRecentlyCreated,
        ]);
    }
}
