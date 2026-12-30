<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * List only the events of the logged-in organizer (10 per page).
     */
    public function index(): View
    {
        $events = Event::where('organizer_id', auth()->id())
            ->withCount('registrations')
            ->latest()
            ->paginate(10);

        return view('organizer.events.index', compact('events'));
    }

    /**
     * Show the form for a new event.
     */
    public function create(): View
    {
        return view('organizer.events.create');
    }

    /**
     * Validate and save a new event.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        // organizer_id is filled from the logged-in user by the relationship.
        // status is always pending. Neither value is read from the form.
        $request->user()->organizedEvents()->create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'venue' => $validated['venue'] ?? null,
            'event_date' => $validated['event_date'],
            'capacity' => $validated['capacity'],
            'status' => Event::STATUS_PENDING,
        ]);

        return redirect()
            ->route('organizer.events.index')
            ->with('status', 'Event created successfully. It is waiting for admin approval.');
    }

    /**
     * Show the form to edit an event (only pending or rejected events).
     */
    public function edit(Event $event): View
    {
        $this->checkOwner($event);
        $this->checkEditable($event);

        return view('organizer.events.edit', compact('event'));
    }

    /**
     * Validate and update an event (only pending or rejected events).
     */
    public function update(Request $request, Event $event): RedirectResponse
    {
        $this->checkOwner($event);
        $this->checkEditable($event);

        $validated = $request->validate($this->rules());

        $event->title = $validated['title'];
        $event->description = $validated['description'] ?? null;
        $event->venue = $validated['venue'] ?? null;
        $event->event_date = $validated['event_date'];
        $event->capacity = $validated['capacity'];

        // A rejected event goes back to pending so the admin can review it again.
        if ($event->status === Event::STATUS_REJECTED) {
            $event->status = Event::STATUS_PENDING;
        }

        $event->save();

        return redirect()
            ->route('organizer.events.index')
            ->with('status', 'Event updated successfully.');
    }

    /**
     * Delete an event only if nobody has registered for it.
     */
    public function destroy(Event $event): RedirectResponse
    {
        $this->checkOwner($event);

        // Deleting an event would also delete its registrations (cascade), so we stop here.
        if ($event->registrations()->exists()) {
            return redirect()
                ->route('organizer.events.index')
                ->with('error', 'This event has registrations, so it cannot be deleted. Use Close instead.');
        }

        $event->delete();

        return redirect()
            ->route('organizer.events.index')
            ->with('status', 'Event deleted successfully.');
    }

    /**
     * Close an approved event.
     */
    public function close(Event $event): RedirectResponse
    {
        $this->checkOwner($event);

        abort_unless($event->status === Event::STATUS_APPROVED, 403, 'Only approved events can be closed.');

        $event->status = Event::STATUS_CLOSED;
        $event->save();

        return redirect()
            ->route('organizer.events.index')
            ->with('status', 'Event closed successfully.');
    }

    /**
     * Validation rules used by store() and update().
     */
    private function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'venue' => ['nullable', 'string', 'max:200'],
            'event_date' => ['required', 'date', 'after:now'],
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'],
        ];
    }

    /**
     * Only the owner of the event may continue. Otherwise HTTP 403.
     */
    private function checkOwner(Event $event): void
    {
        abort_unless((int) $event->organizer_id === (int) auth()->id(), 403, 'This is not your event.');
    }

    /**
     * Only pending or rejected events may be edited. Otherwise HTTP 403.
     */
    private function checkEditable(Event $event): void
    {
        abort_unless(
            in_array($event->status, [Event::STATUS_PENDING, Event::STATUS_REJECTED], true),
            403,
            'Approved or closed events cannot be edited.'
        );
    }
}
