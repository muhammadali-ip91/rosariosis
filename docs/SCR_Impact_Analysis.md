# Surprise Change Request — Impact Analysis

COMP-473 Software Re-engineering CCP, RosarioSIS Academic Performance Core.
Date: 31 December 2026.

## Authority and selection

The brief assigns a Surprise Change Request (SCR) at the start of
Week 12, with impact analysis in M3 and a thin-slice implementation in
M4. Brief clause **C8** defines the SCR types: a new platform/runtime,
a **new security/compliance obligation (example: audit trail or access
control)**, a new third-party integration, or 10x data/load.

This team started on 29 December 2026, after the Week 12 date, and
was never assigned an SCR. On 31 December 2026 Dr. Rashid Naseem
replied to the team's questions: there is no formal late policy and a
consolidated submission is permitted; **the team may independently
select and implement an appropriate change request**; the 29 selected
core files are acceptable; and M0–M4 are to be submitted as separate
documents together, electronically or in print, with final
instructions to follow.

Selected SCR, from brief C8 type 2 (security/compliance obligation):
**an audit trail for final-grade saves and eligibility-code
changes.**

## Change request statement

**Stakeholder:** school administration and any external auditor or
parent dispute process that asks "who changed this grade, from what,
to what, and when?"

**Need:** "Every final-grade save and eligibility-code change must
leave an audit record: the user who made it, the student, course
period and marking period, the old value, the new value, and the
timestamp."

**Why this change is appropriate:** recovery (M2) found that
`student_report_card_grades` and `eligibility` are overwritten in
place (`DBUpsert` / `UPDATE`) with no history of who changed a grade
or an eligibility code, or what the previous value was. In a real
school that is a compliance and dispute-handling gap. The change also
exercises what the reengineering bought: grade saving and eligibility
decisions now pass through thin adapters over pure services, so one
shared audit service can be attached at exactly two adapter points
instead of being scattered through procedural page code.

## Scope of the thin slice

In scope:

- New pure OO service `AuditTrailRecorder` plus immutable
  `AuditLogEntry` value object under `classes/RosarioSIS/Core/`.
- New `audit_log` table: migration SQL for existing installations
  (`installer/audit_log_migration_mysql.sql`,
  `installer/audit_log_migration_postgresql.sql`) and the same
  `CREATE TABLE` appended to both installer schemas
  (`rosariosis_mysql.sql`, `rosariosis.sql`) for fresh installs.
- Audit entries written from two adapter points:
  `FinalGradesSave()` (action `FINAL_GRADE_SAVED`, old/new value as
  "letter percent%", e.g. `B 85%` → `A 96.4%`) and
  `EnterEligibility.php` gradebook and manual-save paths (action
  `ELIGIBILITY_CHANGED`, old/new eligibility code).
- Only actual changes are audited. Re-saving the same value writes
  no row, so the log is a change history, not a save history. A first
  insert is audited with a null old value.

Explicitly out of scope (thin slice):

- No audit viewer/report screen; rows are queryable in the database.
- No auditing of other modules (attendance, scheduling, enrolment).
- No retention/archival policy and no tamper-proofing (hash chain);
  documented as production follow-ups.
- No change to grade or eligibility calculation behaviour.

## Failure policy decision: fail-open in the thin slice

If the audit write fails — most realistically because an existing
installation has not applied the `audit_log` migration yet — the
main operation still succeeds and the recorder returns `false`.
Rationale: RosarioSIS schools upgrade in place, and blocking grade
entry at report-card time because an optional new table is missing
would be a worse operational failure than a missing audit row during
rollout. The trade-off is explicit: strict compliance would prefer
fail-closed (no unaudited change). The documented production
follow-up is to make the migration mandatory in the installer update
path and then switch the recorder to fail-closed. The fail-open
behaviour is itself tested (CT-22).

## Affected modules, files and services

