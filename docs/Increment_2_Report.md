# Increment 2 Report — Attendance Daily Decision + Scheduling Conflict Decision

COMP-473 Software Re-engineering CCP, WS5 (Transform), Increment 2 of 3.
Implemented 30 December 2026 in the working copy
(`hidden_files/working/rosariosis-team/`), on top of Increment 1 and
ahead of the plan target of 3 Jan 2027. The `increment-2` tag itself is
**not** created yet: it waits for team-repository creation and
second-member review (Delta Plan §4). Baseline: upstream commit
`5eb503245dc40c680c079457bdd7dbf2f4639718`, candidate clone untouched
and verified clean after the work.

## 1. Impact analysis (before the change)

- **Objective / trace:** M1 targets T2 (extracted OO services, now 4 of
  ≥3), T3 (globals, partial), T6 (smell types); Decision Log D-08
  (increment sequence), D-13 (services in `classes/RosarioSIS/Core/`
  via the existing autoloader). Business rules BR-03 (manual scheduling
  warnings/refusal), BR-04 (filled seats input unchanged), BR-06
  (daily attendance state), BR-13 (report-card absence sums downstream,
  unchanged).
- **Finding:** the daily-attendance decision (minutes present,
  calendar-versus-config full-day fallback, `1.0 / .5 / 0.0` state) was
  inline in `UpdateAttendanceDaily.fnc.php` next to its SQL, and the
  SQL builder read the global `$DatabaseType`. The manual-scheduling
  decision (full / duplicate-course / period-conflict warnings and
  exact-duplicate refusal) was inline in the `choose_course` block of
  `Schedule.php`, and the day-overlap rule was duplicated in
  `VerifySchedule()` in the same file.
- **Callers of `UpdateAttendanceDaily()`** (signature unchanged):
  `modules/Attendance/TakeAttendance.php`, `AddAbsences.php`,
  `Administration.php`, `FixDailyAttendance.php`,
  `includes/DailySummary.php`. `AttendanceDailyTotalMinutesSQL()` also
  has a direct caller in `modules/Custom/AttendanceSummary.php`; its
  new database-type argument is optional with a legacy-compatible
  default, so that caller is unchanged.
- **Scheduling entry point:** `Schedule.php?modfunc=choose_course`;
  only the decision block changed. Queries, seat counting
  (`calcSeats0()`), the `Prompt(...)` confirmation, the `schedule`
  insert and the `Scheduling/Schedule.php|schedule_student` hook are
  untouched. `VerifySchedule()` now calls the same day-overlap rule;
  the automatic scheduler (`Scheduler.php`) is not rewired (recorded
  residual).
- **Data tables written by the touched paths:** `attendance_day`
  (insert/update/comment) and `schedule` (insert after confirmation).
  No schema change in this increment (Decision Log D-07; the SCR later added the `audit_log` table).
- **Protecting scenarios:** CT-02 (clean schedule, seats 10 → 11),
  CT-03 (conflict/full warn-then-confirm, duplicate warns, exact
  duplicate refused), CT-04 (150→1.0, 100→0.5, 125 half-day→0.5,
  0→0.0), CT-05 (ADA 92.31%), CT-08/CT-12 (report-card absence sums);
  full suite run regardless.

## 2. What was created and changed

Created (Delta service layer, namespace `RosarioSIS\Core`, loaded by
the existing `Warehouse.php` autoloader; no new framework or Composer
dependency):

| File | Lines | Responsibility |
|---|---:|---|
| `classes/RosarioSIS/Core/AttendanceDailyCalculator.php` | 95 | Minutes-present arithmetic, full-day-minutes fallback, state-value decision with named constants |
| `classes/RosarioSIS/Core/ScheduleConflictChecker.php` | 118 | Warning/refusal decision plus the shared day-overlap rule |
| `classes/RosarioSIS/Core/ScheduleDecision.php` | 42 | Value object: warning keys in legacy order + refusal flag |

Changed (thin adapters; SQL, session/config reads, persistence and
rendering stay in place):

| File | Change |
|---|---|
| `modules/Attendance/includes/UpdateAttendanceDaily.fnc.php` | `UpdateAttendanceDaily()` delegates fallback + state decisions; `AttendanceDailyTotalMinutesPresent()` delegates minutes-present arithmetic (plugin filter hook unchanged); `$DatabaseType` global replaced by an explicit `$database_type` argument threaded from the adapter boundary through `AttendanceDailyTotalMinutes()` into `AttendanceDailyTotalMinutesSQL()`, with a legacy default for existing external callers. File 270 → 284 physical lines (adapter translation and comments); `UpdateAttendanceDaily()` span 99 → 98 lines |
| `modules/Scheduling/Schedule.php` | `choose_course` delegates the warning/refusal decision and maps warning keys to the existing translated strings in legacy order; queries, seat SQL, confirmation prompt, insert and hook unchanged. `VerifySchedule()` day-overlap block delegates to `daysConflict()`. File 829 → 832 physical lines |

