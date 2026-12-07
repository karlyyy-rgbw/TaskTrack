# Final test report

Executed 7 December 2026 with PHPUnit 9.6.39 on PHP 8.0.30, MariaDB 10.4.32, Apache 2.4.58, and Chromium 159 on Windows. The integration and browser suites used a separate `tasktrack_test` database and fictional accounts. The demo ran on its own database.

## Requirement results

| Requirement | Expected and observed result | Status |
|---|---|---|
| FR-01 Registration | Accepted valid details and a 12-character password. Rejected an 11-character password, a mismatched confirmation, and a duplicate email. MariaDB stored an Argon2id hash that preserved all 128 tested Unicode characters. | VERIFIED |
| FR-02 Login and logout | Protected pages redirected guests to login. Known and unknown invalid credentials received the same error. Valid login renewed the session identifier and supplied an HttpOnly, SameSite=Lax cookie. Logout removed access and a GET logout returned 405. | VERIFIED |
| FR-03 Create | Valid assignments including past dates saved. Invalid calendar dates, blank fields, invalid statuses, and oversize content were rejected. HTML-like text was shown as text. | VERIFIED |
| FR-04 Review and filter | The list sorted by deadline and ID. Combined filters returned matching assignments, an empty result offered Clear Filters, and student B saw only their own subject options and counts. Pagination was checked at repository level. | VERIFIED |
| FR-05 Edit | Changing Pending to Completed persisted across reload and login. Student B's read and update requests got 404 and left student A's record intact. | VERIFIED |
| FR-06 Delete | The confirmation showed the assignment title. Cancel preserved the record and confirm removed it. Student B's confirmation and deletion requests got 404. Missing and invalid POST tokens got 403. | VERIFIED |
| FR-07 Dashboard | Dashboard counts updated after create, update, and delete. The previous day's Pending assignment counted as overdue. Today's Pending row, tomorrow's In Progress row and completed rows were excluded from overdue. The fixed-clock test verified the Manila midnight boundary. | VERIFIED |

## Executed checks

| ID | Test input or action | Result |
|---|---|---|
| TT-UNIT | `ValidationTest` and `LoginLimiterTest` | 8 tests passed, covering boundaries, Unicode input, root and alias URLs, and the shared limiter window. |
| TT-DB | Database integration suite against MariaDB | 4 tests passed, covering password hashing, database constraints, owner-scoped reads and writes, filter totals and sort order. PHPUnit totals were **12 tests, 76 assertions**. |
| TT-E2E | `tests/browser/workflow.test.cjs` on the Apache alias and PHP development server | **3 browser suites passed on each server**, covering account access, assignment workflows, and responsive access. |
| TT-UI | Login, registration, dashboard, list, add, detail, edit, and delete at 360, 390, 768, and 1440 px | All 32 screen and viewport combinations fit. Verified keyboard menu navigation, focus return, and the Cancel link with JavaScript disabled. Axe returned zero A/AA rule violations for the 14 tested scans. |
| TT-PUBLIC | Load the demo and assets, then request configuration, schema, and the application log through Apache | Login and CSS returned 200. All three private paths returned 404. Demo login showed 2 Pending, 2 In Progress, 1 Completed and 1 Overdue. |
| TT-FAIL | Invoke the login entry point with an unavailable MariaDB port and a valid session token | Returned status 503, friendly text, and a private application log. The response contained no SQLSTATE, driver exception, or database address. |
| TT-SYNTAX | PHP CLI lint and `node --check` | 40 source PHP files and both JavaScript entry points passed. |

## Development and release coverage

The initial validation run produced six expected missing-class errors. The first implemented validation run passed all six cases. Browser checks found the Windows root URL bug, which is covered by the URL test. Two browser retries corrected the axe context setup and a navigation wait in the JavaScript-disabled case. The full suite passed after those changes.

The verified target is the local Windows setup. Hosted HTTPS, other browser engines, screen-reader use, and a human group demonstration remain unverified. The [deployment checklist](deployment-checklist.md) tracks release actions. The [performance report](performance-report.md) covers repository response measurements.

## Render and Aiven preparation

The updated schema imported into both MariaDB 10.4.32 and MySQL 8.4.13. The expanded PHPUnit run passed **13 tests and 82 assertions** against each engine. The PHP connection to MySQL negotiated TLS and rejected an unrelated CA and a missing CA file.

All three Chromium suites passed against Apache with Render's environment flag and the TLS-enabled MySQL test database. The login page and stylesheet returned 200, direct access to the private configuration returned 404, and the session cookie included `Secure`, `HttpOnly`, and `SameSite=Lax`. The Render YAML parsed locally. The Docker build and public deployment remain pending in Render.
