# Repository performance

Measured on 7 December 2026 with PHP 8.0.30 and MariaDB 10.4.32 on the local Windows machine. `tests/benchmark.php` creates two synthetic owners and 100, 1,000, and 10,000 assignments per owner. It checks that a fetch-all PHP reference and the application repository produce the same first page, subject options, totals, and dashboard counts for the fixtures. The reference was written for this comparison.

Times are median milliseconds for 15 warmed calls. The timer covers local PDO round trips and PHP processing. It excludes rendering, HTTP, login, database seeding, and cleanup.

| Assignments per owner | Scenario | Fetch-all reference (ms) | Application repository (ms) |
|---:|---|---:|---:|
| 100 | Dashboard | 0.657 | 1.437 |
| 100 | List | 0.689 | 1.189 |
| 100 | Combined subject and status | 0.374 | 1.436 |
| 1,000 | Dashboard | 3.261 | 3.245 |
| 1,000 | List | 3.266 | 2.298 |
| 1,000 | Combined subject and status | 2.707 | 3.062 |
| 10,000 | Dashboard | 29.774 | 23.965 |
| 10,000 | List | 29.823 | 16.323 |
| 10,000 | Combined subject and status | 26.336 | 21.732 |

The reference performs one SELECT and transfers the owner's full records. Each populated application path uses three SELECTs in one read snapshot. The unfiltered dashboard reuses the three progress counts for its total. The list and filtered list each count matching rows and fetch at most ten records. The subject options and aggregate still read owner-scoped rows. This adds round-trip cost on the small fixture and reduces PHP-side transfer and work on the largest fixture.

`EXPLAIN` at 10,000 assignments per owner chose `idx_assignments_owner_due` with access type `ref` for both the unfiltered and combined-filter page queries. MariaDB estimated 10,005 matching index rows before the remaining condition and limit. Neither plan reported a filesort. Offset paging can require walking more matching rows on later pages, and the current feature scope retains the single ownership and due-date index.

Peak allocation, production latency, concurrency, and throughput remain unmeasured. Use the isolated test database variables in the [installation guide](installation-guide.md) to rerun `php tests/benchmark.php`.
