# Increment 3 Report — Semester Final-Grade Calculation + Credit Policy

COMP-473 Software Re-engineering CCP, WS5 (Transform), Increment 3 of 3.
Implemented 30 December 2026 in the working copy
(`hidden_files/working/rosariosis-team/`), on top of Increments 1–2 and
ahead of the plan target of 6 Jan 2027. The `increment-3` tag itself is
**not** created yet: it waits for team-repository creation and
second-member review (Delta Plan §4). Baseline: upstream commit
`5eb503245dc40c680c079457bdd7dbf2f4639718`, candidate clone untouched
and verified clean after the work. This completes the three planned
transformation increments; verification, economics and handover (WS6,
WS7) remain.

## 1. Impact analysis (before the change)

- **Objective / trace:** M1 targets T1 (behaviour), T2 (OO services,
  now 6), T3 (globals, partial), T4 (long functions), T6 (smell
  types); Decision Log D-08 (increment sequence), D-13 (services in
  `classes/RosarioSIS/Core/` via the existing autoloader). Business
  rules BR-09 (semester/full-year weighted average), BR-10 (credit
  earned), BR-08 (clamp/round tail), BR-15 (ungraded course period
  returns no final grades, unchanged).
- **Finding:** semester/full-year aggregation was inline in
  `FinalGradesSemOrFYCalculate()` (143 lines), writing the global
  `$warning` from inside the calculation loop when final grading
  percentages were not configured. The credit-earned decision and the
  full-year weighted-GP precision adjustment were inline in
  `FinalGradesSave()` (108 lines), next to its SQL and upsert. The
  percent clamp/round block was duplicated in the quarter and
  semester calculations.
- **Callers of `FinalGradesSemOrFYCalculate()`** (signature and return
  shape unchanged): `modules/Grades/InputFinalGrades.php`
  (`modfunc=gradebook`, `continue` mode — the warning surfaces on that
  page) and `FinalGradesAllMPSave()` in the same include file
  (`fail` mode for semester and full year).
- **Callers of `FinalGradesSave()`** (signature unchanged):
  `FinalGradesAllMPSave()` only, in the current tree. The database
  `credit()` function still supplies credit attempted and is not
  reimplemented in PHP; report-card triggers are untouched.
- **Quarter calculation touch:** `FinalGradesQtrOrProCalculate()` now
  delegates its clamp/round tail to the same calculator; its callers
  are unchanged from Increment 1 (`FinalGradesAllMPSave()`,
  `InputFinalGrades.php`, `Grades.php`, `GradebookBreakdown.php`,
  `StudentGrades.php`).
- **Data tables written by the touched paths:**
  `student_report_card_grades` (upsert in `FinalGradesSave()`);
  `transcript_grades` is a view over it and the marking-period
  statistics, so it is reconciled as a derived control. No schema
  change (Decision Log D-07).
- **Protecting scenarios:** CT-06 (quarter percents/letters, ungraded
  Advisory), CT-07 (credit only at GP ≥ 1.00, GPA row), CT-13
  (semester 40/60, N/A quarter skipped); full suite run regardless.
  The unconfigured-percentages warning path is not in the golden set,
  so it is covered by supplementary service checks (§3) and the
  adapter code path is unchanged in message, link and fail return.

## 2. What was created and changed

Created (Delta service layer, namespace `RosarioSIS\Core`, loaded by
the existing `Warehouse.php` autoloader; no new framework or Composer
dependency):

| File | Lines | Responsibility |
|---|---:|---|
| `classes/RosarioSIS/Core/FinalGradeCalculator.php` | 130 | Semester/full-year weighted aggregation, percent clamp and rounding policy |
| `classes/RosarioSIS/Core/CreditPolicy.php` | 85 | Credit-earned decision and full-year weighted-GP precision adjustment |
| `classes/RosarioSIS/Core/SemesterGradeResult.php` | 30 | Value object: ratio (null = N/A) + percentages-configured flag |

Changed (thin adapter; SQL, session/config reads, persistence and
rendering stay in place):

