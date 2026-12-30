<?php

namespace App\Http\Controllers\Attendee;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * List approved events that have not started yet (soonest first).
     */
    public function index(Request $request): View
    {
        $userId = $request->user()->id;

        $events = Event::query()
            // 1. Load the organizer of all events in one extra query.
            ->with('organizer')
            // 2. Count the active registrations (status is not cancelled) inside the same query.
            ->withCount([
                'registrations as active_registrations_count' => function ($query) {
                    $query->where('status', '!=', Registration::STATUS_CANCELLED);
                },
            ])
            // 3. Load ONLY the registrations of the logged-in student (not of everybody).
            ->with([
                'registrations' => function ($query) use ($userId) {
                    $query->where('user_id', $userId)
                        ->where('status', '!=', Registration::STATUS_CANCELLED);
                },
            ])
            ->where('status', Event::STATUS_APPROVED)
            ->where('event_date', '>', now())
            ->orderBy('event_date')
            ->orderBy('id')
            ->paginate(9);

        return view('attendee.events.index', compact('events'));
    }

    /**
     * Show one approved event. Other statuses give a 404 page.
     */
    public function show(Request $request, Event $event): View
    {
        // Pending, rejected and closed events must not be visible to attendees.
        abort_unless($event->status === Event::STATUS_APPROVED, 404);

        $event->load('organizer');

        $activeCount = $event->registrations()
            ->where('status', '!=', Registration::STATUS_CANCELLED)
            ->count();

        // The active registration of this student for this event (or null).
        $myRegistration = $event->registrations()
            ->where('user_id', $request->user()->id)
            ->where('status', '!=', Registration::STATUS_CANCELLED)
            ->first();

        $seatsLeft = max(0, $event->capacity - $activeCount);
        $hasStarted = ! $event->event_date->isFuture();

        return view('attendee.events.show', compact(
            'event',
            'activeCount',
            'seatsLeft',
            'myRegistration',
            'hasStarted'
        ));
    }
}
