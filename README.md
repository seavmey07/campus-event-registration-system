# Campus Event Registration and Ticketing System

## Project overview

- Project name: Campus Event Registration and Ticketing System
- Description: A Laravel web application where campus events are created by organizers, reviewed by an admin, registered for by students, and checked in at the entrance using a QR ticket code.
- Purpose: Replace paper lists and manual counting with online registration, a seat limit, tickets and an attendance report.
- Course: Web and Cloud Technology 2, Royal University of Phnom Penh (RUPP)
- Type: Individual end-of-year project

## Features by role

### Attendee
- Register an account, log in and log out.
- Browse approved upcoming events and open event details.
- Register for an event (seat limit is enforced, a second registration is refused).
- Cancel a registration and register again.
- View My registrations.
- Open and print a QR ticket.

### Organizer
- Create, edit and delete events (only when allowed by the event status and registrations).
- Close approved events.
- Check in attendees by entering or scanning a ticket code (text box; a keyboard-style scanner works).
- View an attendance report per event.
- Export the attendance report as a CSV file.

### Admin
- Review submitted events.
- Approve or reject pending events.

## Technology used

| Item | Use |
|---|---|
| PHP 8.2 or newer | Language |
| Laravel 12 | Framework |
| MySQL (database `campus_events`) | Database |
| Laravel Breeze (Blade) | Login, registration, profile |
| Tailwind CSS 3 and Vite | Styling and asset build |
| bacon/bacon-qr-code (SVG output) | QR code of the ticket |
| PHPUnit | Automated tests |
| XAMPP, phpMyAdmin | Local server and database tool |

Timezone: Asia/Phnom_Penh (set with `APP_TIMEZONE` in `.env`; `config/app.php` reads this value, and all dates are stored and shown in this timezone).

## Installation on a new Windows computer

Requirements: PHP 8.2 or newer, Composer, Node.js with npm, MySQL (XAMPP or another compatible MySQL installation). Check them with `php -v`, `composer -V`, `node -v`, `npm -v`.

1. Install XAMPP and start the XAMPP Control Panel.
2. Start Apache and MySQL in the control panel.
3. Open the project folder `campus-events` in a terminal.
4. Install the PHP packages (reads composer.json and creates the vendor folder):

   ```
   composer install
   ```

5. Copy `.env.example` to `.env` (the file with your local settings):

   ```
   copy .env.example .env
   ```

6. Generate the application key (used to encrypt sessions and cookies):

   ```
   php artisan key:generate
   ```