| File | Change |
|---|---|
| `modules/Grades/includes/FinalGrades.inc.php` | `FinalGradesSemOrFYCalculate()` builds child-percent and configured-percent maps and delegates aggregation; the warning message, Configuration link and `fail`-mode empty return are reproduced by the adapter from the result flag, and the `global $warning` declaration is gone (the page warning surface is written at the adapter boundary). `FinalGradesSave()` delegates the precision adjustment and credit-earned decision; grade-scale lookup, `credit()` call and upsert unchanged. `FinalGradesQtrOrProCalculate()` delegates clamp/round. File 713 → 696 physical lines; `FinalGradesSemOrFYCalculate()` span 143 → 127 lines, `FinalGradesSave()` span 108 → 113 lines (adapter call formatting; see §5) |

Diff against the Increment 2 state: 4 files, +301 / −73 lines
(`hidden_files/working/increment-3.patch`). This is an Increment
3-only patch, not cumulative; it applies cleanly to the Increment 2
state and reverse-applies cleanly for rollback (both checked).

Service purity check: no `global`, `$_SESSION`, `$_REQUEST`, database
calls, `date()`, `time()` or `echo` in the three new service files
(grep-verified); the same check over all ten service-layer files is
also clean. Every input arrives as an argument: child percents,
configured percentages, weighted/passing GP, credit attempted, grade
percent, GP scale and marking-period flags.

Behaviour details preserved exactly:

- Semester weighting arithmetic: null/N/A child percents are skipped,
  not treated as zero; weighted sum divided by total configured
  percentage and by 100; all-N/A children give a null percent.
- Unconfigured final grading percentages: the configured check runs
  for every child period including N/A ones, as the legacy loop
  warned before skipping N/A rows. An unconfigured child contributes
  nothing to numerator or denominator (legacy multiplied by an unset
  config value), so a single unconfigured non-N/A child still yields
  a 0 percent, not N/A. The warning text, the Configuration link for
  users who may use `Grades/Configuration.php`, and the `fail`-mode
  empty return are unchanged. The warning is now set by the adapter
  from the result flag instead of from inside the calculation loop;
  the page-level `$warning` contract itself remains, as it did for
  `$DatabaseType` in Increment 2.
- Clamp and rounding: ratio above 9.999 becomes 9.999, below 0
  becomes 0, null stays null; percent is `round(ratio * 100, 1)`.
  The legacy clamp assigned the strings `'9.999'`/`'0'`; the service
  returns floats, which produce identical letter-grade lookups and
  percents (verified by CT-06/CT-13 and the supplementary checks).
  The duplicated clamp block now has one home shared by quarter and
  semester calculations.
- Credit earned only when weighted GP is non-zero and at least the
  grade scale passing GP; otherwise the stored value is the string
  `'0'`. When credit is earned, the `credit()` value is stored
  unchanged, including null if the course period has no credits —
  so `creditEarned()` returns `?string`, a deliberate refinement of
  the Delta signature, rather than casting null to an empty string.
- Full-year precision: weighted GP is recomputed from grade percent
  and GP scale only for a full-year marking period, a non-full-year
  course period and a non-null weighted GP; an N/A percent therefore
  still produces weighted GP 0, as the legacy arithmetic did.
- Ungraded course periods still return no final grades and saving
  still stops without a grade scale (BR-15, unchanged adapter code).

## 3. Behaviour-preservation evidence (C1)

Environment: Ubuntu 24.04.5, PHP 8.3.6, MariaDB 10.11.14, dedicated
`rosariosis_test` database. The suite was pointed at the working copy
with the existing `ROSARIOSIS_ROOT` override; database settings were
supplied from the local runtime configuration through the
environment. `golden.json` was not touched.

| Run | Code | Result | Runtime |
|---|---|---|---|
| Before Increment 3 (Increment 2 state) | Working copy with Increments 1–2 | **14/14 PASS (100%)** | 3.823s |
| After Increment 3, run 1 | Working copy with all three increments | **14/14 PASS (100%)** | 3.605s |
| After Increment 3, run 2 | Working copy with all three increments | **14/14 PASS (100%)** | 3.593s |

Identical-result percentage: **100%** (14/14), above the brief's 95%
floor. No differences to classify. Golden SHA-256 before and after:
`dc3882382b39bcf4a531283b2b8548ddaf0e6bc560abaa78e5376888e93eaae8`
(unchanged). `php -l` clean on the changed file and all three new
service files.

