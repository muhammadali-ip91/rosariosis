# Recovery Package — RosarioSIS Academic Performance Core

COMP-473 Software Re-engineering CCP, WS2 (Recover).
Report date: 30 December 2026. Baseline commit:
`5eb503245dc40c680c079457bdd7dbf2f4639718`.

Scope: the frozen 29-file Academic Performance Core across Students,
Scheduling, Attendance, Grades and Eligibility — 9,624 code lines,
0 classes, 35 global statements, 90 functions, 13 functions over 100
lines. Line references below are to that commit. Shared framework files
are named only where they explain request flow; their lines are not
counted in the frozen core.

## 1. Recovery method

Recovery used three evidence sources:

1. **Static code reading** of the frozen files, including SQL, request
   parameters, configuration reads, function boundaries and includes.
2. **Measured structure**: file/module sizes, globals, function spans
   and table references extracted from the frozen list.
3. **Dynamic verification**: local installation on PHP 8.3.6 and
   MariaDB 10.11.14, diagnostic check, and admin/teacher/student/parent
   logins.

The installer seed contains only one school, one student and three
staff/parent users, with no courses, schedule, attendance or grades.
Therefore this package recovers rules from code and schema; it does not
claim that every rule has yet been exercised with realistic academic
data. That is the characterization seed's job in WS3.

## 2. Architecture view

### 2.1 System context

```text
Admin / Teacher / Student / Parent browser
                  |
                  v
        index.php  (login, first-login)
                  |
                  v
        Modules.php?modname=<module>/<program>.php
                  |
                  v
        Warehouse.php bootstrap
        - config.inc.php
        - database.inc.php
        - session/user/school/year/marking-period context
        - shared ProgramFunctions
        - header/menu/footer rendering
                  |
                  v
        Module page script or include file
        - reads $_REQUEST / $_SESSION
        - builds SQL
        - applies business rule
        - writes database
        - echoes HTML / redirects
                  |
                  v
        PostgreSQL or MySQL/MariaDB
        - 99 installed tables
        - 3 triggers, 6 routines, 4 views in verified MariaDB install
```

`Modules.php` validates that the requested `modname` ends in `.php` and
does not contain `..`, then includes the requested module program
between Warehouse header and footer. `Warehouse.php` loads local
configuration and database support and establishes shared runtime
context. This is a classic page-controller architecture: each module
program is both controller and view, with include files holding shared
procedures.

### 2.2 Module interaction view

```text
Students
  student + student_enrollment
        |
        v
Scheduling
  courses + course_periods + schedule
        |
        +------------------------------+
        |                              |
        v                              v
Attendance                         Grades
attendance_period/day              gradebook assignments/grades
        |                              |
        |                              +--> final grades / GPA / report cards
        |                              |
        +--> report-card absences      +--> Eligibility
                                           gradebook-driven codes
```

The dependency chain is:

**Student → Enrolment → Schedule → Attendance/Grades → Report Card /
Eligibility.**

Attendance and eligibility are related through the same student,
course period and academic calendar, but code reading shows eligibility
calculation is driven by gradebook performance, not by an attendance
threshold. Attendance affects report-card absence/tardy reporting. An
attendance-only eligibility flip must not be claimed without new proof.

### 2.3 Request and state model

Important implicit context is carried outside function parameters:

- Current user and profile.
- Current school (`UserSchool()`).
- Current school year (`UserSyear()`).
- Current marking period (`UserMP()`).
- Current student or course period for teacher programs.
- Teacher gradebook configuration.
- Program configuration for eligibility, attendance and grades.
- Current date for attendance and eligibility windows.

This explains the coupling problem: a function can produce different
results under different session/config/date context even when its
explicit arguments are identical. Characterization tests must pin or
record that context.

### 2.4 Persistence architecture

The database is not a passive store. Installed MariaDB objects include
99 tables, 3 triggers, 6 routines and 4 views. Examples recovered from
core code include:

- Final-grade save calls a database `credit(course_period, marking_period)`
  function.
- Class-rank calculation calls `set_class_rank_mp(marking_period)`.
- Report-card grade inserts/updates/deletes are connected to
  student marking-period statistics through triggers in the schema.

Any OO extraction must therefore decide whether a rule lives in PHP, in
SQL, in a database routine, or in all three. Moving only the PHP half
can silently change behaviour.

## 3. Design view of the procedural core

### 3.1 Current structure by module

