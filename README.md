# eventsys

FMI Web Course Project

## Database setup

1. `mysql/create.sql` – creates the database and core tables.
2. `mysql/data.sql` – optional sample data.
3. `mysql/workspace.sql` – workspace tables (rooms, desks, meetings, invitations, desk bookings) and sample rooms/desks. Safe to re-run on an existing database.

## Workspace

Open **Workspace** in the top navigation (`workspace.php`).

- **Day overview** – timelines of every meeting room and desk for the chosen day.
- **Schedule meeting** (`meeting_create.php`) – choose a room, day and time interval, and invite people. A room can hold only one meeting at a time; overlapping bookings are rejected.
- **Meeting page** (`meeting_view.php`) – invitees accept/decline; the organizer can invite more people, remove invitees or cancel the meeting.
- **Book a desk** (`desk_book.php`) – book a desk for a day within a chosen time interval. A desk can't be double booked, and a person can't hold two desks at the same time.
- **Manage workspace** – add new rooms and desks.

Bookings must be inside the opening hours set by `workday_start` / `workday_end` in `includes/config.php`.
