<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature tests for the Campus Event Registration and Ticketing System.
 *
 * WARNING: RefreshDatabase wipes the database that the tests use.
 * Before running, make sure phpunit.xml uses SQLite in memory (or a separate
 * test database), NOT the real campus_events database.
 */
class CampusEventsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The pages use @vite. This avoids needing public/build for the tests.
        $this->withoutVite();
    }

    private function makeUser(string $role): User
    {
        $user = User::factory()->create();
        $user->role = $role; // role is not mass assignable, so it is set directly
        $user->save();

        return $user;
    }

    private function makeEvent(User $organizer, array $overrides = []): Event
    {
        return Event::create(array_merge([
            'organizer_id' => $organizer->id,
            'title' => 'TEST Event',
            'description' => 'Test description',
            'venue' => 'Room 1',
            'event_date' => now()->addDays(5),
            'capacity' => 2,
            'status' => Event::STATUS_APPROVED,
        ], $overrides));
    }

    private function makeRegistration(Event $event, User $attendee, string $status = Registration::STATUS_REGISTERED): Registration
    {
        return Registration::create([
            'event_id' => $event->id,
            'user_id' => $attendee->id,
            'ticket_code' => (string) \Illuminate\Support\Str::uuid(),
            'status' => $status,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/organizer/events')->assertRedirect('/login');
        $this->get('/admin/events')->assertRedirect('/login');
        $this->get('/attendee/events')->assertRedirect('/login');
    }

    public function test_wrong_role_gets_403(): void
    {
        $attendee = $this->makeUser('attendee');
        $organizer = $this->makeUser('organizer');
        $admin = $this->makeUser('admin');

        $this->actingAs($attendee)->get('/organizer/events')->assertForbidden();
        $this->actingAs($attendee)->get('/admin/events')->assertForbidden();
        $this->actingAs($organizer)->get('/attendee/events')->assertForbidden();
        $this->actingAs($organizer)->get('/admin/events')->assertForbidden();
        $this->actingAs($admin)->get('/organizer/events')->assertForbidden();
    }

    public function test_new_event_starts_as_pending_and_admin_can_approve_it(): void
    {
        $organizer = $this->makeUser('organizer');
        $admin = $this->makeUser('admin');

        $this->actingAs($organizer)->post('/organizer/events', [
            'title' => 'TEST Created Event',
            'description' => 'Created by test',
            'venue' => 'Hall',
            'event_date' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'capacity' => 10,
        ])->assertRedirect(route('organizer.events.index'));

        $event = Event::where('title', 'TEST Created Event')->firstOrFail();
        $this->assertSame(Event::STATUS_PENDING, $event->status);

        $this->actingAs($admin)
            ->patch(route('admin.events.approve', $event))
            ->assertSessionHas('status', 'Event approved successfully.');

        $this->assertSame(Event::STATUS_APPROVED, $event->fresh()->status);
    }

    public function test_attendee_cannot_see_a_pending_event(): void
    {
        $organizer = $this->makeUser('organizer');
        $attendee = $this->makeUser('attendee');
        $event = $this->makeEvent($organizer, ['status' => Event::STATUS_PENDING]);

        $this->actingAs($attendee)
            ->get(route('attendee.events.show', $event))
            ->assertNotFound();
    }

    public function test_attendee_can_register_and_gets_a_ticket_code(): void
    {
        $organizer = $this->makeUser('organizer');
        $attendee = $this->makeUser('attendee');
        $event = $this->makeEvent($organizer);

        $this->actingAs($attendee)
            ->post(route('attendee.events.register', $event))
            ->assertSessionHas('status', 'You are registered for this event.');

        $registration = Registration::where('event_id', $event->id)
            ->where('user_id', $attendee->id)
            ->firstOrFail();

        $this->assertSame(Registration::STATUS_REGISTERED, $registration->status);
        $this->assertNotEmpty($registration->ticket_code);
    }

    public function test_duplicate_registration_is_refused(): void
    {
        $organizer = $this->makeUser('organizer');
        $attendee = $this->makeUser('attendee');
        $event = $this->makeEvent($organizer);

        $this->actingAs($attendee)->post(route('attendee.events.register', $event));
        $this->actingAs($attendee)
            ->post(route('attendee.events.register', $event))
            ->assertSessionHas('error', 'You are already registered for this event.');

        $this->assertSame(1, Registration::where('event_id', $event->id)->count());
    }

    public function test_full_event_refuses_registration(): void
    {
        $organizer = $this->makeUser('organizer');
        $event = $this->makeEvent($organizer, ['capacity' => 1]);
        $this->makeRegistration($event, $this->makeUser('attendee'));

        $late = $this->makeUser('attendee');

        $this->actingAs($late)
            ->post(route('attendee.events.register', $event))
            ->assertSessionHas('error', 'This event is full. No seats are currently available.');

        $this->assertSame(1, Registration::where('event_id', $event->id)->count());
    }

    public function test_cancel_frees_the_seat_and_register_again_reuses_the_row(): void
    {
        $organizer = $this->makeUser('organizer');
        $attendee = $this->makeUser('attendee');
        $event = $this->makeEvent($organizer, ['capacity' => 1]);
        $registration = $this->makeRegistration($event, $attendee);
        $oldCode = $registration->ticket_code;

        $this->actingAs($attendee)
            ->patch(route('attendee.registrations.cancel', $registration))
            ->assertSessionHas('status', 'Your registration was cancelled.');

        $this->assertSame(Registration::STATUS_CANCELLED, $registration->fresh()->status);

        $this->actingAs($attendee)->post(route('attendee.events.register', $event));

        $this->assertSame(1, Registration::where('event_id', $event->id)->where('user_id', $attendee->id)->count());
        $fresh = $registration->fresh();
        $this->assertSame(Registration::STATUS_REGISTERED, $fresh->status);
        $this->assertNotSame($oldCode, $fresh->ticket_code);
    }

    public function test_attendee_cannot_open_or_cancel_another_students_registration(): void
    {
        $organizer = $this->makeUser('organizer');
        $owner = $this->makeUser('attendee');
        $other = $this->makeUser('attendee');
        $event = $this->makeEvent($organizer);
        $registration = $this->makeRegistration($event, $owner);

        $this->actingAs($other)->get(route('attendee.registrations.ticket', $registration))->assertForbidden();
        $this->actingAs($other)->patch(route('attendee.registrations.cancel', $registration))->assertForbidden();
    }

    public function test_check_in_works_once_and_second_scan_is_refused(): void
    {
        $organizer = $this->makeUser('organizer');
        $attendee = $this->makeUser('attendee');
        $event = $this->makeEvent($organizer);
        $registration = $this->makeRegistration($event, $attendee);

        $this->actingAs($organizer)
            ->post(route('organizer.events.checkin.store', $event), ['ticket_code' => $registration->ticket_code])
            ->assertSessionHas('success');

        $this->assertSame(Registration::STATUS_CHECKED_IN, $registration->fresh()->status);
        $this->assertNotNull($registration->fresh()->checked_in_at);

        $this->actingAs($organizer)
            ->post(route('organizer.events.checkin.store', $event), ['ticket_code' => $registration->ticket_code])
            ->assertSessionHas('error');

        $this->assertSame(1, Registration::where('status', Registration::STATUS_CHECKED_IN)->count());
    }

    public function test_check_in_refuses_unknown_and_cancelled_tickets(): void
    {
        $organizer = $this->makeUser('organizer');
        $attendee = $this->makeUser('attendee');
        $event = $this->makeEvent($organizer);
        $cancelled = $this->makeRegistration($event, $attendee, Registration::STATUS_CANCELLED);

        $this->actingAs($organizer)
            ->post(route('organizer.events.checkin.store', $event), ['ticket_code' => 'not-a-real-code'])
            ->assertSessionHas('error', 'Invalid ticket. No registration with this code was found for this event.');

        $this->actingAs($organizer)
            ->post(route('organizer.events.checkin.store', $event), ['ticket_code' => $cancelled->ticket_code])
            ->assertSessionHas('error', 'This registration was cancelled. The ticket is not valid.');

        $this->assertSame(Registration::STATUS_CANCELLED, $cancelled->fresh()->status);
    }

    public function test_another_organizer_gets_403_on_check_in_report_and_export(): void
    {
        $owner = $this->makeUser('organizer');
        $stranger = $this->makeUser('organizer');
        $event = $this->makeEvent($owner);

        $this->actingAs($stranger)->get(route('organizer.events.checkin.show', $event))->assertForbidden();
        $this->actingAs($stranger)->get(route('organizer.events.report.show', $event))->assertForbidden();
        $this->actingAs($stranger)->get(route('organizer.events.report.export', $event))->assertForbidden();
    }

    public function test_csv_export_has_header_no_ticket_code_and_protects_formulas(): void
    {
        $organizer = $this->makeUser('organizer');
        $attendee = $this->makeUser('attendee');
        $attendee->name = '=1+1';
        $attendee->save();
        $event = $this->makeEvent($organizer);
        $registration = $this->makeRegistration($event, $attendee);

        $response = $this->actingAs($organizer)->get(route('organizer.events.report.export', $event));

        $response->assertOk();
        $this->assertStringContainsString(
            'attendance-event-'.$event->id.'.csv',
            (string) $response->headers->get('content-disposition')
        );

        $csv = $response->streamedContent();

        $this->assertStringContainsString('No,"Student name","Student email",Status,"Registered at","Checked in at"', $csv);
        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringNotContainsString($registration->ticket_code, $csv);
    }

    public function test_report_is_not_available_for_a_pending_event(): void
    {
        $organizer = $this->makeUser('organizer');
        $event = $this->makeEvent($organizer, ['status' => Event::STATUS_PENDING]);

        $this->actingAs($organizer)
            ->get(route('organizer.events.report.show', $event))
            ->assertRedirect(route('organizer.events.index'))
            ->assertSessionHas('error', 'Reports are only available for approved or closed events.');
    }

    public function test_cannot_register_for_a_pending_or_past_event(): void
    {
        $organizer = $this->makeUser('organizer');
        $attendee = $this->makeUser('attendee');
        $pending = $this->makeEvent($organizer, ['status' => Event::STATUS_PENDING]);
        $past = $this->makeEvent($organizer, ['event_date' => now()->subDay()]);

        $this->actingAs($attendee)
            ->post(route('attendee.events.register', $pending))
            ->assertSessionHas('error', 'This event is not open for registration.');

        $this->actingAs($attendee)
            ->post(route('attendee.events.register', $past))
            ->assertSessionHas('error', 'This event has already started or finished. Registration is closed.');

        $this->assertSame(0, Registration::count());
    }
}