| Module | Frozen files | Code lines | Main responsibilities | Design observation |
|---|---:|---:|---|---|
| Students | 5 | 1,320 | Student record, general info, enrolment save/rollover | Enrolment overlap rules are procedural checks before insert/update |
| Scheduling | 4 | 1,711 | Student schedule, automatic scheduler, course-period helpers, seat count | Conflict logic exists in manual scheduling, scheduler and verification paths |
| Attendance | 7 | 1,912 | Capture, bulk absences, daily aggregation, summaries, percentages | Daily state is derived from period codes and scheduled minutes |
| Grades | 7 | 3,872 | Final grades, GPA/rank helpers, report cards | Largest and riskiest module; calculation, persistence and rendering are intertwined |
| Eligibility | 6 | 809 | Gradebook eligibility, manual entry, activities, entry times | Calculation is embedded in a page script rather than a reusable service |

### 3.2 Candidate objects for the Delta

These are recovered candidate objects, not yet implemented design:

| Candidate object/service | Recovered responsibility | Current procedural home |
|---|---|---|
| `EnrollmentPolicy` | Overlap checks, next-year eligibility, rollover decisions | `SaveEnrollment.fnc.php`, `Enrollment.fnc.php` |
| `ScheduleConflictChecker` | Duplicate course, period/day conflict, full-section warning | `Schedule.php`, `Scheduler.php`, `Courses.fnc.php` |
| `SeatCalculator` | Filled seats over calendar/marking-period dates | `calcSeats0.fnc.php` |
| `AttendanceDailyCalculator` | Minutes present, half/full-day state, daily upsert decision | `UpdateAttendanceDaily.fnc.php` |
| `GradebookPointsCalculator` | Weighted/unweighted assignment aggregation, null/extra-credit handling | `FinalGrades.inc.php`, `EnterEligibility.php` |
| `FinalGradeCalculator` | Quarter/progress and semester/full-year final percentages | `FinalGrades.inc.php` |
| `CreditPolicy` | Weighted/unweighted GP, passing threshold, credit earned | `FinalGradesSave()` plus database `credit()` |
| `EligibilityEvaluator` | PASSING/BORDERLINE/FAILING/INCOMPLETE decision | `EnterEligibility.php` |
| `ReportCardAssembler` | Grades, GPA, comments, absences and tardies for output | `ReportCards.fnc.php` |

The safest first extractions are pure decision/calculation units whose
inputs can be made explicit. Report-card assembly is larger and more
rendering-heavy, so it should not be the first increment.

### 3.3 Smells and maintenance problems

- **Long method:** `ReportCardsGenerate()` spans 806 physical lines.
- **Global state:** 35 global statements in the core; session/config
  context is also read through helper functions.
- **Duplicated logic:** Gradebook point aggregation appears in both
  final-grade calculation and eligibility entry.
- **Mixed responsibilities:** Page scripts handle authorization context,
  SQL, rules, HTML and redirects together.
- **Primitive obsession:** Eligibility codes, attendance state values,
  marking-period types and grade percentages are strings/numbers rather
  than domain types.
- **Hidden configuration:** Teacher/program config changes calculation
  behaviour without changing code.
- **Database logic leakage:** Credit and class-rank behaviour partly
  lives in database routines/triggers.
- **Date dependence:** Eligibility week windows and attendance daily
  aggregation depend on current date unless explicitly pinned.

## 4. Data model recovery

### 4.1 Core entities

