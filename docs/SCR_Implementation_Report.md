# Surprise Change Request — Implementation Report

COMP-473 Software Re-engineering CCP, RosarioSIS Academic Performance Core.
Date: 31 December 2026. Impact analysis: `SCR_Impact_Analysis.md`.

## What was selected and why

Brief clause C8 SCR type 2: **new security/compliance obligation —
audit trail**. Dr. Rashid Naseem confirmed on 31 December 2026 that
the team may independently select and implement an appropriate change
request. Recovery had found that final grades and eligibility codes
are overwritten in place with no record of who changed them, from
what, to what, or when. The thin slice closes that gap for the two
highest-stakes write paths in the core.

## What was built

| File | Change |
|---|---|
| `classes/RosarioSIS/Core/AuditLogEntry.php` | New, 88 lines. Immutable value object: action, actor, student, course period, marking period, old value, new value, timestamp; `isChange()` and column map |
| `classes/RosarioSIS/Core/AuditTrailRecorder.php` | New, 59 lines. Pure service, persister injected; records only actual changes; fail-open on persister failure |
| `modules/Grades/includes/FinalGrades.inc.php` | Adapter: reads old letter/percent, records `FINAL_GRADE_SAVED` after the existing upsert |
| `modules/Eligibility/EnterEligibility.php` | Adapter: records `ELIGIBILITY_CHANGED` after gradebook and manual saves |
| `installer/audit_log_migration_mysql.sql` | New migration for existing MySQL/MariaDB installs |
| `installer/audit_log_migration_postgresql.sql` | New migration for existing PostgreSQL installs |
| `rosariosis_mysql.sql`, `rosariosis.sql` | `audit_log` CREATE TABLE appended for fresh installs |
| `tests/characterization/scr_scenarios.php` | New scenarios CT-15…CT-22 |

Design points:

- Only actual changes are audited; re-saving the same grade or code
  writes no row. First inserts are audited with a null old value.
- Fail-open: if `audit_log` does not exist yet on an existing
  installation, grade/eligibility entry still succeeds. Rationale
  and the fail-closed production follow-up are in the impact
  analysis.
- No existing table or row is modified. `audit_log` has no foreign
  keys and a nullable `actor_id`.
- Service layer is now 7 OO services plus value objects (6 from the
  three increments, plus `AuditTrailRecorder`).

## Test results (actual, 31 December 2026)

Environment: PHP 8.3, MariaDB 10.11.14, working copy as application
root, dedicated `rosariosis_test` database.

Existing characterization gate, run twice from reset:

```
CT-01 PASS ... CT-14 PASS
Summary: 14/14 scenarios identical to golden (100%)
Runtime: 4.086s / 4.002s (reset+seed+scenarios)
golden.json SHA-256 unchanged:
dc3882382b39bcf4a531283b2b8548ddaf0e6bc560abaa78e5376888e93eaae8
```

New SCR scenarios — since 31 Dec 2026 the single command
`php run.php` runs both gates and reports them separately
(characterization 14/14 identical to golden, then SCR 8/8; the SCR
gate never touches `golden.json`). `php scr_scenarios.php` still
runs the SCR scenarios alone:

```
PASS CT-15 - grade change writes audit row
PASS CT-16 - actor/student/course-period/marking-period recorded
PASS CT-17 - no-change re-save writes no audit row
PASS CT-18 - first grade insert audited with null old value
PASS CT-19 - eligibility change writes audit row
PASS CT-20 - unchanged eligibility writes no audit row
PASS CT-21 - unknown actor recorded as null
PASS CT-22 - audit failure does not fail main operation
SCR scenarios: 8/8 PASS
```

Audit rows actually written to the test database during a
characterization run, verified separately from the golden gate:
**38 rows — 26 `FINAL_GRADE_SAVED`, 12 `ELIGIBILITY_CHANGED`** — with
correct actor attribution (staff id 1 in the harness session) and
old/new values, for example student 1001, course period 5001,
marking period 4, `NULL → A 96.4%`. Fresh-seed table count is now 96
(95 upstream tables + `audit_log`); the seed-count block in
`golden.json` is metadata and is not part of the scenario
comparison, so the 14/14 gate is unaffected.

PHP syntax check passed on every changed PHP file.

## Difference classification

| Difference vs pre-SCR behaviour | Classification |
|---|---|
| Audit rows written on grade/eligibility changes | Intended change (brief C8 SCR) |
| Fresh installs create one extra table (`audit_log`, 95 → 96 tables) | Intended change (schema addition) |
| Characterization scenarios CT-01…CT-14 | No difference: 14/14 identical, golden unchanged |
| Screens, saved grades, eligibility codes | No difference |

No regressions. No defect fixes claimed.

## Reconciliation and rollback

- Reconciliation: the migration is a pure
  `CREATE TABLE IF NOT EXISTS`; no existing data is read, moved or
  rewritten. Existing-table contents after a characterization run
  match the golden master exactly (14/14), which is the
  reconciliation evidence for the core tables.
- Rollback: revert the SCR commit and/or `DROP TABLE audit_log;`.
  Either order is safe because the recorder is fail-open. Dropping
  the table discards only audit history, never grade or eligibility
  data.

**Rollback test executed 31 Dec 2026 (test database only):**
`audit_log` held 38 rows from the characterization run.
`DROP TABLE audit_log` was executed and the table verified gone.
A real final-grade change through `FinalGradesSave()` (student
1001, course period 5001, marking period 4, A 96.4% → A 97.0%)
then saved successfully — fail-open confirmed. The first attempt
exposed a defect: the adapters persisted via `DBInsert()`, whose
error path renders a fatal error page, so although the grade saved,
the request died. Both adapters were fixed to use a silent query
(`db_query(..., false)`, throwing into the recorder's fail-open
catch) and the whole sequence re-run: drop table → grade save
returns true with no error page → migration
`installer/audit_log_migration_mysql.sql` re-applied (table back,
0 rows) → grade saved back to A 96.4% → exactly one audit row
verified (`FINAL_GRADE_SAVED`, actor 1, `A 97.0% → A 96.4%`).
The main database was never touched.

  Defect classification: the `DBInsert()` error-page behaviour was
  a defect in the SCR thin slice (fail-open claimed but not true on
  the real database path; the in-memory CT-22 scenario could not
  see it). Fixed in both adapters and re-verified by the executed
  sequence above plus a full `php run.php` re-run (14/14 identical,
  SCR 8/8, golden SHA unchanged).

## Limitations

- Fail-open means an installation that never applies the migration
  silently has no audit trail; making the migration mandatory and
  switching to fail-closed is the documented production follow-up.
- No audit viewer screen, retention policy or tamper-proofing
  (hash chain) in this thin slice.
- Only final-grade and eligibility writes are audited; attendance,
  scheduling and enrolment writes are not.
- PostgreSQL migration SQL is provided but, as with the rest of the
  project, only MariaDB was exercised locally.
- Demo-laptop verification, effort actuals and teammate review
  commits remain pending, as recorded in the M4 pack.
