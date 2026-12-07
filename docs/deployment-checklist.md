# Deployment checklist

## Local release

- [x] Import the schema into an isolated MariaDB instance.
- [x] Confirm Apache serves the application and assets under a `public/` alias.
- [x] Confirm direct URL requests for configuration, schema, and application logs return 404.
- [x] Verify the demo account and live database counts.
- [ ] Group reviews the live demo, evidence, and member assignments.

## Hosted release

- [x] Prepare the [Render Blueprint and Aiven MySQL deployment](render-aiven-deployment.md). Verify the MySQL 8.4 schema and TLS connection locally.
- [ ] Use supported versions of PHP, Apache, and MariaDB and validate them on staging.
- [ ] Set the document root or alias to `public/` and grant intended access through the virtual host. Store credentials in the server environment or the private local configuration.
- [ ] Configure HTTPS at the server and set `require_https` to `true`. Verify the session cookie has `Secure`, `HttpOnly`, and `SameSite=Lax`. If Apache sits behind a reverse proxy, make sure it recognizes HTTPS and receives the client address only from the trusted proxy.
- [ ] Give the application account only its required access to `users` and `assignments`. Keep MariaDB reachable only by authorized application and administration hosts.
- [ ] Ensure PHP session storage and `storage/` are writable by the application. Restrict log and backup access. Use independent storage for development and staging.
- [ ] Run the test report's core flows against staging with fictional accounts. Verify an empty production database and back it up before onboarding students.

## Backup and rollback

Back up with `mariadb-dump --single-transaction tasktrack` using an authorized backup account. The tested XAMPP bundle supplies this utility as `mysqldump.exe`. Keep the dump and configuration in restricted storage. Restore into a separate database and verify the two tables, assignment counts, and account access before switching credentials. Preserve the previous source and configuration. If an app-only change fails, roll back the source first. When a schema change is involved, validate and pair the previous source with a compatible database restore.
