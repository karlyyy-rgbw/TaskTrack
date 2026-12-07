# TaskTrack

TaskTrack is a private assignment tracker for college students. Register, log in, add coursework, and filter it by subject and status. The dashboard counts Pending, In Progress, Completed, and Overdue assignments. Unfinished work due before today in Asia/Manila is overdue.

## Run locally

1. Create a MariaDB database and import [database/schema.sql](database/schema.sql).
2. Copy `config/local.example.php` to `config/local.php` and enter the database connection settings.
3. Configure Apache to serve [public/](public/) with [the example Apache alias](config/apache-tasktrack.conf.example), then open `http://localhost/tasktrack/`. For a quick local run, use `php -S 127.0.0.1:8000 -t public` from the project root.
4. Create an account. For a separate demonstration database, [database/seed.sql](database/seed.sql) adds `demo@tasktrack.example` with password `TaskTrackDemo2026!` and five fictional assignments.

TaskTrack uses PHP 8.0 or later with `pdo_mysql`, `mbstring`, and Argon2id, MariaDB, Bootstrap, and vanilla JavaScript. Bootstrap CSS and Bootstrap Icons are bundled locally. [Bootstrap documentation](https://getbootstrap.com/docs/5.3/getting-started/download/), [Bootstrap Icons documentation](https://icons.getbootstrap.com/usage/).

## Publish TaskTrack

The Render Blueprint builds the PHP app with Docker and connects to Aiven for MySQL over verified TLS. Follow the [Render and Aiven deployment guide](docs/render-aiven-deployment.md).

## Project records

- [XAMPP installation and test commands](docs/installation-guide.md)
- [Requirements and traceability](docs/requirements.md)
- [Architecture decision, diagrams, and data dictionary](docs/architecture.md)
- [Test results](docs/final-test-report.md), [security review](docs/security-audit.md), and [performance report](docs/performance-report.md)
- [Deployment checklist](docs/deployment-checklist.md)
- [Development evidence and demo outline](docs/development-evidence.md) and [AI usage log](docs/ai-usage-log.md)