Supplementary boundary checks (direct service calls, not part of the
golden suite): 18 checks, 0 failures — weighted 40/60 ratio, N/A
child skipped, all-N/A null ratio, unconfigured flag with zero and
null ratios, zero configured weights, clamp high/low/null,
percent conversion, credit at/below passing GP, zero GP, null credit
attempted, full-year precision including N/A percent, and unchanged
weighted GP for full-year course period and null weighted GP.

## 4. Data reconciliation (C3)

No schema change in this increment. Derived-data counts and checksums on the seeded
test database after a full suite run, before vs after the increment
(checksum = sum of CRC32 over ordered key/value columns; eligibility
compared by student/course-period/code, excluding the run-date
stamp, matching the suite's documented normalisation):

| Table | Before | After | Result |
|---|---|---|---|
| `student_report_card_grades` | 28 rows, checksum 62572934720 | 28 rows, checksum 62572934720 | Identical |
| `transcript_grades` (view) | 25 rows, checksum 55943377501 | 25 rows, checksum 55943377501 | Identical |
| `eligibility` (control) | 12 rows, checksum 25028603402 | 12 rows, checksum 25028603402 | Identical |
| `attendance_day` (control) | 10 rows, checksum 21233940342 | 10 rows, checksum 21233940342 | Identical |
| `schedule` (control) | 22 rows, checksum 44722089572 | 22 rows, checksum 44722089572 | Identical |
| `gradebook_grades` (source control) | 29 rows, checksum 64514466125 | 29 rows, checksum 64514466125 | Identical |

## 5. Metrics before / after (C5)

Same scripts and method as `Baseline_Metrics.md`
(`measure_core.py`, `measure_baseline.py`) on the same frozen 29-file
list; new service files are reported separately and do not inflate
the baseline core. "Before" is the Increment 2 state.

| Metric | Baseline | After Inc 2 | After Inc 3 | Reading |
|---|---:|---:|---:|---|
| Core code lines | 9,624 | 9,574 | **9,555** | −19 this increment, −69 cumulative |
| Core physical lines | 13,610 | 13,567 | **13,550** | −17 this increment |
| Core global statements | 35 | 34 | **33** | `global $warning` removed; page warning written at adapter boundary |
| Functions over 100 lines | 13 | 12 | **12** | Semester 143 → 127; Save 108 → 113 (adapter formatting); no cosmetic splitting |
| Mean / median function span | 60.1 / 42 | 59.6 / 43.5 | **59.4 / 43.5 lines** | Longest routine still 806 (`ReportCardsGenerate()`, deferred) |
| Extracted services | 0 | 4 (+3 value objects) | **6 (+4 value objects, 765 service-layer lines)** | M1 target T2 (≥3) met |
| Clamp/round policy homes | 2 copies in `FinalGrades.inc.php` | 2 | **1** (`FinalGradeCalculator`) | Duplicated logic removed |
| Textual duplication | 2,319 (33.41%) | 2,309 (33.30%) | **2,303 (33.25%)** | 6-line blocks 147 → 143 distinct; textual upper bound, rule-level duplication is what was removed |

Smell types addressed by this increment: long method (semester
calculation span reduced, though still over 100 lines), global state
(`$warning` out of the calculation path), hidden configuration
(final grading percentages explicit), data clumps (semester inputs
as named maps and a result object), duplicated logic (clamp/round
single home). Cumulative distinct smell types across Increments
1–3: duplicated logic, primitive obsession, mixed responsibilities,
hidden configuration, long method, global state, data clumps — **7**,
above the brief's minimum 5.

### M1 targets T1–T10 status after Increment 3

| ID | Target | Status | Evidence |
|---|---|---|---|
| T1 | ≥14 scenarios, ≥95% identical per increment | **Met** | 14 scenarios; baseline and all three increments 14/14 identical (100%) |
| T2 | ≥3 extracted services | **Met** | 6 services + 4 value objects, used by existing entry points |
| T3 | Globals ≤28; 0 service global/session reads | **Missed (numeric), met (services)** | 35 → 33, not ≤28, as forecast in Delta Plan §4/D-14: most remaining globals are ListOutput display callbacks outside the calculation seams. All 10 service-layer files have 0 global/session/request/DB reads |
| T4 | ≤10 functions >100 lines, or documented reason report generation remains | **Missed (numeric), documented-reason clause applies** | 13 → 12; `ReportCardsGenerate()` (806) and `ReportCardsIncludeForm()` (264) deliberately untouched (D-09, PDF path uncharacterized). Semester/Save adapters remain >100 because SQL and translation stay in the adapter; functions were not split cosmetically to hit the number |
| T5 | One shared gradebook calculation path | **Met** | Increment 1 shared calculator; Increment 3 also unifies clamp/round |
| T6 | ≥5 distinct smell types | **Met** | 7 types across the three increments |
| T7 | 100% reconciliation, rollback tested | **Met for no-schema-change scope** | Counts/checksums identical at every increment; golden sampled values identical; rollback rehearsed by pre-change runs and clean reverse-apply of each increment patch; suite reset rebuilds the test database |
| T8 | Clone-to-running + tests ≤30 minutes | **Not yet met** | Suite runs in ~3.6s after database setup and local run is verified in this environment, but team repository, README and timed clean-checkout check on the demo laptop are still pending |
| T9 | Effort logged, variance explained if >20% overrun | **In progress** | Declared budget 135 person-hours still needs team confirmation; implementation/verification sessions are recorded in increment reports, actuals go in `EFFORT_LOG.md` with review/tagging |
| T10 | Honest residual-problem list | **In progress** | Residuals recorded in Delta Plan §10 and each increment report; final fixed/partly-fixed/untouched list belongs to the WS6 verification report |

## 6. Manual smoke test

Working copy served with the PHP built-in server against the local
installer-seeded database (temporary `config.inc.php`, removed
afterwards; no credentials recorded). Teacher login redirected to
the portal as expected, and the touched-area pages rendered with
HTTP 200 and no fatal/parse errors or warnings:
`Grades/InputFinalGrades.php`, `Grades/FinalGrades.php`,
`Grades/Grades.php`, `Grades/Configuration.php`. The installer seed
has no courses, so this checks page rendering and login only; the
calculation paths themselves are exercised by CT-06/CT-07/CT-13 on
the seeded test database.

## 7. Rollback procedure

Code rollback: discard the Increment 3 working-copy changes (or, once
the team repository exists, revert the merge / check out the
`increment-2` tag). `FinalGrades.inc.php` returns to its Increment 2
content and the three service files are removed; nothing else
references them. `increment-3.patch` records the exact change set
and reverse-applies cleanly to the current working copy (checked).
Data rollback: none needed — no schema change in this increment, and
`student_report_card_grades` rows written during testing live in the
disposable `rosariosis_test` database, which the suite rebuilds from
installer schema + seed on every run. Rollback was effectively
rehearsed by the pre-change run on the Increment 2 state (14/14)
before the change was applied.

## 8. Effort note

Plan estimate for Increment 3 was 16 person-hours including
implementation, regression, report and review. Implementation and
verification were completed in one working session on 30 Dec 2026;
second-member review and team-repository tagging are still
outstanding and will be logged in `EFFORT_LOG.md` when they happen.
No person-hour actual is claimed here beyond that.

## 9. Limitations and outstanding items

- Tag `increment-3` and second-member review pending team-repository
  creation (Hamza/Ubaid GitHub usernames and repo owner unconfirmed).
  No commit was made and no contribution fabricated. All three
  increment tags and reviews are outstanding for the same reason.
- MariaDB path only; PostgreSQL end-to-end behaviour of the adapters
  is unexercised (services are dialect-free PHP).
- Duplicate `student_report_card_grades` rows for the same student,
  course period and marking period (no unique constraint in the
  schema) would collapse in the adapter's marking-period map; the
  normal upsert path maintains one row, and the characterization
  seed has one row per period. Recorded rather than hidden.
- `FinalGradesSave()` span grew 108 → 113 lines because adapter
  translation and comments offset the extracted decisions; the value
  is the decision separation, not line reduction, and T4 is reported
  as missed numerically in §5.
- The Warehouse autoloader resolves `classes/...` relative to the
  working directory, as it does for existing classes; pages and the
  characterization harness run from the application root.
  Demo-laptop verification still pending.
- Residuals unchanged: report-card generation (806/264 lines),
  automatic scheduler, enrolment rollover, ListOutput-callback
  globals, SQL string construction, dual schemas, `CURRENT_DATE`
  dependence in gradebook SQL, report-card PDF rendering, no
  measured code coverage.
