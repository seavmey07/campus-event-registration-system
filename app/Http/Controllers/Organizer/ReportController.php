<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    // The only values accepted for the ?status= filter (whitelist).
    private const FILTERS = ['all', 'registered', 'checked_in', 'cancelled'];

    /**
     * Attendance report of one event (summary numbers + table of registrations).
     */
    public function show(Request $request, Event $event): View|RedirectResponse
    {
        if ($redirect = $this->checkEvent($request, $event)) {
            return $redirect;
        }

        $status = $request->query('status');

        // The query string is user input. Accept only known values, otherwise show all.
        if (! in_array($status, self::FILTERS, true)) {
            $status = 'all';
        }

        // ONE query: how many registrations per status, for example ['registered' => 5, 'checked_in' => 3].
        $counts = $event->registrations()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $registered = (int) ($counts[Registration::STATUS_REGISTERED] ?? 0);
        $checkedIn = (int) ($counts[Registration::STATUS_CHECKED_IN] ?? 0);
        $cancelled = (int) ($counts[Registration::STATUS_CANCELLED] ?? 0);

        // Active = every status except cancelled.
        $active = (int) $counts->except(Registration::STATUS_CANCELLED)->sum();

        $seatsFree = max(0, $event->capacity - $active);

        // Attendance rate: checked in / active * 100 (cancelled are not in the denominator).
        $attendanceRate = $active > 0 ? round($checkedIn / $active * 100, 1) : 0.0;

        $query = $event->registrations()->with('user')->orderBy('id');

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $registrations = $query->paginate(20)->withQueryString();

        return view('organizer.events.report', compact(
            'event',
            'status',
            'registered',
            'checkedIn',
            'cancelled',
            'active',
            'seatsFree',
            'attendanceRate',
            'registrations'
        ));
    }

    /**
     * Download ALL registrations of the event as a CSV file.
     * The status filter of the report page is NOT used here.
     */
    public function export(Request $request, Event $event): StreamedResponse|RedirectResponse
    {
        // The export checks access by itself: a user can open this URL without the report page.
        if ($redirect = $this->checkEvent($request, $event)) {
            return $redirect;
        }

        $fileName = 'attendance-event-'.$event->id.'.csv';

        return response()->streamDownload(function () use ($event) {
            $output = fopen('php://output', 'w');

            // UTF-8 BOM: helps Excel to read Khmer and other non-English characters.
            fwrite($output, "\xEF\xBB\xBF");

            $this->writeRow($output, ['No', 'Student name', 'Student email', 'Status', 'Registered at', 'Checked in at']);

            // "No" is a row number (1, 2, 3, ...) over the whole file.
            $number = 0;

            // Read 200 registrations at a time, so a big event does not fill the memory.
            Registration::with('user')
                ->where('event_id', $event->id)
                ->chunkById(200, function ($registrations) use ($output, &$number) {
                    foreach ($registrations as $registration) {
                        $number++;

                        $this->writeRow($output, [
                            $number,
                            $this->safeCell($registration->user?->name),
                            $this->safeCell($registration->user?->email),
                            $registration->status,
                            $registration->created_at?->format('Y-m-d H:i:s'),
                            $registration->checked_in_at?->format('Y-m-d H:i:s'),
                        ]);
                    }
                });

            fclose($output);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Shared server checks. Stops with 403 when the event belongs to another organizer,
     * returns a redirect when the event is not approved or closed, and null when all is fine.
     */
    private function checkEvent(Request $request, Event $event): ?RedirectResponse
    {
        if ((int) $event->organizer_id !== (int) $request->user()->id) {
            abort(403, 'This is not your event.');
        }

        $allowed = [Event::STATUS_APPROVED, Event::STATUS_CLOSED];

        if (! in_array($event->status, $allowed, true)) {
            return redirect()->route('organizer.events.index')
                ->with('error', 'Reports are only available for approved or closed events.');
        }

        return null;
    }

    /**
     * Write one CSV line. Separator, quote and escape character are given explicitly.
     */
    private function writeRow($output, array $row): void
    {
        fputcsv($output, $row, ',', '"', '\\');
    }

    /**
     * Protect against CSV formula injection: a text that starts with = + - @ tab or
     * carriage return could be run as a formula by a spreadsheet, so a quote is put in front.
     */
    private function safeCell(?string $text): string
    {
        $text = (string) $text;

        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$text;
        }

        return $text;
    }
}
