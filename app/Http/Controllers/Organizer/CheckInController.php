<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckInController extends Controller
{
    /**
     * Show the check-in page of one event (numbers + the form).
     */
    public function show(Request $request, Event $event): View|RedirectResponse
    {
        if ($redirect = $this->checkEvent($request, $event)) {
            return $redirect;
        }

        // Active = not cancelled. Checked in = status checked_in.
        $activeCount = $event->registrations()
            ->where('status', '!=', Registration::STATUS_CANCELLED)
            ->count();

        $checkedInCount = $event->registrations()
            ->where('status', Registration::STATUS_CHECKED_IN)
            ->count();

        return view('organizer.events.checkin', compact('event', 'activeCount', 'checkedInCount'));
    }

    /**
     * Check in one student with a ticket code.
     * The only input from the form is ticket_code.
     */
    public function store(Request $request, Event $event): RedirectResponse
    {
        if ($redirect = $this->checkEvent($request, $event)) {
            return $redirect;
        }

        // A scanner may add spaces or a line break around the code: remove them before validating.
        $request->merge(['ticket_code' => trim((string) $request->input('ticket_code'))]);

        $validated = $request->validate([
            'ticket_code' => ['required', 'string', 'max:64'],
        ]);

        // The code AND this event must match. Unknown codes, codes of other events and old
        // codes (before a re-registration) all give the same answer: not found.
        $registration = Registration::with('user')
            ->where('event_id', $event->id)
            ->where('ticket_code', $validated['ticket_code'])
            ->first();

        if (! $registration) {
            return $this->backToCheckIn($event)
                ->with('error', 'Invalid ticket. No registration with this code was found for this event.');
        }

        if ($registration->status === Registration::STATUS_REGISTERED) {
            // One atomic UPDATE: it changes the row only if the status is STILL "registered".
            $affectedRows = Registration::where('id', $registration->id)
                ->where('status', Registration::STATUS_REGISTERED)
                ->update([
                    'status' => Registration::STATUS_CHECKED_IN,
                    'checked_in_at' => now(),
                ]);

            if ($affectedRows === 1) {
                return $this->backToCheckIn($event)
                    ->with('success', 'Checked in: '.$registration->user?->name)
                    ->with('success_time', now()->format('H:i, d M Y'));
            }

            // 0 rows: another request changed this ticket a moment ago. Read the row again.
            $registration->refresh()->load('user');
        }

        // Here the ticket is cancelled or already checked in.
        return $this->backToCheckIn($event)->with('error', $this->refusalMessage($registration));
    }

    /**
     * Server checks for both methods. Returns a redirect when the event is in the wrong state,
     * stops with 403 when the event belongs to another organizer, and returns null when all is fine.
     */
    private function checkEvent(Request $request, Event $event): ?RedirectResponse
    {
        if ((int) $event->organizer_id !== (int) $request->user()->id) {
            abort(403, 'This is not your event.');
        }

        $allowed = [Event::STATUS_APPROVED, Event::STATUS_CLOSED];

        if (! in_array($event->status, $allowed, true)) {
            return redirect()->route('organizer.events.index')
                ->with('error', 'Check-in is only available for approved or closed events.');
        }

        return null;
    }

    private function backToCheckIn(Event $event): RedirectResponse
    {
        return redirect()->route('organizer.events.checkin.show', $event);
    }

    private function refusalMessage(Registration $registration): string
    {
        if ($registration->status === Registration::STATUS_CANCELLED) {
            return 'This registration was cancelled. The ticket is not valid.';
        }

        if ($registration->status === Registration::STATUS_CHECKED_IN) {
            $time = $registration->checked_in_at?->format('H:i, d M Y') ?? 'an unknown time';
            $name = $registration->user?->name ?? 'unknown student';

            return 'This ticket has already been used. Checked in at '.$time.' ('.$name.').';
        }

        return 'This ticket cannot be checked in.';
    }
}
