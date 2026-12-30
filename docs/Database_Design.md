# Database Design

Database: MySQL, name `campus_events`. The tables come from the Laravel migration files in `database/migrations/`. The Laravel system tables (`migrations`, `password_reset_tokens`, `sessions`, and the cache and jobs tables if their migrations exist) hold no project data and are not described here.

## users

| Column | Database type | Key or default | Purpose |
|---|---|---|---|
| id | BIGINT UNSIGNED | Primary key, auto increment | Identifies the user |
| name | VARCHAR(255) | | Full name |
| email | VARCHAR(255) | Unique | Login name and contact |
| email_verified_at | TIMESTAMP | Nullable | Time the email was verified |
| password | VARCHAR(255) | | Hashed password |
| role | VARCHAR(255) | Default `attendee` | Role of the user: attendee, organizer or admin |
| remember_token | VARCHAR(100) | Nullable | "Remember me" login token |
| created_at | TIMESTAMP | Nullable | Row creation time |
| updated_at | TIMESTAMP | Nullable | Last change time |

The `role` column is added by a separate migration after `password`.

## events

| Column | Database type | Key or default | Purpose |
|---|---|---|---|
| id | BIGINT UNSIGNED | Primary key, auto increment | Identifies the event |
| organizer_id | BIGINT UNSIGNED | Foreign key to users.id, cascade on delete | The organizer who owns the event |
| title | VARCHAR(200) | | Event title |
| description | TEXT | Nullable | Event description |
| venue | VARCHAR(200) | Nullable | Place of the event |
| event_date | DATETIME | | Start date and time |
| capacity | INT UNSIGNED | | Maximum number of seats |
| status | VARCHAR(255) | Default `pending` | pending, approved, rejected or closed |
| created_at | TIMESTAMP | Nullable | Row creation time |
| updated_at | TIMESTAMP | Nullable | Last change time |

## registrations

| Column | Database type | Key or default | Purpose |
|---|---|---|---|
| id | BIGINT UNSIGNED | Primary key, auto increment | Identifies the registration |
| event_id | BIGINT UNSIGNED | Foreign key to events.id, cascade on delete | The event |
| user_id | BIGINT UNSIGNED | Foreign key to users.id, cascade on delete | The attendee |
| ticket_code | VARCHAR(64) | Unique | Random UUID; the content of the QR code |
| status | VARCHAR(255) | Default `registered` | registered, checked_in or cancelled |
| checked_in_at | DATETIME | Nullable | Time of check-in |
| created_at | TIMESTAMP | Nullable | Row creation time |
| updated_at | TIMESTAMP | Nullable | Last change time |

Composite unique key: (event_id, user_id).

The column types above follow the migration definitions (`string()` is VARCHAR(255) in MySQL by default). To confirm them on your own database, open phpMyAdmin, select the table and open the Structure tab.

## Relationships

- One user (an organizer) can organize many events: users 1 to many events.
- One user (an attendee) can have many registrations: users 1 to many registrations.
- One event can have many registrations: events 1 to many registrations.
- Each registration belongs to exactly one event and exactly one user.

## Constraints

| Constraint | Why it exists |
|---|---|
| Unique `registrations.ticket_code` | Each ticket identifies exactly one registration, so a check-in can find exactly one row |
| Unique `(event_id, user_id)` | One student has at most one registration row per event. This is a second safety net after the locked check in the code, for example against a double click |
| Foreign key `events.organizer_id` to `users.id` | An event cannot belong to a user that does not exist |
| Foreign keys `registrations.event_id` and `registrations.user_id` | A registration cannot point to a missing event or user |
| Cascade on delete | If a parent row is deleted, its child rows are deleted too, so no orphan rows remain. Because deleting an event deletes its registrations, the application refuses to delete an event that has registrations and tells the organizer to use Close |
| Unique `users.email` | One account per email |

## ER diagram

```mermaid
erDiagram
    users ||--o{ events : "organizes"
    users ||--o{ registrations : "registers"
    events ||--o{ registrations : "has"

    users {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        string role
        string remember_token
        timestamp created_at
        timestamp updated_at
    }
    events {
        bigint id PK
        bigint organizer_id FK
        string title
        text description
        string venue
        datetime event_date
        int capacity
        string status
        timestamp created_at
        timestamp updated_at
    }
    registrations {
        bigint id PK
        bigint event_id FK
        bigint user_id FK
        string ticket_code UK
        string status
        datetime checked_in_at
        timestamp created_at
        timestamp updated_at
    }
```
