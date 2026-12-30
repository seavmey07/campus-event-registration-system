<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    // The only values accepted for the ?status= filter (whitelist).
    private const FILTERS = ['pending', 'approved', 'rejected', 'closed', 'all'];

    /**
     * List events of all organizers, filtered by status (default: pending).
     */
    public function index(Request $request): View
    {
        $status = $request->query('status');

        // The query string is user input. Accept only known values, otherwise use pending.
        if (! in_array($status, self::FILTERS, true)) {
            $status = Event::STATUS_PENDING;
        }

        $query = Event::with('organizer')->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        // withQueryString() keeps ?status=... on page 2, 3, and so on.
        $events = $query->paginate(10)->withQueryString();

        return view('admin.events.index', compact('events', 'status'));
    }

    /**
     * Show the details of one event (any status).
     */
    public function show(Event $event): View
    {
        $event->load('organizer')->loadCount('registrations');

        return view('admin.events.show', compact('event'));
    }

    /**
     * Approve a pending event whose date is still in the future.
     */
    public function approve(Event $event): RedirectResponse
    {
        if ($event->status !== Event::STATUS_PENDING) {
            return $this->notPendingError($event);
        }

        if ($event->event_date->isPast()) {
            return redirect()
                ->route('admin.events.show', $event)
                ->with('error', 'Past events cannot be approved.');
        }

        $event->status = Event::STATUS_APPROVED;
        $event->save();

        return redirect()
            ->route('admin.events.index')
            ->with('status', 'Event approved successfully.');
    }

    /**
     * Reject a pending event (a past event may also be rejected).
     */
    public function reject(Event $event): RedirectResponse
    {
        if ($event->status !== Event::STATUS_PENDING) {
            return $this->notPendingError($event);
        }

        $event->status = Event::STATUS_REJECTED;
        $event->save();

        return redirect()
            ->route('admin.events.index')
            ->with('status', 'Event rejected.');
    }

    /**
     * Same answer for approve and reject when the event is not pending any more.
     * This is a state conflict (for example two admins), so it is a message and not a 403.
     */
    private function notPendingError(Event $event): RedirectResponse
    {
        return redirect()
            ->route('admin.events.show', $event)
            ->with('error', 'This event is no longer pending and cannot be reviewed again.');
    }
}
