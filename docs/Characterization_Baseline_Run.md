# Characterization Baseline Run — RosarioSIS

WS3 safety-net baseline evidence. Golden results were captured from
untouched code before any transformation work.

## Run identity

- Date: 30 Dec 2026 (Asia/Karachi, evening)
- Upstream commit: `5eb503245dc40c680c079457bdd7dbf2f4639718`
  (candidate clone `hidden_files/candidates/rosariosis`, verified clean
  with `git status --porcelain` before and after the runs; the suite
  executes against a symlink overlay of the runtime copy and never
  writes to the candidate clone)
- RosarioSIS version: 13.1
- Environment: Ubuntu 24.04.5 LTS, PHP 8.3.6 CLI, MariaDB 10.11.14
  (127.0.0.1:3307, socket `/tmp/rosariosis-mysql.sock`)
- Test database: `rosariosis_test` (dedicated; main `rosariosis_db`
  untouched by the suite)
- Suite location: `hidden_files/characterization/`
  (`README.md`, `seed.php`, `run.php`, `golden.json`)

## Commands

```bash
cd hidden_files/characterization
php run.php --capture-golden   # baseline capture, untouched code only
php run.php                    # normal mode: reset, seed, run, compare
php run.php                    # second normal run: determinism check
```

## Seed counts (after reset, before scenarios)

Database objects from installer schema: 95 tables, 4 views, 3 triggers,
6 routines.

| Table | Rows | Table | Rows |
|---|---:|---|---:|
| schools | 1 | schedule | 19 |
| school_marking_periods | 7 | schedule_requests | 2 |
| school_periods | 11 | attendance_period | 12 |
| school_gradelevels | 9 | attendance_day | 6 |
| attendance_calendars | 1 | gradebook_assignment_types | 8 |
| attendance_calendar | 260 | gradebook_assignments | 10 |
| attendance_codes | 5 | gradebook_grades | 29 |
| staff | 4 | report_card_grade_scales | 1 |
| students | 13 | report_card_grades | 15 |
| student_enrollment | 12 | student_report_card_grades | 4 |
| course_subjects | 6 | eligibility | 1 |
| courses | 7 | eligibility_activities | 3 |
| course_periods | 8 | student_eligibility_activities | 2 |
| course_period_school_periods | 8 | students_join_users | 2 |
| program_user_config | 6 | | |

Counts include installer seed rows (1 template student, 3 staff/parent
users, default school/marking periods/calendar/grade scale) plus the
scripted academic seed (12 named students, 1 weighted teacher, 7
courses, 8 course periods). Eli deliberately has no enrolment or
schedule at seed time; CT-01/CT-02 create them through real code.

## Results

Capture run: 14/14 scenarios captured, runtime 3.71s
(reset + schema import + seed + scenarios).

Normal run 1 (from reset): **14/14 PASS, 100% identical to golden**,
runtime 3.735s, exit code 0.

Normal run 2 (from reset): **14/14 PASS, 100% identical to golden**,
runtime 3.775s, exit code 0.

Determinism: both normal runs produced identical results and the
golden file was not modified by normal mode. Golden SHA-256 before and
after both normal runs:

```text
dc3882382b39bcf4a531283b2b8548ddaf0e6bc560abaa78e5376888e93eaae8  golden.json
```

Per-scenario baseline outputs (full values in `golden.json`):

| ID | Baseline behaviour captured |
|---|---|
| CT-01 | Enrolment created 2026-06-15; overlapping enrolment refused with "already enrolled on that date" error; count stays 1 |
| CT-02 | Algebra filled seats 10 → 11 after scheduling Eli; no warnings |
| CT-03 | Period conflict and full section warn and insert only after confirmation; duplicate course warns; exact same course period refused even with confirmation |
| CT-04 | Daily states: 150 min → 1.0, 100 min → 0.5, 125 min (half-day code) → 0.5, 0 min → 0.0 |
| CT-05 | Average daily attendance 92.31% (13 students, 5 days, 60 present, 5.0 absent) over 2026-09-07..11 |
| CT-06 | Algebra unweighted: Aisha 96.4% A, Bilal 61.8% D-, Chen 29.1% F, Dana null N/A; Weighted Chemistry 89.3% B+; ungraded Advisory returns no grades |
| CT-07 | Aisha saved Algebra 96.4 A / Biology 88.3 B+ / English 90 A-; GPA row 3.75/4; class average 76.5% C; rank 1/10; credit earned only at GP ≥ 1.00 (D- and F earn 0) |
| CT-08 | Report-card rows as CT-07; absence lines Fatima 2.0, George 3.0 (Quarter 1 and year-to-date) |
| CT-09 | Aisha eligibility PASSING via gradebook path |
| CT-10 | Bilal BORDERLINE, Chen FAILING, Dana INCOMPLETE |
| CT-11 | Chen test grade 30 → 95 flips eligibility FAILING → PASSING; recalculated grade 88.2% B+ |
| CT-12 | Daily state values 1.0/0.5/0.0 sum to absence counts 2.0 and 3.0; eligibility unchanged by attendance alone |
| CT-13 | Semester (40% Q1 + 60% Q2): Lina 88.2% B+; Karl 89.1% B+ with N/A Q2 skipped; quarter rows remain scoped |
| CT-14 | Access matrix captured for admin/teacher/parent/student across 7 core programs; seeded admin/student passwords verify |

## Limitations of this baseline

- MySQL/MariaDB path only; PostgreSQL schema not exercised.
- Report-card PDF rendering not exercised (rows/absence lines only);
  wkhtmltopdf is not installed in this environment.
- Login verified via `password_verify()` + access matrix, not a
  browser session; browser login for all four roles was verified
  separately in `files/Local_Run_Verification.md`.
- Eligibility rows are stamped with the run date by the application;
  only the eligibility code is golden-compared (documented
  normalisation in the suite README).
- No code-coverage percentage is claimed (no Xdebug/PCOV available);
  see the coverage-equivalent statement in `files/Baseline_Metrics.md`.
- Runs were executed in Muse's Ubuntu environment, not yet on the demo
  laptop. Demo-laptop PHP/MariaDB setup, grant and runtime remain to
  be verified before M5.
- The suite is ready to copy into the team repository as
  `tests/characterization/` (app-root detection supports that layout),
  but the copy, repository README integration and clean-checkout
  30-minute test are still pending team-repository creation.
