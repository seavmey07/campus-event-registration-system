# Final Test Report

Project: Campus Event Registration and Ticketing System

Tester: ______________________

This report is a test plan. The Result and Date columns are empty on purpose: the tester fills them in after running each case. No case has been run or marked as passed by the author of this document.

## Test environment (fill in)

| Item | Value |
|---|---|
| PHP version | |
| Laravel version | |
| MySQL version | |
| Browser | |
| Operating system | |
| APP_DEBUG | |

## Checks run by the developer's assistant (Claude) in a Linux workspace

These checks were actually run. They are separate from the manual test cases below, whose Result columns are for you to fill in.

Environment used: PHP 8.3, Laravel 12.78, Breeze 2.4.3, bacon/bacon-qr-code 3.1.1, PHPUnit 11.5.58, SQLite (a temporary file and in memory), Node 22. The dependencies were resolved from GitHub because Packagist was blocked, so the project's `composer.lock` was NOT generated.

| Check | Status | Notes |
|---|---|---|
| PHP syntax of all PHP files | Passed | `php -l` |
| Route list (`php artisan route:list`) | Passed | 47 routes, controllers resolve |
| Route-to-controller and route-to-view consistency | Passed | |
| Configuration: `app.timezone` | Passed | Shows Asia/Phnom_Penh when `APP_TIMEZONE` is set |
| Migrations | Passed on SQLite | All 6 migrations ran. Not run on MySQL |
| Seeder (RoleUserSeeder) | Passed on SQLite | 3 demo accounts with the right roles |
| Blade templates compile (`view:cache`) | Passed | |
| Frontend `npm install` and `npm run build` | Passed | |
| Breeze default tests (24) | Passed | |
| `CampusEventsTest` (15 tests) | Passed | SQLite in memory |
| `CampusEventsPagesTest` (1 test, 41 assertions) | Passed | Every role's pages render with data; ticket page contains the QR image and the ticket code; check-in once, duplicate keeps the first timestamp; closed event still checks in; CSV has BOM and Khmer text; attendance rate 100.0%; registration cannot set role; timestamps use Asia/Phnom_Penh |
| App served with `php artisan serve` | Passed | Landing and login return 200; a guest is redirected from a protected page to login |
| Migrations and seeder on MySQL | Blocked | No MySQL server in the workspace |
| Real simultaneous requests (seat limit, double scan) | Blocked | Needs MySQL and a load tool |
| Throttle limit (HTTP 429) | Not tested | |
| Large CSV memory use | Not tested | |
| Phone or hardware QR scan | Not tested | Needs a physical device |
| Browser appearance, responsive menu, print preview, Excel opening the CSV | Not tested | Needs a real browser |
| composer.lock | Blocked | Packagist blocked in the workspace; run `composer install` on your computer |

Total automated result: 40 tests passed, 0 failed (SQLite).

## Status of the manual test cases

Every result cell below is empty. The manual cases need a real browser, so none is marked Pass, Fail or Blocked. Result values to use: Pass, Fail, Not run, Blocked (environment problem).

## Test cases

### A. Accounts and roles

| ID | Role | Scenario | Steps | Expected result | Result (Pass / Fail / Not run) | Date | Notes |
|---|---|---|---|---|---|---|---|
| T01 | Guest | Register an attendee | Open Register, fill the form, submit | Account created and the attendee dashboard opens | | | |
| T02 | Attendee | Log in and log out | Log out, log in again, log out | Login works, logout returns to the landing page | | | |
| T03 | Attendee | Verify the attendee role | Check the menu and the database (users.role) | Role is attendee; menu shows Browse events and My registrations | | | |
| T04 | Admin / Organizer | Verify demo accounts | Log in as admin@example.com and organizer@example.com | Each login works; roles are admin and organizer | | | |
| T05 | Any | Role-based dashboard redirect | Log in as each role, open /dashboard | Admin, organizer and attendee are sent to their own dashboard | | | |

### B. Organizer creates events

| ID | Role | Scenario | Steps | Expected result | Result (Pass / Fail / Not run) | Date | Notes |
|---|---|---|---|---|---|---|---|
| T06 | Organizer | Create an event, initial status | Create event with title, future date, capacity 2; also try empty title, past date, capacity 0 | Message 'Event created successfully. It is waiting for admin approval.'; status pending; invalid input shows validation errors and saves nothing | | | |
| T07 | Organizer | Edit an eligible event | Edit a pending event, save | Message 'Event updated successfully.' | | | |
| T08 | Organizer | Approved event cannot be edited | Open the edit URL of an approved event | 403 page | | | |
| T09 | Organizer | Close an approved event | Click Close on an approved event | Message 'Event closed successfully.'; status closed | | | |

