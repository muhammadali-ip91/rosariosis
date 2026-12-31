# RosarioSIS Characterization Suite (WS3 Safety Net)

Golden-master characterization tests for the COMP-473 RosarioSIS Academic
Performance Core (Students, Scheduling, Attendance, Grades, Eligibility).
The suite captures what the **untouched** code actually does — including
warning-only scheduling conflicts and other faults — before any
transformation increment starts.

## One command

From this directory:

```bash
php run.php
```

That single command:

1. Drops and recreates the dedicated test database `rosariosis_test`.
2. Imports the upstream MySQL installer schema (`rosariosis_mysql.sql`).
3. Applies the deterministic academic seed (`seed.php`).
4. Runs scenarios CT-01 to CT-14 against the real application code.
5. Compares normalized output with `golden.json`, prints PASS/FAIL per
   scenario plus a summary.
6. Then runs the SCR audit-trail scenarios CT-15 to CT-22
   (`scr_scenarios.php`) as a **separate gate**, reported after the
   characterization summary (`SCR scenarios: 8/8 PASS`). The SCR gate
   never reads or writes `golden.json`. Exit code is non-zero if
   either gate fails. `php scr_scenarios.php` runs the SCR gate
   alone.

Normal mode **never** writes `golden.json`.

Baseline capture (untouched code only, or after classifying differences):

```bash
php run.php --capture-golden
```

Standalone seed/reset (prints seed counts as JSON):

```bash
php seed.php
```

## Setup

Requirements: PHP 8.x CLI with `mysqli`, `pdo_mysql`, `mbstring`,
`gettext`, `intl`; MariaDB/MySQL server. No PHPUnit or Composer install
is needed — the runner is plain PHP, which keeps the clean-checkout
setup inside the brief's 30-minute budget.

Database access is resolved in this order:

1. Environment variables `ROSARIOSIS_TEST_DB_HOST`,
   `ROSARIOSIS_TEST_DB_PORT`, `ROSARIOSIS_TEST_DB_USER`,
   `ROSARIOSIS_TEST_DB_PASSWORD`, `ROSARIOSIS_TEST_DB_NAME`
   (default name `rosariosis_test`).
2. Otherwise the application `config.inc.php` supplies host/port/user/
   password and only the database name is replaced with the test name.

The application root is resolved from `ROSARIOSIS_ROOT`, else the local
runtime copy (`../runtime/rosariosis-local`), else the repository root
when this folder lives at `tests/characterization/` in the team repo.

One-time database grant (run as a MariaDB admin, adjust user/host):

```sql
CREATE DATABASE IF NOT EXISTS rosariosis_test
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci;
GRANT ALL PRIVILEGES ON rosariosis_test.* TO 'rosariosis_user'@'127.0.0.1';
```

Safety guard: `seed.php` refuses to reset a database whose name does not
contain `test`, unless `ROSARIOSIS_ALLOW_NON_TEST_DB=1` is explicitly set.
The main local database is never touched.

How application code is driven without modifying it: the runner builds a
temporary symlink overlay of the application tree whose `config.inc.php`
points at `rosariosis_test`, then executes each scenario action in a
subprocess with a controlled session/request. The overlay is deleted
after the run. Page-script logic that cannot be called as a function
(`Scheduling/Schedule.php`, `Attendance/Percent.php`,
`Eligibility/EnterEligibility.php`) is included as a real page request;
calculation logic is called through its real functions
(`SaveEnrollment()`, `calcSeats0()`, `UpdateAttendanceDaily()`,
`FinalGradesQtrOrProCalculate()`, `FinalGradesSemOrFYCalculate()`,
`FinalGradesSave()`, `GetMPAbsences()`, `AllowUse()`/`AllowEdit()`).
SQL in the runner only reads back state; business logic is not copied
into the tests.

## Seed design

`seed.php` imports the installer schema (96 tables since the SCR added
`audit_log`, 4 views, 3 triggers,
6 routines; school year 2026, Quarter 1 = marking period 4,
2026-06-13 to 2026-09-13) and adds a fixed academic chain with explicit
IDs: 12 named students, 7 courses, 8 course periods, schedule,
attendance codes/records, gradebook types/assignments/grades, final
grades, eligibility activities/records and teacher gradebook config.

Boundary cases baked into the seed:

- Eligibility: Aisha PASSING (96.4%), Bilal BORDERLINE (61.8%, D-,
  GPA 0.75 < half of 4.0), Chen FAILING (29.1%, F), Dana INCOMPLETE
  (excused from both graded assignments, extra credit only → N/A).
- Credit: grade scale passing GP pinned to 1.00, so D- (0.75) and F
  earn no credit while A/B+/A- earn credit.
- Weighting: Algebra is unweighted; Weighted Chemistry uses category
  weighting (labs 30%, exams 70%) **and** assignment weighting.
- Attendance: present/tardy/absent/half-day codes over three 50-minute
  periods; full day = 150 minutes present, half state at 100/125,
  zero state at 0. Art Studio does not take attendance.
- Scheduling: period conflict, duplicate course in another section,
  exact duplicate course period, and a full 1-seat Art section.
- Marking periods: semester grade = 40% Q1 + 60% Q2; an N/A quarter
  is skipped by the semester calculation.
- Ungraded course period (Advisory, no grade scale) returns no final
  grades.

