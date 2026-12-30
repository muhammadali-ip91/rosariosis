# Characterization Test Plan — RosarioSIS Academic Performance Core

COMP-473 CCP, WS3 (Build the safety net). Core modules: Grades,
Attendance, Eligibility, Scheduling, Students (exact 29-file frozen core,
9,624 code lines, frozen 30 Dec 2026). RosarioSIS ships with zero automated tests
(measured 29 Dec 2026), so this suite is built from scratch and is the
only behaviour evidence the transformation stands on.

Purpose (brief WS3 + C1): capture what the system **actually does today,
including its faults**, before anything changes; then prove after every
increment that at least 95% of characterization tests give identical
results, with every difference classified as intended change, defect
fixed, or regression.

## Approach

- **Golden-master characterization:** seed a fixed demo dataset (one
  school, one school year, marking periods, students, courses, schedule,
  attendance and grade records), drive the real system through each
  scenario, and record the observable output (computed values, report
  contents, database state after the action) as the golden result.
  Golden results are captured from the **untouched** code at the
  `baseline` tag and never edited to make a later run pass; a changed
  golden file is itself a classified difference.
- **Two layers:**
  1. *Calculation scenarios* — call the core calculation/policy code
     paths directly with seeded inputs and assert exact outputs (GPA,
     grade totals, attendance aggregates, eligibility verdicts). These
     are the paths the increments extract into OO services, so they must
     be covered before extraction.
  2. *End-to-end scenarios* — scripted flows through the running web app
     (login role → action → visible result / DB state) proving the
     modules still interact correctly along Student → Schedule →
     Attendance/Grades → Eligibility.
- **One command (built 30 Dec 2026):** plain PHP runner, no PHPUnit
  dependency — `php run.php` in `hidden_files/characterization/`
  resets the dedicated `rosariosis_test` database, imports the
  installer schema, applies the scripted academic seed, runs CT-01 to
  CT-14 against the real code (real functions where they exist, real
  page scripts in a controlled session/request where logic is embedded
  in pages), compares normalized output with `golden.json`, prints
  pass/fail per scenario plus a summary and exits non-zero on failure.
  Measured runtime ~3.7s including reset/seed in Muse's Ubuntu
  environment. Reviewer-runnable within the C7 30-minute clean-checkout
  budget once copied into the team repository (copy + clean-checkout
  test still pending repository creation). Setup, seed design,
  normalisations and golden-update rules: suite `README.md`.
- **Determinism:** fixed seed data, fixed school year/marking period,
  no dependence on current date (set dates explicitly in seed), outputs
  normalised only for volatile fields (timestamps, session ids) — every
  normalisation listed in the suite README so it cannot hide a real
  difference.
- **Faults are captured, not fixed:** if current behaviour looks wrong
  (e.g. a rounding quirk), the golden result records it as-is and the
  gap list (WS2) notes it. Fixing it later is a classified "defect
  fixed" difference, never a silent change.

## Scenarios (14 planned; brief minimum 10)

Each scenario: seeded precondition → action → golden observable result.
Exact inputs are in `hidden_files/characterization/seed.php` and
`run.php`; exact outputs were captured from untouched code at upstream
commit `5eb503245dc40c680c079457bdd7dbf2f4639718` into `golden.json`
on 30 Dec 2026 (14/14 PASS on two consecutive normal-mode runs from
reset; record in `files/Characterization_Baseline_Run.md`). Nothing
below invents expected values. Scenario notes against the built suite:
CT-03 captures warn-and-confirm behaviour (period conflict and full
section insert only after confirmation; exact duplicate course period
is refused), CT-08 captures report-card rows/absence lines rather than
rendered PDF, CT-13 captures semester calculation from weighted
quarters with an N/A quarter skipped (full rollover is not exercised),
and CT-14 captures the AllowUse/AllowEdit access matrix plus
password verification rather than a browser session.

| # | Module(s) | Scenario | Behaviour captured |
|---|---|---|---|
| CT-01 | Students | Enrol a student into the seeded school/year | Student record created with correct school/year scoping; appears in student list |
| CT-02 | Students + Scheduling | Schedule an enrolled student into a course section | Schedule entry created; student timetable shows the course/period |
| CT-03 | Scheduling | Attempt to schedule a student into a conflicting period | System's actual conflict behaviour (block or warn) recorded as-is |
| CT-04 | Attendance | Teacher takes attendance for a class with mixed codes (present/absent/tardy) | Attendance records stored; daily totals computed as today |
| CT-05 | Attendance | Attendance summary/report for a student over a marking period | Aggregate counts/percentages exactly as current code computes them |
| CT-06 | Grades | Enter assignment grades for a student in a course | Category/course totals computed with current weighting and rounding |
| CT-07 | Grades | Final grade + GPA calculation for a student across courses | GPA value and letter grades exactly as current code produces |
| CT-08 | Grades | Report card generation for a seeded student | Report content (grades, GPA, comments fields) matches golden output |
| CT-09 | Eligibility | Student whose gradebook percentage maps to a passing GPA value | Eligibility code = PASSING through the gradebook-driven rule path |
| CT-10 | Eligibility | Students at GPA-value boundaries: zero/missing grade, below half reporting GP scale, and all-excused/extra-credit-only | FAILING, BORDERLINE and INCOMPLETE codes respectively; boundary values probed either side |
| CT-11 | Grades + Eligibility | Change a grade so eligibility flips | Eligibility recomputes (or not) exactly as today — interaction behaviour captured |
| CT-12 | Attendance + Grades | Add full/half-day absences and generate report card | Report-card absence count changes by 1.0/0.5; eligibility code is not assumed to change from attendance alone |
| CT-13 | Students + Grades | Marking-period rollover effect on grades/GPA visibility | Prior-period results preserved/scoped as today |
| CT-14 | All core | Role visibility: teacher vs admin vs parent/student view of grades/attendance | Each role sees exactly what it sees today (access behaviour preserved) |

