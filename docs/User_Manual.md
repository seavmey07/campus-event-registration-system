# User Manual

Campus Event Registration and Ticketing System

Screenshots are placeholders. Add your own screenshots at each marked place.

## 1. Guest

1. Open the application in the browser (local address shown by `php artisan serve`, normally http://127.0.0.1:8000). The landing page shows the project name and Log in and Register links.
2. To create an account, click Register, fill in the form and submit. A new account is always an attendee. Organizer and admin accounts are created by the system (demo accounts).
3. To log in, click Log in, enter email and password and submit. Each role opens its own dashboard.
4. To leave, use Log out in the user menu.

Pages of another role show a 403 (forbidden) page.

Screenshot: [Add screenshot of the registration or login page here]

## 2. Attendee

1. Log in with an attendee account. The attendee dashboard opens.
2. Browse events: click Browse events. The list shows approved events that have not started yet, soonest first. A tag shows Registered or Full where it applies.
   Screenshot: [Add screenshot of the relevant page here]
3. Open event details: click an event. The page shows the details and the free seats.
4. Register: click Register. Success message: "You are registered for this event."
   Screenshot: [Add screenshot of the relevant page here]
5. Capacity and duplicate messages:
   - Full: "This event is full. No seats are currently available."
   - Already registered: "You are already registered for this event."
   - Not approved: "This event is not open for registration."
   - Started or past: "This event has already started or finished. Registration is closed."
   A pending, rejected or closed event cannot be opened by an attendee (404 page).
6. Open My registrations: click My registrations in the menu. Each row shows the event, ticket code and status (Registered, Checked in or Cancelled).
   Screenshot: [Add screenshot of the relevant page here]
7. Cancel: click Cancel on a registration with the status Registered. Message: "Your registration was cancelled." The seat is free again. Cancel is refused after the event has started ("This event has already started or finished. You can no longer cancel.") and for a registration that is not Registered ("Only a registration with the status Registered can be cancelled.").
8. Register again after cancellation: open the event and click Register. The same registration is reactivated with a new ticket code. The old ticket code and QR code no longer work.
9. Open a QR ticket: in My registrations click View ticket. The page shows the event, the attendee, the ticket code and the QR code ("Show this QR code at the entrance."). A cancelled registration shows: "This registration has been cancelled. Its ticket is no longer valid."
   Screenshot: [Add screenshot of the relevant page here]
10. Print a ticket: on the ticket page click Print ticket. The menu and buttons are hidden in the print preview.

## 3. Organizer

1. Log in with an organizer account.
2. Create an event: click Create event. Fill in Title (required), Description, Venue, Date and time (must be in the future) and Capacity (1 to 10000). Save.
   Screenshot: [Add screenshot of the relevant page here]
3. Pending status: after saving you see "Event created successfully. It is waiting for admin approval." The event is pending and invisible to attendees until an admin approves it.
4. Edit: only pending or rejected events can be edited. Message: "Event updated successfully." A rejected event goes back to pending after it is saved. Approved and closed events cannot be edited (403).
5. Close an approved event: in My events click Close. Message: "Event closed successfully." Delete works only when nobody registered ("This event has registrations, so it cannot be deleted. Use Close instead.").
6. Open the check-in page: in My events click Check-in on an approved or closed event. The page shows the active registrations and the checked-in count.
   Screenshot: [Add screenshot of the relevant page here]
7. Enter a ticket code: the website uses a normal text input. A keyboard-style (USB) scanner types the code into the box, or you can paste or type the code. There is no in-browser camera scanner. Click Check in.
8. Check-in messages:
   - Success: "Checked in: NAME" with the time.
   - Duplicate: "This ticket has already been used. Checked in at HH:MM, DD Mon YYYY (name)."
   - Cancelled: "This registration was cancelled. The ticket is not valid."
   - Invalid or other event: "Invalid ticket. No registration with this code was found for this event."
   - Empty box: "The ticket code field is required."
   - Wrong event status: "Check-in is only available for approved or closed events."
9. Open the attendance report: in My events click Report. It shows registered-not-checked-in, checked in, cancelled, active, free seats and the attendance rate (checked in divided by active registrations; cancelled registrations are not counted). Reports are only available for approved or closed events.
   Screenshot: [Add screenshot of the relevant page here]
10. Filter the report: choose All, Registered, Checked in or Cancelled. The table has 20 rows per page.
11. Download a CSV file: click Download CSV. The file attendance-event-ID.csv contains all registrations (the filter is not applied) with the columns No, Student name, Student email, Status, Registered at, Checked in at. It contains no ticket codes.

## 4. Admin

1. Log in with an admin account.
2. Open the event review page: click Review events. The default list shows pending events. A status filter shows other statuses.
   Screenshot: [Add screenshot of the relevant page here]
3. View event details: click an event.
4. Approve: click Approve. Message: "Event approved successfully." A past event cannot be approved ("Past events cannot be approved.").
5. Reject: click Reject. Message: "Event rejected." No reason can be entered.
6. Resulting status: approved events become visible to attendees. Rejected events return to the organizer, who can edit them (they become pending again). An event that is no longer pending cannot be reviewed again: "This event is no longer pending and cannot be reviewed again."
   Screenshot: [Add screenshot of the relevant page here]
