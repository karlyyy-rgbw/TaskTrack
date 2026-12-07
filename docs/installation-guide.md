# Install and test TaskTrack on XAMPP

## Local installation

The app was developed against XAMPP PHP 8.0.30, Apache 2.4.58, and MariaDB 10.4.32 on Windows. It needs PHP 8.0+ with `pdo_mysql`, `mbstring`, and Argon2id. Use currently supported PHP and database versions for hosting. [PHP supported versions](https://www.php.net/supported-versions.php).

1. Keep the project outside Apache's `htdocs`, for example in `C:/Users/YourName/Downloads/TaskTrack`. Start the XAMPP MariaDB service. If another database already uses port 3306, use a separate MariaDB port and set it in `config/local.php`.
2. Create a database called `tasktrack` using the `utf8mb4_unicode_ci` collation. Select it in phpMyAdmin and import `database/schema.sql`, or import the file with the MariaDB client. The schema creates the two tables in the selected database.
3. In a database administrative session, create an application user. Replace the sample password with a local secret.

   ```sql
   CREATE USER 'tasktrack'@'127.0.0.1' IDENTIFIED BY 'replace-with-your-local-secret';
   GRANT SELECT, INSERT ON tasktrack.users TO 'tasktrack'@'127.0.0.1';
   GRANT SELECT, INSERT, UPDATE, DELETE ON tasktrack.assignments TO 'tasktrack'@'127.0.0.1';
   ```

4. Copy `config/local.example.php` to `config/local.php`. Set the host, port, database, username and password. Ensure the Apache process can write to `storage/` and the PHP session directory declared in `php.ini`.
5. Copy `config/apache-tasktrack.conf.example` to `C:/xampp/apache/conf/extra/httpd-tasktrack.conf` and replace the path with your project's path. Add `Include conf/extra/httpd-tasktrack.conf` to `C:/xampp/apache/conf/httpd.conf`. Run `C:/xampp/apache/bin/httpd.exe -t` before starting or restarting Apache. Keep the alias limited to the `public/` folder.
6. Open `http://localhost/tasktrack/`. Create an account, log in, and save one assignment. For a fictional demo, import `database/seed.sql` into a separate development database and use the credentials in the README.

For PHP's development server, run this from the TaskTrack root and open `http://127.0.0.1:8000/`.

```powershell
& 'C:/xampp/php/php.exe' -S 127.0.0.1:8000 -t public
```

The CLI server uses the same database configuration as Apache unless overridden by environment variables.

## Automated tests

PHPUnit 9.6 runs on the XAMPP version used for verification. Download its PHAR from the PHPUnit project, then run it from the project root. Without test database settings, the DB suite reports skips. [PHPUnit 9 installation](https://phpunit.de/getting-started/phpunit-9.html).

```powershell
& 'C:/xampp/php/php.exe' path/to/phpunit-9.phar
```

For integration and browser tests, create a disposable `tasktrack_test` database, import the same schema, and grant a separate `tasktrack_test` user SELECT, INSERT, UPDATE, and DELETE on that database. Set `TASKTRACK_TEST_DB_NAME`, `TASKTRACK_TEST_DB_USER`, `TASKTRACK_TEST_DB_PASSWORD`, and `TASKTRACK_TEST_DB_PORT` for PHPUnit and `tests/benchmark.php`. The host defaults to `127.0.0.1`.

Start a second local app server with `TASKTRACK_DB_NAME=tasktrack_test` and the corresponding `TASKTRACK_DB_HOST`, `TASKTRACK_DB_PORT`, `TASKTRACK_DB_USER`, and `TASKTRACK_DB_PASSWORD`. Set `TASKTRACK_STORAGE_PATH` to a dedicated test directory so its login limiter is isolated. Browser tests create fictional accounts and assignments in that disposable database. With Node.js 22.12 or newer, run the following commands. [Playwright browser installation](https://playwright.dev/docs/intro).

```powershell
npm ci --prefix tests/browser
& 'tests/browser/node_modules/.bin/playwright.cmd' install chromium
$env:TASKTRACK_TEST_URL = 'http://127.0.0.1:8001/'
npm test --prefix tests/browser
```

Use the test server's actual URL with a trailing slash. To run against an installed Chromium build, set `TASKTRACK_CHROMIUM_PATH` to its executable.

## Troubleshooting

| Symptom | Check |
|---|---|
| Apache will not start | Run the configuration syntax test and check which application is using the chosen HTTP port. |
| The login page opens but a submission reports temporary unavailability | Check MariaDB's port, the schema, user grants, and `config/local.php`. Review `storage/logs/application.log` for the driver code. |
| A form reports that it expired | Reload the form in the current tab. Check that the browser accepts the session cookie and the PHP session directory is writable. |
| Login returns HTTP 429 | Allow the 10-minute window to expire. The limiter applies per client IP. Use distinct application storage for repeated automated runs. |