| Entity / table group | Purpose | Key relationships recovered |
|---|---|---|
| `schools` | School and school-year scope | Parent scope for enrolment, courses, grades and config |
| `students` | Student identity and login | Referenced by enrolment, schedule, attendance, grades, eligibility |
| `student_enrollment` | Student's school/grade/calendar enrolment over dates | Links student to school, grade level, calendar, start/end dates |
| `school_marking_periods` | Full-year/semester/quarter/progress hierarchy | Scopes schedule, grades, attendance day and report cards |
| `courses` | Course catalogue entry | Parent of course periods; carries credit hours |
| `course_periods` | Scheduled section of a course | Teacher, marking period, grade scale, seats, calendar, attendance flag |
| `course_period_school_periods` | Days/periods when a section meets | Links course period to school periods and weekdays/blocks |
| `school_periods` | Timetable periods and lengths | Used for conflict and attendance-minute calculations |
| `schedule` | Student enrolment into a course period | Links student, course, course period, marking period and dates |
| `schedule_requests` | Student course requests for automatic scheduling | Input to scheduler conflict/seat allocation |
| `attendance_calendars`, `attendance_calendar` | School-day calendar and minutes/blocks | Determines possible attendance days and daily minutes |
| `attendance_codes`, `attendance_code_categories` | Attendance code meanings/state codes | Period attendance maps to present/absent/half-day behaviour |
| `attendance_period` | Attendance for one student/course period/date | Source for daily aggregation |
| `attendance_day` | Derived daily minutes present and state value | Source for summaries, percentages and report-card absences |
| `attendance_completed` | Teacher completion marker | Shows attendance was taken for a period/date |
| `gradebook_assignment_types` | Assignment categories and final-grade percentages | Weights gradebook aggregation |
| `gradebook_assignments` | Assignments for course/course period | Points, dates, weight and marking period |
| `gradebook_grades` | Student points per assignment | Source for final-grade and eligibility calculation |
| `report_card_grade_scales`, `report_card_grades` | Letter grades, break-off points, GPA values | Converts percentages to letters/GP values |
| `student_report_card_grades` | Saved final grade per student/course period/marking period | Percent, letter, weighted/unweighted GP, credits, class rank flag |
| `grades_completed` | Final-grade completion marker | Indicates teacher completed final grades for a marking period |
| `transcript_grades` | Cumulative GPA/class-rank reporting data | Used by GPA/rank rows and report-card min/max |
| `eligibility` | Eligibility code per student/course period/date | PASSING, BORDERLINE, FAILING or INCOMPLETE |
| `eligibility_completed` | Teacher eligibility completion marker | One completion record per staff/date/period window |
| `eligibility_activities`, `student_eligibility_activities` | Activities and student participation | Eligibility module administration |
| `config`, program/user config tables | School/program/teacher settings | Hidden rule inputs for grades, attendance, eligibility and rank |

### 4.2 Identity and scoping rules

Most core queries scope by some combination of:

- `SYEAR`
- `SCHOOL_ID`
- `STUDENT_ID`
- `COURSE_PERIOD_ID`
- `MARKING_PERIOD_ID`
- `SCHOOL_DATE`

A refactoring that drops one scope field can leak or overwrite another
school/year/period's data. Characterization tests should therefore
include same-student/different-period and same-course/different-marking
-period cases where feasible.

### 4.3 Derived versus source data

Source data:

- Student and enrolment records.
- Course/course-period definitions.
- Schedule entries.
- Period attendance codes.
- Gradebook assignments and student points.
- Manual eligibility entries.

Derived data:

- `attendance_day` minutes/state from period attendance and schedule.
- Final-grade percent/letter from gradebook points.
- Semester/full-year grade from child marking-period percentages.
- Credit earned from weighted GP and passing value.
- Eligibility code from gradebook performance when automatic entry is
  used.
- Report-card GPA, absences and tardies from saved grades and daily
  attendance.

Derived data is the safest characterization target because inputs and
outputs can be compared exactly before and after extraction.

## 5. Business-rule catalogue

Each rule below was read from the frozen core at the baseline commit.
“Trace” gives the exact file and line range to inspect in viva.

### BR-01 — A student cannot be enrolled twice on the same date

When inserting or updating an enrolment start/end date, the system
checks whether that date falls inside another enrolment record for the
same student and school year. If it does, the change is rejected with
an “already enrolled on that date” error.

- Trace: `modules/Students/includes/SaveEnrollment.fnc.php:34-47`
- Trace: `modules/Students/includes/SaveEnrollment.fnc.php:64-101`

### BR-02 — Next-year enrolment has explicit eligibility conditions

A student can be enrolled for the next school year only when students
have been rolled, the student has not already been rolled, enrolment
records exist, the next school is not “do not enroll”, and the next
grade is not null where the student stays at the current school.

- Trace: `modules/Students/includes/Enrollment.fnc.php:10-78`
- Rollover inserts: `modules/Students/includes/Enrollment.fnc.php:92-198`

### BR-03 — Manual scheduling warns on full, duplicate and period conflicts

Before adding a section manually, the system checks filled seats
against total seats, whether the student is already scheduled into the
course in an overlapping marking period, and whether another course
occupies the same period on an overlapping day. Conflicts produce
warnings and require confirmation, except enrolling twice in the exact
same course period is refused.

- Trace: `modules/Scheduling/Schedule.php:405-471`
- Insert after confirmation: `modules/Scheduling/Schedule.php:471-490`

### BR-04 — Filled seats are the maximum daily scheduled count in range

Filled seats are not a simple current row count. The calculation counts
scheduled and enrolled students for each relevant calendar date in the
marking-period range and returns the maximum daily count.