### C. Admin review

| ID | Role | Scenario | Steps | Expected result | Result (Pass / Fail / Not run) | Date | Notes |
|---|---|---|---|---|---|---|---|
| T10 | Admin | View pending events | Open Review events | Pending events are listed by default | | | |
| T11 | Admin | Approve a pending event | Open the event details, click Approve | Message 'Event approved successfully.'; status approved | | | |
| T12 | Admin | Reject a pending event | Click Reject on another pending event | Message 'Event rejected.'; status rejected | | | |
| T13 | Attendee | Attendee cannot open admin pages | As attendee open /admin/events | 403 page | | | |

### D. Attendee browse and register

| ID | Role | Scenario | Steps | Expected result | Result (Pass / Fail / Not run) | Date | Notes |
|---|---|---|---|---|---|---|---|
| T14 | Attendee | Browse approved future events | Open Browse events | Approved future events are listed; pending ones are not | | | |
| T15 | Attendee | Open event details | Click an event | Details and free seats are shown | | | |
| T16 | Attendee | Register successfully | Click Register | Message 'You are registered for this event.' | | | |
| T17 | Attendee | Registration in My registrations | Open My registrations | Row with status Registered | | | |
| T18 | Attendee | Capacity 1 event | Create and approve an event with capacity 1; register attendee A | A is registered; seats left is 0 | | | |
| T19 | Attendee | Duplicate registration | Register A again for the same event | Message 'You are already registered for this event.'; still one row | | | |
| T20 | Attendee | Registration when full | Log in as a second attendee, register for the full event | Message 'This event is full. No seats are currently available.' | | | |
| T21 | Attendee | Cancel a registration | Click Cancel as attendee A | Message 'Your registration was cancelled.'; seat free | | | |
| T22 | Attendee | Row reused, ticket code changes | Compare registrations table before and after (phpMyAdmin) | Same registration id, new ticket_code, status registered | | | |
| T23 | Attendee | Pending event | Try to open or register for a pending event (URL or POST) | 404 page for the page; no registration created | | | |
| T24 | Attendee | Past event | Set an approved event date in the past (phpMyAdmin), try to register | Message 'This event has already started or finished. Registration is closed.' | | | |

### E. QR ticket

| ID | Role | Scenario | Steps | Expected result | Result (Pass / Fail / Not run) | Date | Notes |
|---|---|---|---|---|---|---|---|
| T25 | Attendee | Open a valid ticket | My registrations, View ticket | Ticket page with QR code | | | |
| T26 | Attendee | Scan the QR | Scan with a phone camera or QR app | Phone shows a text value | | | |
| T27 | Attendee | Print the ticket | Click Print ticket | Print preview shows the ticket without menu and buttons | | | |
| T28 | Attendee | Cancelled ticket | Open the ticket URL of a cancelled registration | Message 'This registration has been cancelled. Its ticket is no longer valid.' | | | |

### F. Check-in

| ID | Role | Scenario | Steps | Expected result | Result (Pass / Fail / Not run) | Date | Notes |
|---|---|---|---|---|---|---|---|
| T29 | Organizer | Open check-in page | My events, Check-in on an approved event | Page shows counts and the ticket code box | | | |
| T30 | Organizer | Check in a valid ticket | Paste the ticket code, click Check in; then look at the row in phpMyAdmin | Message 'Checked in: NAME' with time; status checked_in and checked_in_at filled | | | |
| T31 | Organizer | Scan the same ticket again | Submit the same code; compare checked_in_at before and after | Message 'This ticket has already been used. Checked in at ...'; original timestamp unchanged | | | |
| T32 | Organizer | Cancelled ticket | Submit the code of a cancelled registration | Message 'This registration was cancelled. The ticket is not valid.' | | | |
| T33 | Organizer | Unknown code | Submit random text | Message 'Invalid ticket. No registration with this code was found for this event.' | | | |
| T34 | Organizer | Old code after re-registration | Submit the ticket code from before the cancel and re-register | Invalid ticket message | | | |
| T35 | Organizer | Ticket of another event | Submit a valid code of event A on the check-in page of event B | Invalid ticket message | | | |
| T36 | Organizer | Closed event check-in | Close an event, then check in a registered ticket | Check-in still works | | | |