Seeded test-account passwords are generated per run by the runner and
passed through the environment; no password is stored in this folder or
printed. Standalone `php seed.php` generates and discards one.

## Scenarios

| ID | Scenario | Real code path |
|---|---|---|
| CT-01 | Enrol student; overlapping enrolment refused | `SaveEnrollment()` |
| CT-02 | Schedule enrolled student; seat count 10 → 11 | `Schedule.php` + `calcSeats0()` |
| CT-03 | Period conflict / duplicate course / exact duplicate / full section, with and without confirmation | `Schedule.php` Prompt path |
| CT-04 | Mixed present/absent/tardy/half-day → daily minutes/state | `UpdateAttendanceDaily()` |
| CT-05 | Average daily attendance over pinned 2026-09-07..11 window | `Percent.php` page + DB state |
| CT-06 | Unweighted, weighted, excused/extra-credit, ungraded totals | `FinalGradesQtrOrProCalculate()` |
| CT-07 | Final grades saved across 3 courses; GPA, class average/rank, credit boundary | `FinalGradesSave()`, `GetClassAveragePercent()`, `GetClassRank()`, `GetGpaOrTotalRow()` |
| CT-08 | Report-card rows + absence lines | DB state + `GetMPAbsences()`/`GetYTDAbsences()` |
| CT-09 | Eligibility PASSING from gradebook | `EnterEligibility.php?modfunc=gradebook` |
| CT-10 | Eligibility BORDERLINE / FAILING / INCOMPLETE | State after CT-09 page run |
| CT-11 | Grade change flips eligibility FAILING → PASSING | `EnterEligibility.php` re-run |
| CT-12 | Full/half-day absences → report-card absence count | `GetMPAbsences()`/`GetYTDAbsences()` |
| CT-13 | Semester grade from weighted quarters; N/A quarter skipped | `FinalGradesSemOrFYCalculate()` + `FinalGradesSave()` |
| CT-14 | Admin/teacher/parent/student access matrix + login verification | `AllowUse()`, `AllowEdit()`, `password_verify()` |

Scenarios run in order against one seeded database; later scenarios use
state created by earlier ones (for example CT-07 overwrites the seeded
Q1 final grades, and CT-13 then combines the recalculated Q1 with the
seeded Q2). Do not run scenarios individually or reorder them without
recapturing the golden file and recording why.

## Determinism and normalisation

- Fixed seed IDs, dates, marking periods and configuration
  (`ATTENDANCE_FULL_DAY_MINUTES=0`, eligibility entry window Mon–Fri,
  grade-scale passing GP 1.00, teacher weighting config).
- Assignment due dates are in Aug/Sep 2026 and grades are present, so
  gradebook "active assignment" checks do not depend on the run date.
- Normalised away, and only these:
  - Eligibility row `school_date` (the page stamps the run date) — the
    eligibility **code** is captured, not the date.
  - Session/CSRF tokens and overlay paths (never captured).
  - Numeric formatting: integral floats canonicalised to integers
    (`1.0` → `1`), other floats rounded to 4 decimals.
  - HTML is reduced to text with cell separators; only warning phrases,
    percentages and a summary excerpt are captured, not raw markup.
- Everything else — percents, letters, GP values, credits, seat counts,
  minutes, state values, access booleans, error/warning text — is
  compared exactly.

Verified 30 Dec 2026: two consecutive normal-mode runs from reset both
reported 14/14 PASS with an unchanged golden hash (see
`files/Characterization_Baseline_Run.md`).

## Golden updates and difference classification

`golden.json` was captured from untouched code at upstream commit
`5eb503245dc40c680c079457bdd7dbf2f4639718`. After each transformation
increment:

1. Run `php run.php`. Identical-result percentage must be at least 95%
   (with 14 scenarios that means 14/14 in practice; 13/14 = 92.9%).
2. For every FAIL, classify the difference in the increment report as
   **intended change**, **defect fixed**, or **regression**, with
   before/after values and a decision-log reference.
3. A regression blocks the increment tag until fixed or rolled back.
4. Only after classification may the golden file be recaptured with
   `--capture-golden`, and the recapture commit must reference the
   classification table. Never edit `golden.json` by hand to make a
   run pass, and never delete/weaken a scenario to raise the percentage.

## Limitations

- MySQL/MariaDB only; the PostgreSQL schema path is not exercised.
- Report-card PDF generation (`ReportCardsGenerate()`, 806 lines) is
  not rendered; CT-08 captures the underlying rows and absence lines.
  PDF output also depends on wkhtmltopdf, which is not installed here.
- Login is verified by `password_verify()` against seeded hashes plus
  the `AllowUse()`/`AllowEdit()` access matrix, not by a browser
  session. Full UI login was verified separately in the local-run check.
- Eligibility entry-window behaviour is captured as rendered/not
  rendered; because the page uses the current date, the exact window
  dates are not golden-compared.
- No code-coverage figure is claimed: neither Xdebug nor PCOV is
  available in this environment. Coverage equivalent = 14 scenarios
  covering all 5 core modules and every calculation path the increments
  extract; see `files/Baseline_Metrics.md`.
- The symlink overlay assumes a POSIX filesystem. On Windows, run under
  WSL or copy the application tree and point `ROSARIOSIS_ROOT` at the
  copy with a test `config.inc.php`.
- Demo-laptop setup (PHP/MariaDB versions, grant, runtime) still needs
  verification on the actual demo machine.