- Trace: `modules/Scheduling/includes/calcSeats0.fnc.php:14-44`

### BR-05 — Automatic scheduling respects seats and existing period conflicts

The scheduler rejects a possible section with no available seats and
checks existing scheduled slices in the same period for conflicts. If a
request cannot be placed directly, it attempts to move existing
requests before leaving the request unfilled.

- Trace: `modules/Scheduling/Scheduler.php:393-464`
- Move logic: `modules/Scheduling/Scheduler.php:498-583`

### BR-06 — Daily attendance state is full, half or zero day

Minutes present are calculated from scheduled period lengths minus
absent-code minutes and half of half-day-code minutes. If minutes
present reach the attendance-day minutes, state value is `1.0`; if they
reach at least half, state value is `.5`; otherwise it remains `0.0`.
If there are no scheduled minutes, daily attendance is not updated.

- Trace: `modules/Attendance/includes/UpdateAttendanceDaily.fnc.php:18-67`
- Minutes-present calculation:
  `modules/Attendance/includes/UpdateAttendanceDaily.fnc.php:130-167`
- Scheduled-minutes SQL:
  `modules/Attendance/includes/UpdateAttendanceDaily.fnc.php:201-270`

### BR-07 — Attendance percentage uses derived daily state

Attendance reporting derives absent days from `attendance_day.STATE_VALUE`
and possible attendance from calendar/enrolment records. Average daily
attendance is present divided by present plus absent, guarded against a
zero denominator.

- Trace: `modules/Attendance/Percent.php:101-220`
- Aggregation helpers: `modules/Attendance/Percent.php:246-384`

### BR-08 — Quarter/progress final grade aggregates gradebook points by config

For a graded course period, final-grade calculation aggregates
assignment points by type. Negative/excused points are treated as zero
in the SQL aggregation. Depending on teacher gradebook configuration,
the result is unweighted points, category-weighted percentages, or
assignment-weighted grades. If total percent is zero because all work
is excused or extra credit only, the final percent is null/N/A rather
than zero. Percentages are rounded to one decimal place and clamped to
the storage range.

- Trace: `modules/Grades/includes/FinalGrades.inc.php:214-337`
- Points query: `modules/Grades/includes/FinalGrades.inc.php:523-637`

### BR-09 — Semester/full-year grade is a configured weighted average of child periods

Semester and full-year final grades are calculated from saved child
marking-period percentages using teacher-configured final grading
percentages. Null/N/A child percentages are skipped. If final grading
percentages are not configured, the system warns and, in fail mode,
does not calculate.

- Trace: `modules/Grades/includes/FinalGrades.inc.php:362-500`

### BR-10 — Credit is earned only at or above the grade scale passing GP

When saving a final grade, weighted GP, unweighted GP, GP scale, credit
hours and credit attempted are stored. Credit earned equals the course
credit only when weighted GP is non-zero and at least the grade scale's
passing GP value; otherwise credit earned is zero.

- Trace: `modules/Grades/includes/FinalGrades.inc.php:653-756`

### BR-11 — Eligibility is gradebook-driven with four codes

Automatic eligibility aggregates the student's gradebook performance for
the scheduled course period. It maps the resulting percentage to a
letter grade and then assigns:

- `INCOMPLETE` when total percent is zero, such as all excused or only
  extra-credit work.
- `FAILING` when the grade is missing or GPA value is zero/empty.
- `BORDERLINE` when GPA value is below half the reporting GP scale.
- `PASSING` otherwise.

The result updates the existing eligibility record for the configured
week window or inserts a new record for the current date/course period.

- Trace: `modules/Eligibility/EnterEligibility.php:52-176`

### BR-12 — Eligibility entry is time-windowed and roster-scoped

Manual eligibility can be entered only inside the configured start/end
day and time window. Saved student IDs are checked against the current
course-period roster to prevent cross-roster assignment. Completion is
recorded once for the staff member, date window and school period.

- Window/config: `modules/Eligibility/EnterEligibility.php:20-50`
- Roster-scoped save: `modules/Eligibility/EnterEligibility.php:189-262`
- Entry window display: `modules/Eligibility/EnterEligibility.php:308-352`

### BR-13 — Report-card absences count full and half daily absences

Report-card marking-period and year-to-date absences are derived from
`attendance_day` records whose state value is `0.0` or `.5`, summed as
`1 - STATE_VALUE`. A half day therefore contributes 0.5 absence.