| Item | Change |
|---|---|
| `classes/RosarioSIS/Core/AuditLogEntry.php` | New value object |
| `classes/RosarioSIS/Core/AuditTrailRecorder.php` | New pure service (persister injected) |
| `modules/Grades/includes/FinalGrades.inc.php` | Adapter: read old grade, record after upsert |
| `modules/Eligibility/EnterEligibility.php` | Adapter: record after gradebook/manual save |
| `installer/audit_log_migration_*.sql` | New migration for existing installs |
| `rosariosis_mysql.sql`, `rosariosis.sql` | `audit_log` added for fresh installs |
| `tests/characterization/scr_scenarios.php` | New scenarios CT-15…CT-22 |

Modules touched: Grades and Eligibility (write paths), plus schema.
Attendance, Scheduling and Students are untouched.

## Data impact, reconciliation and rollback

- **New table only.** No existing table, column or row is modified.
  `audit_log` has no foreign keys, so it cannot block or cascade
  into existing data; `actor_id` is nullable for system/unknown
  actors.
- **Reconciliation:** after migration, existing-table row counts and
  checksums must be identical before/after (the migration is a pure
  `CREATE TABLE IF NOT EXISTS`). Audit rows accumulate only from
  real grade/eligibility changes after deployment; the
  characterization run's audit rows in the test database are counted
  and reported separately, outside the golden master.
- **Rollback:** `DROP TABLE audit_log;` plus reverting the SCR
  commit. Because the recorder is fail-open, dropping the table
  first (or reverting code first) is safe in either order; grade and
  eligibility entry keep working throughout.

## Behaviour-preservation analysis

- Existing characterization gate CT-01…CT-14 must stay 14/14 identical
  against the unchanged `golden.json`. No golden scenario captures
  `audit_log`, and the seed-count block in `golden.json` is metadata,
  not part of the scenario comparison; the table count rising from
  95 to 96 in a fresh seed is therefore not a scenario difference.
  If any scenario output does differ, it will be classified in the
  implementation report before anything is accepted.
- User-visible behaviour is unchanged: same screens, same codes,
  same saved grades. The only new effect is audit rows — an
  **intended change** under brief C8.

## Risk assessment

| Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|
| Migration not applied on existing install | Medium | Low | Fail-open recorder; migration files for both database engines |
| Audit table grows unbounded | Medium | Low | Only actual changes logged; retention policy documented as follow-up |
| Sensitive data in audit values | Low | Medium | Values are grade letter/percent and eligibility code only; no free text |
| Extra write slows grade save | Low | Low | One insert per changed student, same database |
| Regression in grade/eligibility saving | Low | High | CT-01…CT-14 golden gate re-run unchanged; recorder cannot throw into caller |
| Actor attribution missing in CLI/batch context | Medium | Low | Nullable `actor_id`; entry still records what/when |

## Effort estimate

Estimated 4 person-hours: impact analysis 0.5h, service + adapters
1.5h, schema/migrations 0.5h, scenarios + verification 1h,
documentation 0.5h. Inside the declared 135 person-hour budget's
contingency; actual hours are recorded when the team confirms them
(actuals still pending, as recorded in the economics report).

## Test strategy

1. Re-run the existing characterization suite (`php run.php`):
   CT-01…CT-14 must remain 14/14 identical, golden hash unchanged.
2. New SCR scenarios CT-15…CT-22 in a separate script
   (`php scr_scenarios.php`) with an in-memory persister: grade
   change writes a row with correct old/new values, actor and
   context attribution, no-change re-save writes no row, first
   insert audited with null old value, eligibility change audited,
   unchanged eligibility not audited, unknown actor null, and
   persister failure fail-open.
3. Verify audit rows actually written to the test database during a
   characterization run (count and sample), reported separately from
   the golden gate.
4. PHP syntax check on every changed file.

## Rollback

Revert the single SCR commit and/or `DROP TABLE audit_log;`. No
existing data is affected in either order (fail-open recorder).
