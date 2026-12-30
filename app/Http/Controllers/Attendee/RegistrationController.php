<?php

namespace App\Http\Controllers\Attendee;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class RegistrationController extends Controller
{
    /**
     * My Registrations: all registrations of the logged-in student.
     */
    public function index(Request $request): View
    {
        // Most recently changed first, so a re-registered ticket appears at the top.
        $registrations = Registration::with('event')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(10);

        return view('attendee.registrations.index', compact('registrations'));
    }

    /**
     * Register the logged-in student for an event.
     * Nothing is read from the request body: the user, ticket code and status are set here.
     */
    public function store(Request $request, Event $event): RedirectResponse
    {
        $userId = $request->user()->id;
        $alreadyRegistered = 'You are already registered for this event.';

        try {
            $result = DB::transaction(function () use ($event, $userId, $alreadyRegistered) {
                // Lock the event row. A second registration for the same event waits here.
                $lockedEvent = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

                if ($lockedEvent->status !== Event::STATUS_APPROVED) {
                    return ['error', 'This event is not open for registration.'];
                }

                if (! $lockedEvent->event_date->isFuture()) {
                    return ['error', 'This event has already started or finished. Registration is closed.'];
                }

                // The row of this student for this event (at most one, because of the unique key).
                $registration = Registration::where('event_id', $lockedEvent->id)
                    ->where('user_id', $userId)
                    ->first();

                if ($registration && $registration->status !== Registration::STATUS_CANCELLED) {
                    return ['error', $alreadyRegistered];
                }

                // Fresh count, inside the transaction, after the lock.
                $activeCount = Registration::where('event_id', $lockedEvent->id)
                    ->where('status', '!=', Registration::STATUS_CANCELLED)
                    ->count();

                if ($activeCount >= $lockedEvent->capacity) {
                    return ['error', 'This event is full. No seats are currently available.'];
                }

                if ($registration) {
                    // Cancelled before: reuse the same row (the unique key allows only one row).
                    $registration->status = Registration::STATUS_REGISTERED;
                    $registration->checked_in_at = null;
                    $registration->ticket_code = (string) Str::uuid();
                    $registration->save();
                } else {
                    Registration::create([
                        'event_id' => $lockedEvent->id,
                        'user_id' => $userId,
                        'ticket_code' => (string) Str::uuid(),
                        'status' => Registration::STATUS_REGISTERED,
                        'checked_in_at' => null,
                    ]);
                }

                return ['status', 'You are registered for this event.'];
            });
        } catch (QueryException $e) {
            // Duplicate key on (event_id, user_id): the database safety net caught a double click.
            $isDuplicate = $e->getCode() === '23000'
                && ($e->errorInfo[1] ?? null) === 1062
                && str_contains($e->getMessage(), 'event_id_user_id');

            if ($isDuplicate) {
                return back()->with('error', $alreadyRegistered);
            }

            // Any other database error is unexpected: do not hide it.
            throw $e;
        }

        return back()->with($result[0], $result[1]);
    }

    /**
     * Cancel one of my registrations (the row is kept, only the status changes).
     */
    public function cancel(Request $request, Registration $registration): RedirectResponse
    {
        // Ownership: a student can cancel only his or her own registration.
        if ((int) $registration->user_id !== (int) $request->user()->id) {
            abort(403, 'This is not your registration.');
        }

        if ($registration->status !== Registration::STATUS_REGISTERED) {
            return back()->with('error', 'Only a registration with the status Registered can be cancelled.');
        }

        $registration->load('event');

        if (! $registration->event->event_date->isFuture()) {
            return back()->with('error', 'This event has already started or finished. You can no longer cancel.');
        }

        $registration->status = Registration::STATUS_CANCELLED;
        $registration->save();

        return back()->with('status', 'Your registration was cancelled.');
    }

    /**
     * Show the ticket (details + QR code) of one of my registrations.
     * The QR code contains only the ticket code.
     */
    public function ticket(Request $request, Registration $registration): View|RedirectResponse
    {
        // Ownership: a student can open only his or her own ticket.
        if ((int) $registration->user_id !== (int) $request->user()->id) {
            abort(403, 'This is not your ticket.');
        }

        // A cancelled ticket is no longer valid.
        if ($registration->status === Registration::STATUS_CANCELLED) {
            return redirect()->route('attendee.registrations.index')
                ->with('error', 'This registration has been cancelled. Its ticket is no longer valid.');
        }

        // Only these two statuses can show a ticket.
        $allowed = [Registration::STATUS_REGISTERED, Registration::STATUS_CHECKED_IN];

        if (! in_array($registration->status, $allowed, true)) {
            return redirect()->route('attendee.registrations.index')
                ->with('error', 'This ticket is not available.');
        }

        $registration->load('event');

        // Generated now, from the stored ticket code. Nothing is saved on disk or in the database.
        $qrCode = $this->makeQrCode($registration->ticket_code);

        return view('attendee.registrations.ticket', [
            'registration' => $registration,
            'event' => $registration->event,
            'studentName' => $request->user()->name,
            'qrCode' => $qrCode,
        ]);
    }

    /**
     * Make a QR code (SVG) from a text and return it as a base64 data URI for an <img> tag.
     */
    private function makeQrCode(string $text): string
    {
        // 260 pixels, 4 modules of white margin around the code (needed for reliable scanning).
        $renderer = new ImageRenderer(new RendererStyle(260, 4), new SvgImageBackEnd());
        $svg = (new Writer($renderer))->writeString($text);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