Diff against the Increment 1 state: 5 files, +344 / −72 lines
(`hidden_files/working/increment-2.patch`). This is an Increment 2-only
patch, not cumulative; `increment-1.patch` holds the previous step.

Service purity check: no `global`, `$_SESSION`, `$_REQUEST`, database
calls, `date()`, `time()` or `echo` anywhere in the three new service
files (grep-verified). Every input arrives as an argument: minutes,
calendar/config values, seat counts, existing schedule facts and day
strings.

Behaviour details preserved exactly:

- Attendance state strings `'1.0'`, `'.5'`, `'0.0'` and thresholds
  (at least full day, at least half day); minutes-present arithmetic
  `total − absent − half/2`; no-scheduled-minutes early return (no
  daily row); calendar minutes empty or the string `'999'` fall back
  to the configured full-day minutes, any other calendar value wins;
  when no full-day config is set, scheduled total minutes remain the
  denominator, as before.
- Scheduling warning order full → duplicate course → period conflict,
  with the same translated strings; full-section warning only when a
  seat limit is set and filled seats reach it; warn-and-confirm flow
  unchanged; exact same course period refused as an error, taking
  precedence over confirmation. The exact-duplicate check still
  compares the candidate with the first existing same-course row, as
  the legacy page did; both sides are compared as strings, which
  matches the observed MariaDB behaviour pinned by CT-03.
- Day-overlap rule including the length-sum shortcut (combined
  day-string length over 7 means conflict), now in one home shared by
  `choose_course` and `VerifySchedule()`.
- Generated attendance SQL is unchanged for both dialects; only the
  source of the database-type value moved from a global read inside
  the SQL builder to an explicit argument supplied at the adapter
  boundary (the value still originates from global configuration,
  like other adapter context).

## 3. Behaviour-preservation evidence (C1)

Environment: Ubuntu 24.04.5, PHP 8.3.6, MariaDB 10.11.14, dedicated
`rosariosis_test` database. The suite was pointed at the working copy
with the existing `ROSARIOSIS_ROOT` override; database settings were
supplied from the local runtime configuration through the environment.
`golden.json` was not touched.

| Run | Code | Result | Runtime |
|---|---|---|---|
| Before Increment 2 (Increment 1 state) | Working copy with Increment 1 | **14/14 PASS (100%)** | 3.639s |
| After Increment 2, run 1 | Working copy with both increments | **14/14 PASS (100%)** | 3.706s |
| After Increment 2, run 2 | Working copy with both increments | **14/14 PASS (100%)** | 3.493s |

Identical-result percentage: **100%** (14/14), above the brief's 95%
floor. No differences to classify. Golden SHA-256 before and after:
`dc3882382b39bcf4a531283b2b8548ddaf0e6bc560abaa78e5376888e93eaae8`
(unchanged). `php -l` clean on both changed files and all three new
service files.

## 4. Data reconciliation (C3)

