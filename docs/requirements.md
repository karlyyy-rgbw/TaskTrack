# Requirements and traceability

The Group 1 proposal defines this release. The prompt guide adds validation limits, deployment guidance, and test scenarios. The sole application role is a student managing a private account. A visitor can create an account or log in.

| ID | Student story and preconditions | Acceptance criteria and alternate flows | Implementation and test evidence |
|---|---|---|---|
| FR-01 | As a visitor, I want to create an account with my name, email, and password. | Given valid details and matching confirmation, registration saves one account with a password hash and sends me to login. Invalid or duplicate values produce field errors and retain my name and email. | `AuthController::register`, `RegistrationInput`, `AuthService`, `UserRepository`, `ValidationTest`, `DatabaseTest`, browser auth |
| FR-02 | As a registered student, I want to access and leave my tracker. | Given valid credentials, login renews the session and opens the dashboard. Invalid credentials show a generic error. Given logout, subsequent protected requests require login. | `AuthController::login`, `Session`, `RouteAccess`, `LoginLimiter`, browser auth, `LoginLimiterTest` |
| FR-03 | As a signed-in student, I want to record my coursework. | Given a title, subject, valid date and status, the assignment persists and appears in the list. Description is optional. Past dates are accepted. Invalid values show field errors and preserve submitted text. | `AssignmentController::create`, `AssignmentInput`, `AssignmentRepository::insert`, validation and browser workflow |
| FR-04 | As a signed-in student, I want to review my work by deadline. | Given assignments in my account, the list orders them by due date and then ID. Subject and status can be combined and cleared. An empty result explains how to recover. The full assignment is available from the title link. | `AssignmentController::overview`, `AssignmentRepository::overview` and `findOwned`, MariaDB and browser workflow |
| FR-05 | As a signed-in student, I want to correct my assignment and change its status. | Given an owned assignment, valid edits persist and update counts. An unavailable assignment returns a generic 404. Invalid input returns the edit form with field errors. | `AssignmentController::update`, `AssignmentRepository::updateOwned`, MariaDB and browser workflow |
| FR-06 | As a signed-in student, I want to remove an assignment deliberately. | Given an owned assignment, the confirmation names it. Cancel returns to the list. Confirm submits a protected POST and removes the record. Missing or unowned records return 404. | `AssignmentController::deleteForm` and `delete`, `AssignmentRepository::deleteOwned`, browser workflow |
| FR-07 | As a signed-in student, I want to see my progress and overdue work. | Given saved assignments, the dashboard shows four owner-scoped counts. Work due before the Manila date is overdue when unfinished. Today's work and completed work are excluded from overdue. Filters change the list while summary counts continue to cover the whole account. | `ManilaDate`, `Assignment::isOverdue`, `AssignmentRepository::countByStatus`, validation, MariaDB and browser workflow |

## Validation and quality

- Name 1–100 characters, email up to 254, password 12–128 with matching confirmation. Required text is trimmed. Password whitespace is significant.
- Title 1–150 characters, subject 1–100, optional description up to 2,000. Dates are valid calendar dates within the database range, and status is Pending, In Progress, or Completed.
- Assignment reads and writes use the authenticated student's ID. POST actions require a session token. SQL parameters are bound and HTML output is escaped.
- Forms have visible labels, focus indicators, field errors, and keyboard-accessible controls. The mobile, tablet, and desktop layouts are checked at 360, 390, 768, and 1440 px.
- Admin and instructor roles, sharing, uploads, notifications, calendars, password recovery, chatbots, and imports are outside the release scope.

## Development sequence

Confirm requirements and data ownership, define the schema and validation tests, implement account access, then build assignment actions, filters, and counts. Integrate the responsive views and verify the browser and database workflows. Record release evidence and group review separately.
