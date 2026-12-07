# TaskTrack project context

TaskTrack helps college students organize their own assignments and deadlines. The Group 1 proposal (8 October 2026, version 1.0) defines FR-01 through FR-07. The development prompt guide supplies the PHP/MariaDB implementation and verification workflow.

- Students register, log in, manage their assignments, filter by subject and status, and see dashboard totals.
- Each assignment has exactly one owner. Status is Pending, In Progress, or Completed. An unfinished assignment due before today in Asia/Manila is overdue.
- PHP renders Bootstrap pages and uses prepared PDO queries against MariaDB. JavaScript enhances the interface. The server validates and authorizes every submission.
- The release scope is personal tracking. It excludes instructor and admin accounts, sharing, uploads, reminders, calendars, password recovery, chatbots, and imports.

See [requirements and traceability](docs/requirements.md) and [architecture and data model](docs/architecture.md).