No schema change in this increment. Derived-data counts and checksums on the seeded test
database after a full suite run, before vs after the increment
(checksum = sum of CRC32 over ordered key/value columns; eligibility
compared by student/course-period/code, excluding the run-date stamp,
matching the suite's documented normalisation):

| Table | Before | After | Result |
|---|---|---|---|
| `attendance_day` | 10 rows, checksum 16606045404 | 10 rows, checksum 16606045404 | Identical |
| `schedule` | 22 rows, checksum 48478625739 | 22 rows, checksum 48478625739 | Identical |
| `eligibility` (control) | 12 rows, checksum 25028603402 | 12 rows, checksum 25028603402 | Identical |
| `student_report_card_grades` (control) | 28 rows, checksum 59848853696 | 28 rows, checksum 59848853696 | Identical |
| `attendance_period` (source control) | 12 rows, checksum 20636738798 | 12 rows, checksum 20636738798 | Identical |
| `gradebook_grades` (source control) | 29 rows, checksum 75126477298 | 29 rows, checksum 75126477298 | Identical |

## 5. Metrics before / after (C5)

Same scripts and method as `Baseline_Metrics.md`
(`measure_core.py`, `measure_baseline.py`) on the same frozen 29-file
list; new service files are reported separately and do not inflate the
baseline core. "Before" is the Increment 1 state.

| Metric | Baseline | After Inc 1 | After Inc 2 | Reading |
|---|---:|---:|---:|---|
| Core code lines | 9,624 | 9,575 | 9,574 | −1 this increment; adapter translation offsets the extracted decision code |
| Core physical lines | 13,610 | 13,550 | 13,567 | +17; explanatory comments and explicit argument threading |
| Core global statements | 35 | 35 | **34** | `$DatabaseType` global removed from the attendance SQL builder; value now explicit from the adapter boundary |
| Functions over 100 lines | 13 | 12 | 12 | No long-method claim this increment (page-script extraction) |
| Mean / median function span | 60.1 / 42 | 59.6 / 42 | 59.6 / 43.5 lines | Longest routine still 806 (`ReportCardsGenerate()`, deferred) |
| Extracted services | 0 | 2 (+2 value objects) | **4 (+3 value objects, 520 service-layer lines)** | M1 target T2 (≥3) met |
| Day-overlap rule homes | 2 copies in `Schedule.php` | 2 | **1** (`daysConflict()`) | Duplicated logic removed |
| Textual duplication | 2,319 (33.41%) | 2,312 (33.42%) | 2,309 (33.30%) | Textual upper bound over the whole core; rule-level duplication is what was removed |

Smell types addressed by this increment: mixed responsibilities
(decision separated from SQL/rendering in two modules), primitive
obsession (state values and warning keys behind named decisions),
hidden configuration (full-day minutes and fallback rule explicit),
global state (one `$DatabaseType` global removed), duplicated logic
(day-overlap single home). Cumulative distinct smell types across
Increments 1–2: duplicated logic, primitive obsession, mixed
responsibilities, hidden configuration, long method, global state —
6 of the brief's minimum 5, with Increment 3 still to add data
clumps.

M1 target T3 (globals 35 → ≤28) remains forecast to miss overall, as
recorded in the Delta Plan: most remaining globals are ListOutput
display callbacks (`$THIS_RET`, `$_ROSARIO`) outside the calculation
seams. The extracted services have 0 global/session reads.

## 6. Manual smoke test

Working copy served with the PHP built-in server against the local
installer-seeded database (temporary `config.inc.php`, removed
afterwards; no credentials recorded). Teacher login redirected to the
portal as expected, and the four touched-area pages rendered with
HTTP 200 and no fatal/parse errors or warnings:
`Attendance/TakeAttendance.php`, `Attendance/Percent.php`,
`Scheduling/Schedule.php`, `Scheduling/Courses.php`. The installer
seed has no courses, so this checks page rendering and login only;
the decision paths themselves are exercised by CT-02/CT-03/CT-04/
CT-05/CT-12 on the seeded test database.

## 7. Rollback procedure

Code rollback: discard the Increment 2 working-copy changes (or, once
the team repository exists, revert the merge / check out the
`increment-1` tag). The two adapter files return to their Increment 1
content and the three service files are removed; nothing else
references them. `increment-2.patch` records the exact change set.
Data rollback: none needed — no schema change in this increment, and
`attendance_day`/`schedule` rows written during testing live in the
disposable `rosariosis_test` database, which the suite rebuilds from
installer schema + seed on every run. Rollback was effectively
rehearsed by the pre-change run on the Increment 1 state (14/14)
before the change was applied.

## 8. Effort note

Plan estimate for Increment 2 was 14 person-hours including
implementation, regression, report and review. Implementation and
verification were completed in one working session on 30 Dec 2026;
second-member review and team-repository tagging are still outstanding
and will be logged in `EFFORT_LOG.md` when they happen. No person-hour
actual is claimed here beyond that.

## 9. Limitations and outstanding items

- Tag `increment-2` and second-member review pending team-repository
  creation (Hamza/Ubaid GitHub usernames and repo owner unconfirmed).
  No commit was made and no contribution fabricated.
- MariaDB path only; PostgreSQL end-to-end behaviour of the adapters
  is unexercised (services are dialect-free PHP; the explicit
  database-type argument keeps both SQL branches intact).
- The automatic scheduler (`Scheduler.php`) still has its own conflict
  logic; only manual scheduling and `VerifySchedule()` share the
  extracted rule. Recorded residual for WS6.
- `_str_split()` in `Schedule.php` is now unused inside that file; it
  is kept because other code or plugins may call it.
- The Warehouse autoloader resolves `classes/...` relative to the
  working directory, as it does for existing classes; pages and the
  characterization harness run from the application root. Demo-laptop
  verification still pending.
- Core code lines barely move this increment (−1): the value is the
  decision separation and global removal, not line reduction, and the
  report does not claim otherwise.