7. Open phpMyAdmin (http://localhost/phpmyadmin) and create an empty MySQL database named `campus_events` (collation utf8mb4_unicode_ci).
8. Open `.env` and set these values:

   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=campus_events
   DB_USERNAME=root
   DB_PASSWORD=
   APP_TIMEZONE=Asia/Phnom_Penh
   ```

   The database username and password must match your own MySQL configuration. XAMPP often uses `root` with an empty password, but not every installation does. Use your own values. Never share your `.env` file.

9. Create the tables (runs the migration files):

   ```
   php artisan migrate
   ```

10. Create the demo accounts:

    ```
    php artisan db:seed --class=RoleUserSeeder
    ```

11. Install the front-end packages (creates node_modules):

    ```
    npm install
    ```

12. Build the CSS and JavaScript files (creates public/build):

    ```
    npm run build
    ```

13. Start the Laravel development server:

    ```
    php artisan serve
    ```

14. Open the local URL shown by Laravel (normally http://127.0.0.1:8000) in a browser.

## Demo accounts

- admin@example.com
- organizer@example.com
- attendee@example.com

The local demo password is set in `database/seeders/RoleUserSeeder.php`. It is for local testing only and must be changed before real use. It is not written in this file.

## Event lifecycle

| Status | Meaning |
|---|---|
| pending | Waiting for admin review |
| approved | Approved and available to attendees |
| rejected | Not approved |
| closed | Organizer has closed the event |

## Registration lifecycle

| Status | Meaning |
|---|---|
| registered | Attendee has an active registration |
| checked_in | Ticket has been used for check-in |
| cancelled | Registration has been cancelled |

## Main routes

Routes other than the landing page and the Breeze login pages need login. The role is checked on the server by the `role` middleware.

| Role | Method and URL | Route name | Controller and action |
|---|---|---|---|
| Any | GET `/dashboard` | dashboard | redirects by role |
| Admin | GET `/admin/dashboard` | admin.dashboard | view |
| Admin | GET `/admin/events` | admin.events.index | Admin\EventController@index |
| Admin | GET `/admin/events/{event}` | admin.events.show | Admin\EventController@show |
| Admin | PATCH `/admin/events/{event}/approve` | admin.events.approve | Admin\EventController@approve |
| Admin | PATCH `/admin/events/{event}/reject` | admin.events.reject | Admin\EventController@reject |
| Organizer | GET `/organizer/dashboard` | organizer.dashboard | view |
| Organizer | GET `/organizer/events` | organizer.events.index | Organizer\EventController@index |
| Organizer | GET `/organizer/events/create` | organizer.events.create | Organizer\EventController@create |
| Organizer | POST `/organizer/events` | organizer.events.store | Organizer\EventController@store |
| Organizer | GET `/organizer/events/{event}/edit` | organizer.events.edit | Organizer\EventController@edit |
| Organizer | PUT/PATCH `/organizer/events/{event}` | organizer.events.update | Organizer\EventController@update |
| Organizer | DELETE `/organizer/events/{event}` | organizer.events.destroy | Organizer\EventController@destroy |
| Organizer | PATCH `/organizer/events/{event}/close` | organizer.events.close | Organizer\EventController@close |
| Organizer | GET `/organizer/events/{event}/check-in` | organizer.events.checkin.show | Organizer\CheckInController@show |
| Organizer | POST `/organizer/events/{event}/check-in` | organizer.events.checkin.store | Organizer\CheckInController@store (throttle 30 per minute) |
| Organizer | GET `/organizer/events/{event}/report` | organizer.events.report.show | Organizer\ReportController@show |
| Organizer | GET `/organizer/events/{event}/report/export` | organizer.events.report.export | Organizer\ReportController@export |
| Attendee | GET `/attendee/dashboard` | attendee.dashboard | view |
| Attendee | GET `/attendee/events` | attendee.events.index | Attendee\EventController@index |
| Attendee | GET `/attendee/events/{event}` | attendee.events.show | Attendee\EventController@show |
| Attendee | POST `/attendee/events/{event}/register` | attendee.events.register | Attendee\RegistrationController@store |
| Attendee | GET `/attendee/registrations` | attendee.registrations.index | Attendee\RegistrationController@index |
| Attendee | PATCH `/attendee/registrations/{registration}/cancel` | attendee.registrations.cancel | Attendee\RegistrationController@cancel |
| Attendee | GET `/attendee/registrations/{registration}/ticket` | attendee.registrations.ticket | Attendee\RegistrationController@ticket |
| Any logged in | `/profile` | profile.* | Breeze ProfileController |

You can compare this table with the real routes using `php artisan route:list`.

## Project structure

| Path | Purpose |
|---|---|
| app/Models | User, Event and Registration models |
| app/Http/Controllers | Controllers: Admin, Attendee and Organizer folders |
| app/Http/Middleware | RoleMiddleware (role check) |
| bootstrap/app.php | Registers the `role` middleware alias |
| database/migrations | Table definitions |
| database/seeders | RoleUserSeeder (demo accounts) |
| resources/views | Blade pages for each role, dashboards, landing page |
| routes/web.php | Application routes (Breeze routes are in routes/auth.php) |
| tests | PHPUnit tests (tests/Feature/CampusEventsTest.php) |
| docs | User manual, database design, test report |

## Security rules

- Role middleware: every admin, organizer and attendee route needs login and the right role. A wrong role gets HTTP 403.
- Ownership checks: an organizer can only edit, check in and report on their own events. An attendee can only open or cancel their own registration and ticket.
- Server-side validation: the server checks all submitted data (title, date, capacity, ticket code), not only the browser.
- CSRF protection: forms carry a token. A form sent without a valid token is refused with 419.
- Throttling: the check-in POST route allows 30 requests per minute.
- Ticket codes are random UUIDs, so they cannot be guessed. The QR code contains only this code.
- Capacity: registration runs in a database transaction and locks the event row with `lockForUpdate()`, so two students cannot take the last seat together. A unique (event_id, user_id) key is a second safety net.
- CSV formula protection: a name or email that starts with `=`, `+`, `-` or `@` gets a leading quote so a spreadsheet does not run it as a formula.
- `.env` is never submitted. Use `APP_DEBUG=false` for demonstrations.

## Known limitations

- The check-in page uses a normal text box. There is no camera scanner inside the website.
- Check-in has no date or time window: an approved or closed event can be checked in at any time.
- The report is available per event and only to the event's organizer. There is no admin attendance report.
- Rejecting an event has no reason field.
- No email notifications, no online payments, no PDF reports or tickets.
- Concurrency protection (seat limit, double check-in) is built into the code but was not load tested.
- The throttle limit and the memory use of a very large CSV export were not measured.
- Some page headers may be hard to read when the operating system uses dark mode.

## Author and course

- Author: Chhun Pannhaseavmey
- Course: Web and Cloud Technology 2
- University: Royal University of Phnom Penh (RUPP)

## Running the automated tests

`phpunit.xml` in this project uses SQLite in memory, so the tests never touch your MySQL database. PHP needs the `pdo_sqlite` extension (check with `php -m`).

```
php artisan test
```

Warning: the tests use `RefreshDatabase`. Never change `phpunit.xml` to point to the real `campus_events` database.

## Documentation

- docs/Tested_Dependency_Versions.txt - package versions the automated tests were run with

- docs/User_Manual.md
- docs/Database_Design.md
- docs/Final_Test_Report.md