### G. Report and CSV

| ID | Role | Scenario | Steps | Expected result | Result (Pass / Fail / Not run) | Date | Notes |
|---|---|---|---|---|---|---|---|
| T37 | Organizer | Open an approved event's report and verify counts | My events, Report; compare registered-not-checked-in, checked in, cancelled and active counts with phpMyAdmin | Report opens; all four counts match the database | | | |
| T38 | Organizer | Free seats and attendance rate | Calculate by hand: capacity minus active; checked in / active x 100 | Page matches your calculation | | | |
| T39 | Organizer | Status filters | Choose All, Registered, Checked in, Cancelled | Table shows only rows of the chosen status | | | |
| T40 | Organizer | Export CSV | Click Download CSV | File attendance-event-ID.csv downloads | | | |
| T41 | Organizer | CSV headers, rows and dates | Open the file | Headers No, Student name, Student email, Status, Registered at, Checked in at; one row per registration; dates like 2026-12-29 14:30:00 | | | |
| T42 | Organizer | No ticket codes in CSV | Search the file for a ticket code | No ticket codes | | | |
| T43 | Organizer | Formula protection | Register a student named =1+1, download CSV, open in a spreadsheet | The name is shown as text '=1+1, not calculated | | | |

### H. Navigation and landing page

| ID | Role | Scenario | Steps | Expected result | Result (Pass / Fail / Not run) | Date | Notes |
|---|---|---|---|---|---|---|---|
| T44 | Guest | Guest landing page | Open / while logged out | Project name with Log in and Register links | | | |
| T45 | Any | Logged-in landing page | Open / while logged in | Page offers a link to the dashboard | | | |
| T46 | Attendee | Role-based navigation | Log in as attendee, organizer and admin | Attendee: Browse events, My registrations. Organizer: My events, Create event. Admin: Review events. Each also has Dashboard; the current page link is highlighted | | | |
| T47 | Any | Phone-sized screen | Narrow the browser window | Menu collapses to a menu button; no sideways scrolling | | | |

### I. Security

| ID | Role | Scenario | Steps | Expected result | Result (Pass / Fail / Not run) | Date | Notes |
|---|---|---|---|---|---|---|---|
| T48 | Guest | Protected pages | Logged out, open /organizer/events, /admin/events, /attendee/events | Redirect to login | | | |
| T49 | Attendee | Attendee on organizer and admin pages | Open /organizer/events and /admin/events | 403 on both | | | |
| T50 | Organizer | Organizer on admin pages | Open /admin/events | 403 | | | |
| T51 | Organizer | Second organizer, check-in and report | Log in as organizer 2, open check-in and report URLs of organizer 1's event | 403 on both | | | |
| T52 | Attendee | Unapproved events | Open the show URL of a pending event | 404 | | | |
| T53 | Any | CSRF | Remove the _token field (developer tools) and submit a form | 419 page | | | |

### J. Fresh-install test

| ID | Role | Scenario | Steps | Expected result | Result (Pass / Fail / Not run) | Date | Notes |
|---|---|---|---|---|---|---|---|
| T54 | Student | Copy the project | Copy the ZIP or clone into a new folder | New folder without vendor, node_modules and .env | | | |
| T55 | Student | Follow only the README | Use the README installation steps only | No step is missing | | | |
| T56 | Student | Build and start | npm run build, php artisan serve | Site opens in the browser | | | |
| T57 | Student | Verify login and main features | Log in with each role and repeat a short registration, ticket, check-in and report run | Main features work | | | |

## Tests that cannot be proven by hand

- Real simultaneous registration requests and race conditions: a person clicking in a browser cannot send two requests at exactly the same moment. This needs a proper concurrency test with a load tool. The code uses a transaction, a row lock and a unique key, but this has not been proven by a concurrency test.
- Throttle behavior: the check-in route allows 30 requests per minute. To see the limit, enough requests must be sent within the configured time window. This has not been tested.
- Large CSV memory performance: needs a much larger dataset and a measurement of memory use. The export reads 200 rows at a time, but this has not been measured.

None of these has been tested or passed.

## Bugs found

| ID | Description | Step | Status |
|---|---|---|---|
| | | | |
