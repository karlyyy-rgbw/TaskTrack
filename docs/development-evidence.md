# Development evidence

The app and its test records implement the proposal. The guide's planned group reviews, measurements, and classroom activities are recorded when evidence exists. See the [requirements](requirements.md), [architecture](architecture.md), [verification](final-test-report.md), [security review](security-audit.md), [performance report](performance-report.md), and [AI usage log](ai-usage-log.md).

## Grounding and code conventions

Prefer domain names from the schema. Validate untrusted data in the input services, derive the authenticated owner from `Session`, and keep SQL in repositories. Use prepared statements and return friendly errors through `View`. Every value placed into HTML goes through `View::escape` unless the view renders an explicit, trusted UI state. Add or update a test for a behavior change.

An ungrounded prompt would be “Add validation for assignment subjects.” A grounded version is “In `AssignmentInput::validate`, preserve the 1–100 character subject limit and Unicode trimming defined by `Input::text`. Keep the `assignments.subject` mapping in `database/schema.sql`. Add a boundary case to `ValidationTest` and verify the field error is still associated with the subject control.” These are illustrative prompts. Source inspection supplied the grounded example.

## Repository context retrieval

The actual implementation used manual context injection from the PDF, Word guide, and source inspection. The entries below identify concrete locations a maintainer can retrieve with `rg -n`.

| Question | Implementation location |
|---|---|
| Where is authentication enforced? | `public/index.php` calls `RouteAccess::permits` before dispatch. `app/Support/Session.php` holds the authenticated user. |
| What protects assignment access? | `app/Repositories/AssignmentRepository.php` uses owner and assignment ID together in `findOwned`, `updateOwned`, and `deleteOwned`. |
| Where is overdue calculated? | `Assignment::isOverdue` supplies the display rule. `AssignmentRepository::countByStatus` applies the same rule in SQL. Both receive `ManilaDate::today` from the controller. |
| How are counts retrieved? | `AssignmentRepository::overview` calls `countByStatus`, which runs one prepared aggregate on the owner's rows. |
| Where should validation change? | `AssignmentInput` or `RegistrationInput`, the corresponding PHP form, and `tests/Unit/ValidationTest.php`. Check `database/schema.sql` for constraints. |

For optional vector retrieval, index PHP, SQL, JavaScript, CSS and Markdown from this project. Exclude `config/local.php`, `storage`, dependencies, repository metadata, and any real records or database dumps. Chunk source by symbol and docs by heading. Record file path, symbol and line span for each chunk. Embed the chunks and the developer question with the same local model, retrieve similar chunks, and ask the assistant to cite the selected source and flag missing context. A vector indexing run was unavailable for this record.

## Debugging and technical debt

- On Windows, the initial root-mounted browser preview loaded without its styles and scripts. URL construction depended on a filesystem path function. `View::basePath` now uses forward-slash URL segments. The regression test verifies URLs for both `/index.php` and the `/tasktrack` Apache alias.
- The first automated accessibility run needed an explicit Playwright context so axe could open its secondary page. The JavaScript-disabled keyboard test also needed to wait for navigation after activating Cancel.
- Assignment pages share one form and table. The render path applies a single validation and error pattern, while the repository centralizes the owner filter. Remaining trade-offs include an IP-based login limiter, offset pagination on deep pages, and the absence of a recovery workflow in the proposal scope.

## Velocity and quality

The test report provides delivery-quality evidence for the seven requirements. Phase time, code coverage, and an equivalent conventional implementation were not measured. A comparative exercise could assign two developers similarly sized tasks with identical acceptance tests, rotate who uses AI, and record elapsed time, human review, retests and defects. Control for prior familiarity, task sequencing, and differences in test depth.

TaskTrack has no measured production changes for DORA lead time, delivery frequency, change fail rate, or recovery time. METR's developer study is separate evidence from a different task and participant population. [DORA delivery metrics](https://dora.dev/guides/dora-metrics/), [METR study](https://metr.org/blog/2025-07-10-early-2025-ai-experienced-os-dev-study/).

## Five-minute demonstration

1. **0:00–0:45** Explain the student workflow and log in with the demo account.
2. **0:45–1:45** Create an assignment with yesterday's due date. Show the list and dashboard count.
3. **1:45–2:45** Combine subject and status filters, then clear them. Complete the assignment and compare the counts.
4. **2:45–3:30** Cancel a deletion, then confirm it. Show the mobile menu and desktop table.
5. **3:30–5:00** Walk through the schema, session guard, two-account verification, and documented AI use.

Discussion topics include the project lifecycle, prompt iteration, how modules communicate, the modular-monolith decision, ownership constraints, code grounding, developer retrieval, the Windows routing fix, and which metrics support a quality or velocity claim.
