# Delta Design and Reengineering Plan — RosarioSIS Academic Performance Core

COMP-473 Software Re-engineering CCP, WS4 (Plan the Delta).
Plan date: 30 December 2026. Baseline commit:
`5eb503245dc40c680c079457bdd7dbf2f4639718`.
Frozen core: 29 files, 5 modules, 9,624 code lines, 0 classes,
35 global statements, 90 functions, 13 functions over 100 lines,
longest routine 806 physical lines (`Core_Scope_Freeze.md`,
`Baseline_Metrics.md`).

Status at plan time: M1 decision report, recovery package,
characterization suite and baseline metrics are complete (30 Dec 2026).
The suite passes 14/14 scenarios in two consecutive runs from reset
(`Characterization_Baseline_Run.md`). No transformation code has been
written yet. This document is the design and plan only; increments are
implemented after it, one tag at a time.

## 1. Strategy: incremental strangler migration

**Chosen strategy: incremental reengineering** (M1 decision), using the
strangler pattern. Calculation and policy decisions are extracted from
procedural page scripts and include files into object-oriented services.
Existing entry points (page scripts, procedural functions, URLs, form
fields, database schema) stay in place and delegate to the services.
Old and new code coexist after every increment; the system is runnable
at every tag (brief C2). No big-bang cutover.

Why incremental, not complete reengineering:

1. The core's value is its accumulated rules (M1 §3); a complete
   rewrite would have to rediscover every boundary case the
   characterization suite now pins.
2. The timetable is compressed (M4 closes 3 Jan 2027, M5 ends 17 Jan)
   and the team is also carrying other courses. Three small,
   independently verifiable increments fit; a full-core conversion
   does not.
3. Each increment can be rolled back to the previous tag without
   touching data, because no increment changes the schema (§7).
4. The brief requires at least 3 tagged increments and a runnable
   system after each (WS5, C2); incremental migration is the direct
   way to evidence that.

Process tailoring: the Reference Model is followed in order
(evaluate → recover → safety net → plan → transform → verify →
justify), compressed because work started 30 Dec inside the M4 window.
Milestone evidence M0–M3 is produced late with real dates; nothing is
backdated (Decision Log D-11). The Phase Model is tailored to a
procedural-to-OO migration: object identification came from recovery
(Recovery Package §3.2), and restructuring is limited to calculation/
policy seams rather than page redesign.

## 2. Delta architecture

```text
Browser (admin / teacher / student / parent)
        |
        v
index.php / Modules.php?modname=...        <- unchanged entry points
        |
        v
Warehouse.php bootstrap                    <- unchanged
  config, database, session context,
  spl_autoload_register: classes/<Namespace/Path>.php
        |
        v
Module page scripts / include files        <- thin adapters after Delta
  - read $_REQUEST / $_SESSION context
  - run existing SQL queries (persistence boundary)
  - build explicit input objects (config, dates, IDs, rows)
  - call ONE service for the decision/calculation
  - persist result with existing DBInsert/DBUpdate/DBUpsert
  - render existing HTML / warnings / redirects
        |
        v
classes/RosarioSIS/Core/                   <- NEW Delta service layer
  GradebookPointsCalculator   EligibilityEvaluator
  AttendanceDailyCalculator   ScheduleConflictChecker
  FinalGradeCalculator        CreditPolicy
  + small value objects (config, result, decision)
  Pure PHP: no SQL, no $_SESSION/$_REQUEST, no globals,
  no echo, no current-date reads. Same inputs -> same outputs.
        |
        v
PostgreSQL or MySQL/MariaDB                <- schema unchanged
  99 tables, triggers, routines (credit(), set_class_rank_mp())
  remain part of the system under test
```

### 2.1 Dependency rules