- Trace: `modules/Grades/includes/ReportCards.fnc.php:1255-1385`
- Report-card use: `modules/Grades/includes/ReportCards.fnc.php:942-969`

### BR-14 — Class rank calculation is configuration-triggered and database-executed

Class rank is calculated only for marking periods listed in the
`CLASS_RANK_CALCULATE_MPS` configuration value. The PHP code removes the
marking period from that pending list and calls the database procedure
`set_class_rank_mp(marking_period_id)`.

- Trace: `modules/Grades/includes/ClassRank.inc.php:32-109`

### BR-15 — Ungraded course periods do not produce final grades

Final-grade calculation returns no result when the course period has no
grade scale. Saving also stops when no grade scale exists. This
prevents letter/GPA/credit values being invented for ungraded sections.

- Trace: `modules/Grades/includes/FinalGrades.inc.php:224-240`
- Trace: `modules/Grades/includes/FinalGrades.inc.php:685-699`

## 6. Dependency chain and change impact

| Change area | Direct dependents | Hidden dependents |
|---|---|---|
| Enrolment dates | Schedule validity, attendance calendar, report-card student list | Next-year rollover, seat counts |
| Course period definition | Schedule, attendance, grades, eligibility | Teacher config, grade scale, calendar, seats |
| Schedule entry | Attendance possible minutes, gradebook roster, eligibility roster | Report-card course list, class average |
| Attendance code state | Daily attendance state, summaries, percentages | Report-card absences/tardies |
| Gradebook assignment/points | Final grade, eligibility | GPA, credit earned, class rank, report card |
| Grade scale | Letter grade, weighted/unweighted GP, passing threshold | Eligibility borderline/failing, credit earned |
| Marking-period hierarchy | Final grades, schedule overlap, attendance day | Semester/full-year calculation, cumulative GPA |
| Configuration values | Weighting, eligibility window, attendance full-day minutes, class-rank trigger | Behaviour changes without code change |

The highest-risk shared dependency is `course_periods`: it connects
teacher, calendar, marking period, grade scale, seats and attendance
behaviour. The second highest is marking-period hierarchy, because it
affects scheduling overlap, final-grade aggregation and reporting.

## 7. Gap list

| ID | Gap / contradiction | Evidence | Required action |
|---|---|---|---|
| G1 | Earlier plan assumed attendance could flip eligibility | Code shows automatic eligibility from gradebook points and GPA value | Correct characterization scenarios; do not claim attendance threshold |
| G2 | Installer seed is not realistic academic data | 0 courses, schedule, attendance and grades after install | Build scripted resettable seed before golden tests |
| G3 | No automated tests | 0 tests found | Build characterization suite before transformation |
| G4 | Demo laptop not verified | Local run verified only in Muse Ubuntu | Repeat install/login/diagnostic on demo laptop |
| G5 | Selected-files core not explicitly confirmed by instructor | Approval email approves proceeding but does not answer core question | Ask for explicit confirmation; keep frozen evidence |
| G6 | Late policy and SCR unconfirmed | Brief dates passed; approval email does not answer them | Ask instructor; do not invent policy/SCR |
| G7 | Database logic hidden from PHP | Triggers/routines installed; credit/class-rank calls | Include DB objects in recovery, tests and rollback |
| G8 | Configuration changes behaviour | Gradebook, eligibility, attendance and rank config reads | Record config in every characterization scenario |
| G9 | Current-date dependence | Eligibility week and attendance date paths | Pin dates in seed/harness |
| G10 | Duplicated gradebook aggregation | Final grades and eligibility calculate separately | Extract shared calculator only after characterization |
| G11 | Two SQL schemas can drift | PostgreSQL and MySQL schema files maintained in parallel | Reconcile any schema change in both or document why not |
| G12 | Team contribution evidence incomplete | Roles/reg/GitHub unconfirmed | Attach real accounts only; no fabricated commits/authorship |

## 8. Recovery conclusions for WS3/WS4

1. Characterization must seed a complete academic chain, not only
   individual tables: student → enrolment → course period → schedule →
   attendance/gradebook → final grade/report card/eligibility.
2. Boundary cases must include null/N/A grades, excused work, extra
   credit, weighted and unweighted gradebooks, half-day attendance,
   full sections, duplicate scheduling and eligibility GPA thresholds.
3. The first Delta services should be calculation/policy extractions
   with explicit inputs, not page redesigns.
4. Database routines/triggers and configuration values must be treated
   as part of the system under test.
5. Report-card generation should be characterized before it is split;
   its 806-line routine combines too many outputs for a safe first
   refactor.