Coverage intent: every core module appears; both calculation paths the
increments will extract (grade/GPA, attendance aggregation, eligibility
evaluation) have direct scenarios (CT-05–CT-12); module interactions
have end-to-end scenarios (CT-02, CT-11, CT-12). Boundary probing is
explicit in CT-10 because the GPA-value thresholds for FAILING,
BORDERLINE, PASSING and INCOMPLETE are hidden business rules (§4.5).
Code reading corrected the earlier assumption: automatic eligibility is
gradebook-driven; attendance affects report-card absences, and an
attendance-only eligibility flip is not claimed without proof.

## Measuring behaviour preservation (C1: 95%+ identical)

1. **Baseline run** at tag `baseline` (untouched code): all scenarios
   must pass against their golden results. This run is recorded
   (date, commit, environment, full output) as the M2 evidence.
2. **After each increment** (`increment-1/2/3`, and `final-freeze`):
   re-run the identical suite, same seed, same command. Record results
   in the increment report before tagging.
3. **Identical-result percentage** =
   `scenarios with byte-identical normalised output ÷ total scenarios × 100`.
   With 14 scenarios, 95% means at most 0 unclassified differences are
   tolerable in practice (13/14 = 92.9% would fail C1), so the working
   target is 14/14 identical, or 13/14 only if the single difference is
   a justified, classified intended change/defect fix and the suite is
   extended so the percentage is honestly ≥95% — never by deleting or
   weakening a failing scenario.
4. **Difference classification:** every non-identical result is logged
   in a table (scenario, before, after, classification: intended
   change / defect fixed / regression, justification, decision-log
   reference). A regression blocks the increment tag until fixed or
   the increment is rolled back to the previous tag.
5. **Suite growth:** scenarios added later (e.g. for the SCR thin slice)
   are reported separately from the original baseline set, so the C1
   percentage always compares like with like.

## Baseline metrics recorded with the suite (WS3 + C5)

Recorded once at `baseline`, on the frozen core file list, then
re-measured after increment 3 (and per increment where cheap):

- Size/complexity family: core LOC, functions over 100 lines in core,
  longest routine in core.
- Coupling/cohesion family: `global` statements in core, classes vs
  procedural entry points in core.
- Duplication family: duplicated schema artefacts (two 95-table SQL
  files) and any duplicated rule logic found in recovery.
- Test family: scenario count, one-command runtime, coverage figure or
  approved equivalent (brief WS3).

Whole-codebase reference numbers already measured (29 Dec 2026):
96,977 PHP LOC total, 56,736 in `modules/`, 516 globals, 108 functions
over 100 lines, zero tests. Frozen-core baseline measured 30 Dec 2026:
9,624 code lines, 0 classes, 35 globals, 90 functions, 13 functions over
100 lines, longest routine 806 physical lines. Full baseline metric
families (size/complexity, coupling/cohesion, duplication with explicit
method, tests/runtime/coverage-equivalent) are recorded in
`files/Baseline_Metrics.md`; reproduction scripts are
`hidden_files/measure_core.py` and `hidden_files/measure_baseline.py`.

## Risks specific to this suite

- **Seed built and resettable (30 Dec 2026):** `seed.php` drops and
  recreates `rosariosis_test`, imports the installer schema and adds
  the full academic chain with boundary cases (eligibility
  PASSING/BORDERLINE/FAILING/INCOMPLETE, excused/extra-credit,
  weighted/unweighted, full/half attendance, scheduling
  conflict/full/duplicate). Local run is verified in Muse's Ubuntu
  environment (PHP 8.3.6 + MariaDB 10.11.14); demo-laptop setup
  remains unverified and must be checked before M5.
- **HTML-output brittleness:** end-to-end goldens compare normalised
  values/DB state, not raw page HTML, so cosmetic markup changes do not
  masquerade as behaviour changes (and real changes cannot hide).
- **Hidden date dependence:** attendance/eligibility may read the
  current date; seed dates are explicit and any today-dependent path
  found is documented and pinned in the harness.

## Status and unconfirmed items

Built 30 Dec 2026: plain PHP runner (tool choice fixed — no PHPUnit
dependency), scripted resettable seed, 14 scenarios, golden file
captured from untouched code, baseline metrics and baseline run record.
Exact grading scale/attendance codes/configuration are pinned in
`seed.php` (installer grade scale with passing GP set to 1.00, added
half-day attendance code, teacher weighting config) and documented in
the suite README.

Still unconfirmed / Muhammad Ali se confirm karna hai:

- Coverage tooling for PHP on the demo laptop (Xdebug/PCOV availability).
  Neither is available in Muse's environment, so no coverage percentage
  is claimed; the coverage-equivalent statement is in
  `files/Baseline_Metrics.md`.
- Demo-laptop verification: PHP/MariaDB versions, test-database grant,
  suite runtime and offline run on the actual demo machine.
- Team-repository copy (`tests/characterization/`), README integration
  and the C7 clean-checkout 30-minute test, pending repository creation
  and Hamza/Ubaid GitHub accounts.
- Who owns the suite day-to-day (proposed: Ubaid, WS3 — confirm karna
  hai, see Team Charter).