1. **Services depend on nothing in RosarioSIS.** No `DBGet`, no
   `UserSchool()`/`UserSyear()`/`UserMP()`, no `ProgramUserConfig()`,
   no `Config()`, no `date()`/`time()`, no globals, no superglobals.
   Every value a rule needs arrives as a constructor or method
   argument. This is what makes the services unit-testable and is the
   measurable form of M1 target T3 ("0 direct global/session reads
   inside extracted services").
2. **Adapters own context and persistence.** Page scripts and existing
   procedural functions keep reading session/request/config, running
   SQL, and writing results. An adapter translates legacy rows
   (`PARTIAL_POINTS`, `STATE_VALUE`, …) into service inputs and
   translates service outputs back into legacy values, warning strings
   and database columns. Translation code is deliberately boring and
   visible in the diff.
3. **One decision, one home.** After an increment, the extracted rule
   exists only in the service. The old inline copy is deleted in the
   same increment; keeping both "just in case" would recreate the
   duplication smell and make behaviour drift undetectable.
4. **Behaviour preservation beats cleanliness.** Rounding, null/N/A
   handling, string state values (`'1.0'`, `'.5'`, `'0.0'`), warning
   order and refusal-vs-confirm semantics are preserved exactly, even
   where they look odd. A suspected fault is recorded in the gap list
   and changed only as a classified defect fix, never silently inside
   a refactoring increment (brief C1).
5. **Database logic stays in the database.** The `credit()` function,
   class-rank procedure and report-card triggers are not moved into
   PHP. Services compute the PHP-side decision; adapters keep calling
   the same database objects with the same arguments. Moving half a
   rule across the PHP/SQL boundary is how silent behaviour change
   happens (Recovery Package §2.4).
6. **No new framework, no Composer dependency.** Services use the
   existing `Warehouse.php` autoloader
   (`classes/RosarioSIS/Core/<Class>.php`, namespace
   `RosarioSIS\Core`), matching how `classes/RosarioSIS/Functions/`
   already works. PHP version floor stays the upstream one; typed
   signatures use only widely supported PHP 7.4+ syntax, verified on
   the local PHP 8.3.6 runtime and to be re-verified on the demo
   laptop.

### 2.2 Explicit context, configuration and dates

The recovered core reads hidden context everywhere: current school,
school year, marking period, course period, teacher gradebook config,
eligibility window config, attendance full-day minutes and the current
date (Recovery Package §2.3). The Delta does not remove that context
from the application; it makes it explicit at the service boundary:

| Hidden input today | Delta treatment |
|---|---|
| `ProgramUserConfig('Gradebook')` WEIGHT / WEIGHT_ASSIGNMENTS flags | `GradebookConfig` value object built by the adapter |
| `ProgramConfig('eligibility')` window + `date('w')` week calculation | Window dates computed by adapter, passed as `Y-m-d` strings; evaluator itself is date-free |
| `Config('ATTENDANCE_FULL_DAY_MINUTES')` + calendar minutes + `999` sentinel | Adapter fetches both values; `AttendanceDailyCalculator::resolveDayMinutes()` owns the fallback rule |
| `SchoolInfo('REPORTING_GP_SCALE')` | Passed as a float argument to `EligibilityEvaluator` |
| `UserSchool()/UserSyear()/UserMP()/UserCoursePeriod()` | Stay in adapters and SQL scope clauses; never enter services |
| `CURRENT_DATE` inside gradebook SQL | Stays in adapter SQL (unchanged query); documented as a residual date dependence |
| Global `$warning` in semester calculation | Replaced by a result object carrying the warning flag; adapter sets `$warning` exactly as before |
| Global `$DatabaseType` in attendance SQL builder | Passed as an explicit string argument with a legacy-compatible default at the adapter call site |

### 2.3 Error and warning behaviour

Services never echo, redirect or throw for ordinary business outcomes.
They return result/decision objects; adapters reproduce the legacy
surface behaviour:

- Scheduling warnings keep their exact translated strings and order
  (full section, duplicate course, period conflict), the
  confirm-or-refuse flow (`Prompt(...)`) stays in `Schedule.php`, and
  exact-duplicate refusal stays an error, not a warning.
- Eligibility codes remain the four legacy strings `PASSING`,
  `BORDERLINE`, `FAILING`, `INCOMPLETE`, in the same precedence order
  (INCOMPLETE before FAILING before BORDERLINE).
- Final-grade N/A remains `null` percent with the same letter-grade
  lookup path; percent clamping to `9.999`/`0` and rounding to one
  decimal are preserved inside the calculator.
- Attendance state values remain the strings `'1.0'`, `'.5'`, `'0.0'`
  so database comparisons and report-card absence sums are unchanged.
- Invalid or empty inputs follow the legacy path (for example,
  ungraded course period returns no final grades) rather than raising
  new exceptions that page scripts are not written to catch.

## 3. Service catalogue

All classes live in `classes/RosarioSIS/Core/`, namespace
`RosarioSIS\Core`, one class per file, autoloaded by the existing
`Warehouse.php` autoloader. Signatures below are the design contract;
implementation may add private helpers but must not widen inputs to
session/config/database access.

### 3.1 `GradebookPointsCalculator` (Increment 1)

Responsibility: aggregate per-assignment-type partial points into one
gradebook ratio, for both final-grade and eligibility callers. This is
the duplicated rule found in recovery (gap G10): final grades aggregate
in `FinalGradesQtrOrProCalculate()` while eligibility re-implements a
near-copy inline in `EnterEligibility.php`. The two copies are **not**
identical — final grades support assignment weighting and unweighted
point sums; eligibility supports category weighting only and uses a
different total-percent denominator — so the calculator exposes two
explicit modes over one shared aggregation core instead of pretending
the behaviours are the same.

```php
namespace RosarioSIS\Core;

final class GradebookConfig {
    public function __construct(
        bool $weightCategories,   // Gradebook WEIGHT
        bool $weightAssignments   // Gradebook WEIGHT_ASSIGNMENTS (final grades only)
    );
}

final class GradebookResult {
    public ?float $ratio;        // null = N/A (all excused / extra-credit only)
    public float $totalPercent;  // denominator actually used; 0 => N/A case
}

final class GradebookPointsCalculator {
    /** Final-grade mode: category weighting, assignment weighting, unweighted sums. */
    public function forFinalGrade(array $partialRows, GradebookConfig $config): GradebookResult;

    /** Eligibility mode: category weighting or plain ratio; no assignment weighting. */
    public function forEligibility(array $partialRows, bool $weightCategories): GradebookResult;
}
```

- Inputs: partial rows as already fetched by existing SQL, each with
  `PARTIAL_POINTS`, `PARTIAL_TOTAL`, `FINAL_GRADE_PERCENT` and, in
  final-grade weighted-assignment mode, `PARTIAL_WEIGHT` /
  `PARTIAL_WEIGHTED_GRADE`. Excused/negative points are already
  normalised to `0` by the existing SQL `CASE` expressions; the
  calculator does not re-decide that.
- Invariants: a partial row with `PARTIAL_TOTAL == 0` is skipped in
  weighted modes exactly as today; `totalPercent == 0` yields
  `ratio = null` in final-grade mode and is reported faithfully in
  eligibility mode so the evaluator can return `INCOMPLETE`;
  assignment-weighted override applies only when weights and
  total percent are both positive, as today.
- Source: `modules/Grades/includes/FinalGrades.inc.php:214-341`
  (`FinalGradesQtrOrProCalculate`, aggregation at lines 252–337) and
  `modules/Eligibility/EnterEligibility.php:52-176` (aggregation at
  lines 110–130). Points SQL stays in
  `FinalGradesGetAssignmentsPoints()` (`FinalGrades.inc.php:523-637`)
  and in the eligibility page query; only the arithmetic moves.
- Protected by: CT-06 (unweighted/weighted/excused totals), CT-09,
  CT-10, CT-11 (eligibility outcomes and grade-change flip).

### 3.2 `EligibilityEvaluator` (Increment 1)

Responsibility: map a gradebook result plus the matched letter-grade
row to one of the four eligibility codes (business rule BR-11).

```php
final class EligibilityEvaluator {
    public const PASSING = 'PASSING';
    public const BORDERLINE = 'BORDERLINE';
    public const FAILING = 'FAILING';
    public const INCOMPLETE = 'INCOMPLETE';

    /**
     * @param array|null $grade Matched report_card_grades row (GPA_VALUE), or null.
     */
    public function evaluate(?array $grade, float $totalPercent, float $reportingGpScale): string;
}
```

- Invariants (legacy precedence, preserved exactly):
  `totalPercent == 0` → `INCOMPLETE`; else missing grade or empty/zero
  `GPA_VALUE` → `FAILING`; else `GPA_VALUE < reportingGpScale / 2` →
  `BORDERLINE`; else `PASSING`.
- The letter-grade lookup (`_makeLetterGrade`) and all persistence
  (update-in-window vs insert, roster-scoped manual save, completion
  record) stay in `EnterEligibility.php` as adapter code. Manual
  eligibility entry is not changed by this increment.
- Source: `modules/Eligibility/EnterEligibility.php:132-176`.
- Protected by: CT-09 (PASSING), CT-10 (BORDERLINE/FAILING/INCOMPLETE),
  CT-11 (flip after grade change), CT-12 (attendance alone does not
  change eligibility).

### 3.3 `AttendanceDailyCalculator` (Increment 2)

Responsibility: the daily-attendance arithmetic of BR-06 — minutes
present from absent/half-day minutes, full-day-minutes resolution, and
the `1.0 / .5 / 0.0` state decision.

```php
final class AttendanceDailyCalculator {
    /** total - absent - half/2; caller handles the no-scheduled-minutes case. */
    public function minutesPresent(float $totalMinutes, float $absentMinutes, float $halfDayMinutes): float;

    /** Calendar minutes win; null/empty/'999' falls back to configured full-day minutes. */
    public function resolveDayMinutes($calendarMinutes, $configuredMinutes): float;

    /** Legacy string state value: '1.0', '.5' or '0.0'. */
    public function stateValue(float $minutesPresent, float $dayMinutes): string;
}
```

- Invariants: `minutesPresent >= dayMinutes` → `'1.0'`;
  `>= dayMinutes / 2` → `'.5'`; otherwise `'0.0'`. The
  no-scheduled-minutes early return (`total == 0` → no daily row) and
  the `attendance_day` insert/update/comment logic stay in
  `UpdateAttendanceDaily()`; the `do_action` filter hook stays in the
  adapter so plugins keep working.
- The attendance SQL builder's global `$DatabaseType` read
  (`UpdateAttendanceDaily.fnc.php:203`) becomes an explicit argument
  supplied by the existing callers, removing one core global without
  changing the generated SQL for either dialect.
- Source: `modules/Attendance/includes/UpdateAttendanceDaily.fnc.php:18-129`
  (state decision lines 63–72, calendar fallback lines 37–61) and
  `AttendanceDailyTotalMinutesPresent()` lines 130–167.
- Protected by: CT-04 (150→1.0, 100→0.5, 125 half-day→0.5, 0→0.0),
  CT-05 (ADA 92.31%), CT-08/CT-12 (report-card absence sums).

### 3.4 `ScheduleConflictChecker` (Increment 2)

Responsibility: the manual-scheduling decision of BR-03 — given the
candidate section and facts already fetched by `Schedule.php`, decide
which warnings apply and whether the request must be refused outright.

```php
final class ScheduleDecision {
    /** @var string[] Warning keys in legacy order: 'full', 'duplicate_course', 'period_conflict'. */
    public array $warnings;
    public bool $refuseExactDuplicate;
    public function requiresConfirmation(): bool; // warnings non-empty and not refused
}

final class ScheduleConflictChecker {
    public function evaluate(
        int $candidateCoursePeriodId,
        $totalSeats,              // legacy value; empty means no seat limit check
        int $filledSeats,         // from existing calcSeats0() SQL
        array $sameCoursePeriodIds, // existing schedule rows for this course, overlapping MPs
        string $candidateDays,    // e.g. 'MWF'
        array $existingPeriodDays // DAYS strings of sections in the same period
    ): ScheduleDecision;

    /** Shared day-overlap rule, also reusable by VerifySchedule(). */
    public function daysConflict(string $daysA, string $daysB): bool;
}
```

- Invariants: full-section warning only when `totalSeats` is non-empty
  and `filledSeats >= totalSeats`; duplicate-course warning when any
  same-course row exists in overlapping marking periods; period
  conflict when any existing section in the same period shares a day
  (including the legacy length-sum shortcut: combined day-string
  length over 7 means conflict); exact same course period already
  scheduled → refusal, which takes precedence over confirmation.
  Warning order is full → duplicate → period, as today.
- Queries, seat counting SQL (`calcSeats0`), the `Prompt(...)`
  confirmation, the `schedule` insert and the
  `Scheduling/Schedule.php|schedule_student` hook stay in
  `Schedule.php`. The automatic scheduler (`Scheduler.php`) is **not**
  rewired in this increment; its separate conflict logic is a recorded
  residual (§10).
- Source: `modules/Scheduling/Schedule.php:381-490`
  (`choose_course` decision block lines 405–471); day-overlap logic
  duplicated at `Schedule.php:728-792` (`VerifySchedule`).
- Protected by: CT-02 (clean schedule, seats 10→11), CT-03 (conflict
  and full warn-then-confirm, duplicate warns, exact duplicate
  refused).

### 3.5 `FinalGradeCalculator` (Increment 3)

Responsibility: semester/full-year final-grade aggregation (BR-09)
plus the percent clamping/rounding policy shared with quarter
calculation (BR-08 tail).

```php
final class SemesterGradeResult {
    public ?float $ratio;          // null = N/A
    public bool $percentagesConfigured;
}

final class FinalGradeCalculator {
    /**
     * @param array $childPercents Marking-period ID => saved percent or null (N/A).
     * @param array $finalPercents Marking-period ID => configured weight percent.
     */
    public function semesterRatio(array $childPercents, array $finalPercents): SemesterGradeResult;

    /** Clamp to legacy storage range: > 9.999 => 9.999, < 0 => 0, null stays null. */
    public function clampRatio(?float $ratio): ?float;

    /** Legacy display/storage percent: round(ratio * 100, 1), null stays null. */
    public function toPercent(?float $ratio): ?float;
}
```

- Invariants: null/N/A child percents are skipped, not treated as
  zero; unconfigured final grading percentages produce
  `percentagesConfigured = false` so the adapter can reproduce the
  legacy `$warning` behaviour and `fail`-mode empty return; weighting
  arithmetic and rounding match `FinalGradesSemOrFYCalculate()`
  exactly.
- The global `$warning` write leaves the calculation path: the
  adapter receives the flag and sets `$warning` itself, removing one
  core global. SQL fetching child grades and config stays in
  `FinalGrades.inc.php`.
- Source: `modules/Grades/includes/FinalGrades.inc.php:362-504`
  (`FinalGradesSemOrFYCalculate`, 143 lines) and clamp/round lines
  318–337.
- Protected by: CT-13 (semester 40/60: 88.2% B+, 89.1% B+ with N/A
  quarter skipped), CT-06/CT-07 (quarter percents and letters).

### 3.6 `CreditPolicy` (Increment 3)

Responsibility: the credit-earned and weighted-GP precision decisions
inside final-grade saving (BR-10, BR-15 tail).

```php
final class CreditPolicy {
    /** Credit earned only when weighted GP is non-zero and >= passing GP. */
    public function creditEarned($weightedGp, $passingGp, $creditAttempted): string;

    /** Full-year precision rule for non-full-year course periods. */
    public function adjustedWeightedGp($weightedGp, ?float $gradePercent, float $gpScale, bool $isFullYearMp, bool $coursePeriodIsFullYear);
}
```

- Invariants: return values match the legacy column values exactly,
  including the string `'0'` for no credit; the database `credit()`
  function still supplies credit attempted and is not reimplemented
  in PHP.
- Persistence (`DBUpsert` into `student_report_card_grades`), grade
  scale lookup and the ungraded-course-period early return stay in
  `FinalGradesSave()`.
- Source: `modules/Grades/includes/FinalGrades.inc.php:653-760`
  (`FinalGradesSave`, 108 lines; credit decision in the columns array).
- Protected by: CT-07 (credit only at GP ≥ 1.00; D− and F earn 0;
  GPA row 3.75/4), CT-06 (ungraded Advisory returns no grades).

### 3.7 What is deliberately not extracted

- `ReportCardsGenerate()` (806 lines) and `ReportCardsIncludeForm()`
  (264 lines): rendering-heavy, PDF path not characterized, highest
  regression risk. Deferred beyond the CCP increments; recorded as
  the largest residual problem. Extracting it first was rejected
  (Decision Log D-09).
- `SaveEnrollment()` (152 lines) and next-year rollover: enrolment is
  characterized (CT-01) but its global `$error`/`$student_id` contract
  is used by form handling; extraction is a post-CCP candidate
  (`EnrollmentPolicy`, Recovery Package §3.2).
- Automatic scheduler (`Scheduler.php`), class-rank database
  procedure, GPA/class-average display rows (`Grades.fnc.php`):
  characterized where they matter (CT-07) but not rewired; listed as
  residuals so the report does not overclaim.

## 4. The three increments

Sequence rationale: start where duplication and boundary coverage are
strongest (gradebook/eligibility), then take two small pure-decision
extractions in different modules (attendance, scheduling) so four of
the five core modules gain OO services early, and finish with the
remaining final-grade long methods once the shared calculator has
already proven itself in production paths. Every increment is
independently runnable, regressable and rollback-able; no increment
depends on a later one to compile or behave correctly.

### Increment 1 — Shared gradebook calculation + eligibility evaluation

- **Tag:** `increment-1` (target 2 Jan 2027). Rollback target:
  `baseline`.
- **Creates:** `classes/RosarioSIS/Core/GradebookConfig.php`,
  `GradebookResult.php`, `GradebookPointsCalculator.php`,
  `EligibilityEvaluator.php`.
- **Changes:** `modules/Eligibility/EnterEligibility.php` (gradebook
  block delegates aggregation + code decision; queries, letter lookup,
  persistence and manual save unchanged);
  `modules/Grades/includes/FinalGrades.inc.php`
  (`FinalGradesQtrOrProCalculate()` delegates aggregation; points SQL,
  letter lookup and return shape unchanged).
- **Smells addressed:** duplicated logic (one shared aggregation path,
  M1 target T5), primitive obsession (eligibility codes as named
  constants with one decision home), mixed responsibilities (page
  script no longer owns arithmetic), hidden configuration (gradebook
  flags become an explicit `GradebookConfig`).
- **Business rules:** BR-08 (quarter aggregation), BR-11
  (eligibility codes), BR-15 (ungraded returns nothing, unchanged).
- **M1 targets:** T1, T2 (first 2 services), T5, T6.
- **Tests:** full suite `php run.php`; decisive scenarios CT-06,
  CT-09, CT-10, CT-11, CT-12. Manual smoke: teacher gradebook
  eligibility entry and final-grade calculation screens on the seeded
  local install.
- **Acceptance gate:** 14/14 identical to golden (100%); any
  difference classified before tagging; system logs in and the two
  touched screens render; increment report written; second-member
  review recorded.
- **Rollback:** revert merge / check out `baseline`; no data change,
  so no database rollback. Eligibility rows written during testing are
  in the disposable test database only.

### Increment 2 — Attendance daily decision + scheduling conflict decision

- **Tag:** `increment-2` (target 3 Jan 2027, inside the M4 window).
  Rollback target: `increment-1`.
- **Creates:** `classes/RosarioSIS/Core/AttendanceDailyCalculator.php`,
  `ScheduleConflictChecker.php`, `ScheduleDecision.php`.
- **Changes:** `modules/Attendance/includes/UpdateAttendanceDaily.fnc.php`
  (state/minutes/fallback decisions delegate; SQL, upsert, comment
  handling and plugin hook unchanged; `$DatabaseType` becomes an
  explicit argument);
  `modules/Scheduling/Schedule.php` (`choose_course` decision
  delegates; queries, seat SQL, confirmation prompt, insert and hook
  unchanged).
- **Smells addressed:** mixed responsibilities (decision separated
  from SQL/rendering in two modules), primitive obsession (state
  values and warning keys behind named decisions), hidden
  configuration/date dependence (full-day minutes and fallback rule
  explicit), global state (one `$DatabaseType` global removed),
  duplicated logic (`daysConflict` single home, reusable by
  `VerifySchedule`).
- **Business rules:** BR-03 (manual scheduling warnings/refusal),
  BR-04 (filled seats input unchanged), BR-06 (daily attendance
  state), BR-13 (absence sums downstream, unchanged).
- **M1 targets:** T1, T2 (4 services total), T3 (partial), T6.
- **Tests:** full suite; decisive CT-02, CT-03, CT-04, CT-05, CT-08,
  CT-12. Manual smoke: take attendance for a seeded class, add a
  conflicting section and confirm/refuse paths.
- **Acceptance gate:** 14/14 identical; warning strings/order and
  confirm/refuse behaviour unchanged in smoke test; increment report;
  second-member review.
- **Rollback:** revert to `increment-1`; no schema or stored-data
  change. `attendance_day`/`schedule` rows created in tests live in
  the disposable test database.

### Increment 3 — Semester final-grade calculation + credit policy

- **Tag:** `increment-3` (target 6 Jan 2027). Rollback target:
  `increment-2`.
- **Creates:** `classes/RosarioSIS/Core/FinalGradeCalculator.php`,
  `SemesterGradeResult.php`, `CreditPolicy.php`.
- **Changes:** `modules/Grades/includes/FinalGrades.inc.php`
  (`FinalGradesSemOrFYCalculate()` delegates aggregation and returns
  warning state explicitly instead of writing global `$warning`;
  `FinalGradesSave()` delegates credit/precision decisions; SQL,
  `credit()` database call and upsert unchanged).
- **Smells addressed:** long method (`FinalGradesSemOrFYCalculate`
  143 lines and `FinalGradesSave` 108 lines shrink below the
  100-line threshold; with Increment 1's quarter-calculation
  reduction this is the path to M1 target T4), global state
  (`$warning` removed from the calculation path), hidden
  configuration (final grading percentages explicit), data clumps
  (semester inputs as named arrays/result object).
- **Business rules:** BR-09 (semester/full-year weighted average),
  BR-10 (credit earned), BR-08 (clamp/round tail).
- **M1 targets:** T1, T2 (6 services total), T3 (partial), T4, T6.
- **Tests:** full suite; decisive CT-06, CT-07, CT-13. Manual smoke:
  semester final-grade calculation and save for seeded students,
  including the unconfigured-percentages warning path.
- **Acceptance gate:** 14/14 identical; warning behaviour reproduced;
  metrics re-measured (§5); increment report; second-member review.
- **Rollback:** revert to `increment-2`; no schema change in this increment.
  `student_report_card_grades` test rows are disposable.

### Smell coverage across increments (brief WS5: at least 5 types)

| Smell type | Inc 1 | Inc 2 | Inc 3 |
|---|:---:|:---:|:---:|
| Duplicated logic | ● | ● | |
| Mixed responsibilities | ● | ● | |
| Primitive obsession | ● | ● | |
| Hidden configuration / date dependence | ● | ● | ● |
| Global state | | ● | ● |
| Long method | ● | | ● |
| Data clumps | | | ● |

Seven distinct smell types are addressed. Long-method credit is
claimed only where a measured function span actually drops
(`FinalGradesQtrOrProCalculate` 128, `FinalGradesSemOrFYCalculate`
143, `FinalGradesSave` 108); page-script block extractions are
reported as mixed-responsibility improvements, not long-method fixes.

### Forecast against M1 targets (honest, pre-implementation)

- T1 behaviour: target 14/14 identical per increment; 13/14 = 92.9%
  would fail C1, so any single difference blocks the tag until fixed
  or classified with suite extension.
- T2 OO services: 6 services planned, target was ≥3.
- T3 globals 35 → ≤28: **forecast to miss.** The three increments
  remove about 2 core globals (`$warning`, one `$DatabaseType`);
  most remaining globals are ListOutput display callbacks
  (`$THIS_RET`, `$current_RET`) owned by the framework convention,
  outside the calculation seams. Services themselves will have 0
  global/session reads, which is the part that affects testability.
  The miss and its reason will be reported in M4, per C5.
- T4 long functions 13 → ≤10: forecast to meet if the three
  final-grade functions drop below 100 lines as designed; measured
  after Increment 3, not assumed.
- T5 shared gradebook path: met by Increment 1 design.
- T7 data integrity: no schema migration; reconciliation still
  performed (§6).
- T8 reproducibility: depends on team-repository creation and
  demo-laptop verification, both still unconfirmed (§9).

## 5. Verification per increment (WS6, C1, C5)

Before each increment: impact analysis note in the increment report
(files touched, callers found by search, scenarios that protect the
change, data tables written). After each increment, in order:

1. `php run.php` in `tests/characterization/` (team-repo location;
   currently `hidden_files/characterization/`) — reset, seed, 14
   scenarios, golden comparison. Record command, date, commit/tag,
   environment, runtime and pass count in the increment report.
2. Identical-result percentage = identical scenarios ÷ 14 × 100.
   Gate: 100% expected; ≥95% is the brief floor, and with 14
   scenarios that means zero unclassified differences in practice.
3. Difference classification table for anything non-identical:
   scenario, before, after, classification (intended change / defect
   fixed / regression), justification, decision-log reference. A
   regression blocks the tag; the increment is fixed or rolled back.
   Golden files are never edited to make a run pass.
4. Metric re-measurement with the baseline scripts
   (`measure_core.py`, `measure_baseline.py`) on the same frozen file
   list, plus service-layer counts reported separately so new files
   do not inflate the baseline core. Families: size/complexity,
   coupling/cohesion, duplication, tests/runtime.
5. Manual smoke checks listed per increment, on the seeded local
   install, including one login per touched role.
6. Tag only when suite, smoke, report and second-member review are
   done. Tag names: `baseline`, `increment-1`, `increment-2`,
   `increment-3`, `final-freeze`.

## 6. Data migration, reconciliation and rollback (C3)

**Decision: no schema change in any increment** (Decision Log D-07).

*Amendment 31 Dec 2026: this decision governed the three
transformation increments and was kept. The later SCR audit trail
added one new table, `audit_log`; see the D-07 amendment in the
Decision Log and `SCR_Implementation_Report.md`.*
The Delta changes where decisions are computed, not what is stored:
same tables, same columns, same state values, same database routines
and triggers. Inventing a schema migration for marks would add data
risk without stakeholder benefit, and would have to be duplicated
across the PostgreSQL and MySQL installer schemas (gap G11).

C3 evidence is still produced, because derived data is rewritten by
the touched paths (`eligibility`, `attendance_day`, `schedule`,
`student_report_card_grades`):

1. **Before/after counts:** row counts for the four derived tables
   (plus `gradebook_grades` and `attendance_period` as source-data
   controls) captured on the seeded test database at `baseline` and
   after each increment's suite run. Expected: identical counts,
   because seed and scenarios are identical.
2. **Checksums:** per-table checksum over ordered key/value columns,
   for example on MariaDB:
   `SELECT COUNT(*), COALESCE(SUM(CRC32(CONCAT_WS('|', STUDENT_ID, COURSE_PERIOD_ID, ELIGIBILITY_CODE))),0) FROM eligibility;`
   with the equivalent column list per table recorded in the
   reconciliation report. Run-date-stamped eligibility rows are
   compared by code and keys, excluding the date column, matching the
   suite's documented normalisation.
3. **Sampled value comparison:** the golden scenario outputs
   themselves (grades, GPA, credit, attendance states, eligibility
   codes, seat counts) are the sampled values; 14/14 identical is the
   reconciliation result, reported with the golden SHA-256.
4. **Rollback:** code rollback is checkout/revert to the previous
   tag. Data rollback for the test/demo database is restore from the
   pre-increment snapshot (the suite's reset already proves a clean
   rebuild from installer schema + seed in ~3.7s). Rollback is tested
   once on the disposable test database before M4 submission and the
   result recorded; production data is never touched by this project.
5. **Dialect note:** because there is no schema change in any increment, both
   `rosariosis.sql` (PostgreSQL) and `rosariosis_mysql.sql` remain
   valid untouched. The characterization suite exercises MariaDB
   only; PostgreSQL behaviour of the extracted services is
   dialect-free PHP, but end-to-end PostgreSQL verification remains a
   stated limitation.

## 7. Effort plan (C4)

Declared budget: 135 person-hours (45 per member, 30 Dec 2026 –
17 Jan 2027; team confirmation still pending). Allocation by
workstream; these are estimates, and actuals go in `EFFORT_LOG.md`
without retrospective editing.

| Workstream | Estimate (person-hours) | Notes |
|---|---:|---|
| WS1 Evaluate and decide | 10 | Candidate research, M1 report |
| WS2 Recover | 18 | Architecture/design/data, 15 business rules |
| WS3 Safety net | 22 | Seed, 14 scenarios, baseline metrics |
| WS4 Plan the Delta | 12 | This plan, decision log |
| WS5 Transform | 46 | Increment 1: 16, Increment 2: 14, Increment 3: 16 |
| WS6 Verify and assess | 12 | Regression, metrics, classification, residuals |
| WS7 Justify and hand over | 15 | Economics, final report, handover, demo prep |
| **Total** | **135** | Variance explained in M4 if overrun > 20% |

Increment estimates include implementation, regression runs,
increment report and review. Assumptions: characterization suite
stays green without new seed work; no schema change in any increment; demo-laptop
setup succeeds with the documented MariaDB path; Surprise Change
Request, if assigned, is absorbed by WS6/WS7 contingency and
re-planned explicitly rather than silently eating increment time.
Proposed owners (Team Charter, unconfirmed): Muhammad Ali WS1/WS4/WS7,
Hamza Rafique Awan WS2/WS5, Ubaid Ullah Khan WS3/WS6. Every member
contributes to every workstream; owners coordinate and document.
No contribution is fabricated: commits are authored by whoever did
the work (Decision Log D-12).

## 8. Repository layout and workflow (C6, C7)

```text
<team-repo>/                      RosarioSIS tree at upstream baseline
  classes/RosarioSIS/Core/         NEW Delta services (per increment)
  modules/                         existing code; adapters edited in place
  tests/characterization/          seed.php, run.php, golden.json, README.md
  docs/                            M0/M1/M2/M4 reports, increment reports,
                                   reconciliation + verification reports
  README.md                        clone -> install -> run -> test in 30 min
  DECISIONS.md                     decision log (C6 traceability)
  EFFORT_LOG.md                    person-hours vs budget (C4)
  AI_USE_LOG.md                    AI assistance record
  config.inc.sample.php            sample only; real config.inc.php gitignored
```

- Baseline: import RosarioSIS at upstream commit
  `5eb503245dc40c680c079457bdd7dbf2f4639718` unmodified as the first
  commit; add tests/docs/logs in separate commits; tag `baseline`
  when the suite is green on untouched code.
- Branches: `main` always runnable; work branches
  `ws5/gradebook-eligibility`, `ws5/attendance-scheduling`,
  `ws5/final-grade-credit`. Merge only with suite green and a second
  member's review; commit messages trace to decision-log entries,
  for example `[WS5] Extract EligibilityEvaluator (D-08)`.
- Hygiene: no credentials, no real `config.inc.php`, no confidential
  data; seeded demo data only. GPL-2.0 licence notices preserved.
- C7 check: timed clean-checkout run (clone → README → running system
  + `php tests/characterization/run.php`) before M4 submission and
  again before the M5 demo, on the demo laptop once identified.

## 9. Risks, alternatives and blockers

| Risk / blocker | Mitigation in this plan |
|---|---|
| Gradebook modes diverge during extraction (weighted assignments, extra credit, N/A) | Two explicit calculator modes; CT-06/CT-09/CT-10/CT-11 boundary cases; 100% identical gate |
| Eligibility week-window/date behaviour changes | Evaluator is date-free; adapter keeps legacy window calculation and persistence |
| Scheduling warning order or confirm/refuse semantics change | Decision object preserves order and refusal precedence; CT-03 + smoke test |
| Attendance plugin hook or comment handling broken | Hook and upsert stay in adapter; only arithmetic moves |
| Semester warning path changes | Result flag reproduces `$warning` + fail-mode behaviour; smoke includes unconfigured case |
| M4 window closes 3 Jan with Increment 3 unfinished | Increments 1–2 targeted by 3 Jan; submit genuinely ready evidence, state the rest plainly |
| Surprise Change Request unconfirmed (C8) | Do not invent it; reserve 4–6 Jan capacity; impact analysis first if assigned |
| Late M0–M3 policy unconfirmed | Full-quality evidence with real dates; protect M4/M5; ask instructor |
| Selected-files core not explicitly confirmed | Frozen list + measured size retained; whole-module counts documented |
| Team repository / GitHub accounts unconfirmed | Layout and workflow ready; creation blocked on Hamza/Ubaid usernames and repo owner |
| Demo laptop unverified | Repeat install/diagnostic/login/suite on the actual machine before M5 |
| COMP-443 demo 5 Jan competes for time | Increment 3 window 4–6 Jan is compressible; report phase protected |

Alternatives considered and rejected for the Delta:

- **Report-card decomposition first:** largest routine, but
  rendering/PDF behaviour is not characterized; rejected on risk.
- **Full page-controller rewrite (MVC):** exceeds budget, breaks
  entry-point stability, no stakeholder need.
- **Wrapping with an API layer only:** hides the interface, leaves
  duplicated calculation logic untouched; fails OO-migration intent.
- **Schema cleanup migration:** no stakeholder benefit inside the
  CCP, dual-dialect cost, data risk; rejected (D-07).
- **Extracting Students enrolment first:** characterized but
  form/global-contract heavy and lower duplication value than
  gradebook logic.

## 10. Residual problems after the three increments (preview for WS6)

Even if all gates pass, the following remain and will be reported
honestly in the verification report: report-card generation long
methods (806/264 lines); automatic scheduler and enrolment rollover
still procedural; ListOutput-callback globals; SQL string
construction patterns; dual hand-maintained schemas; `CURRENT_DATE`
dependence inside gradebook SQL; PostgreSQL path not exercised by the
suite; report-card PDF rendering not characterized; no measured code
coverage (no Xdebug/PCOV); modules outside the frozen core untouched.
