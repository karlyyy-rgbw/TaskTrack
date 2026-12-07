# Local security review

Verification used the generated TaskTrack application, an isolated MariaDB database, and fictional accounts. Evidence comes from source inspection, PHPUnit, Chromium, and the local Apache preview. See [the executed test report](final-test-report.md).

| Control | Source and evidence |
|---|---|
| Password storage | `AuthService` uses `password_hash` with Argon2id and checks login with `password_verify`. A MariaDB test verified that changing the last character of a 128-character Unicode password changes its verification result. |
| Session handling | `Session::start` sets strict mode, cookie-only sessions, HttpOnly, and SameSite=Lax. `Session::login` regenerates the session ID. Browser tests verified renewal and loss of access after logout. The Secure cookie path is tied to HTTPS. |
| Assignment isolation | `AssignmentRepository` scopes lookups, modifications, deletion, filter options, and totals to the session owner. The second account received generic 404 responses for the first account's detail, edit and delete routes, including submitted changes. |
| Request integrity | `RouteAccess::permits` checks the CSRF token before dispatching POST actions. Missing and invalid tokens returned 403. Logout uses POST. Deletion requires a confirmation page and a token-bearing POST. |
| Prepared SQL and output encoding | Repositories bind values with native PDO prepares. Assignment actions use a fixed query structure with allowlisted filters. The literal `<div>` in an assignment under test displayed as text. |
| Input constraints | `RegistrationInput` and `AssignmentInput` reject invalid values. InnoDB enforces the parent key, unique email and permitted statuses. Integration tests checked each of those database constraints. |
| Abuse protection | `LoginLimiter` uses a shared filesystem window of 20 attempts per client address in 10 minutes. A test verified that attempts are shared across instances and that the window resets. Shared IPs also share the allowance. |
| File and error exposure | Apache serves `public/`. Configuration, schema, and the log paths returned 404 when requested through the preview. A controlled database connection failure produced a friendly 503 with server-only logging. |

The reviewed local tests passed. Staging HTTPS verification and a human security review are release checks. An installation using multiple application hosts would need shared limiter and session storage appropriate to its topology.
