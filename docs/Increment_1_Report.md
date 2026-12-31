# Increment 1 Report — Shared Gradebook Calculation + Eligibility Evaluation

COMP-473 Software Re-engineering CCP, WS5 (Transform), Increment 1 of 3.
Implemented 30 December 2026 in a working copy
(`hidden_files/working/rosariosis-team/`), ahead of the plan target of
2 Jan 2027. The `increment-1` tag itself is **not** created yet: it waits
for team-repository creation and second-member review (Delta Plan §4).
Baseline: upstream commit `5eb503245dc40c680c079457bdd7dbf2f4639718`,
candidate clone untouched and verified clean after the work.

## 1. Impact analysis (before the change)

- **Objective / trace:** M1 target T5 (one shared gradebook calculation
  path), T2 (extracted OO services), T6 (smell types); Decision Log
  D-08 (increment sequence), D-13 (services in `classes/RosarioSIS/Core/`
  via the existing autoloader). Business rules BR-08 (quarter gradebook
  aggregation) and BR-11 (eligibility codes).
- **Finding:** gradebook point aggregation was implemented twice —
  `FinalGradesQtrOrProCalculate()` in
  `modules/Grades/includes/FinalGrades.inc.php` and inline in
  `modules/Eligibility/EnterEligibility.php` — and the two copies are
  not identical. Final grades support category weighting, assignment
  weighting and unweighted point sums, and include zero-total rows when
  category weighting is off. Eligibility supports category weighting or
  a plain ratio only, and always skips zero-total rows. The extraction
  therefore exposes two explicit modes over one shared core; the
  behaviours were not merged or hidden.
- **Callers of `FinalGradesQtrOrProCalculate()`** (signature and return
  shape unchanged): `FinalGradesAllMPSave()` (same file, quarter and
  progress paths), `modules/Grades/InputFinalGrades.php`,
  `modules/Grades/Grades.php`, `modules/Grades/GradebookBreakdown.php`
  (with and without assignment type), `modules/Grades/StudentGrades.php`.
- **Eligibility entry point:** `EnterEligibility.php` is reached from
  the Eligibility menu; only the `modfunc=gradebook` automatic path was
  changed. Manual entry (`modfunc=save`), the entry time window, roster
  scoping and completion recording are untouched.
- **Data tables written by the touched paths:** `eligibility`
  (automatic code update/insert) and, downstream of final-grade
  calculation, `student_report_card_grades` via the unchanged
  `FinalGradesSave()`. No schema change in this increment (Decision Log D-07; the SCR later added the `audit_log` table).
- **Protecting scenarios:** CT-06 (unweighted/weighted/excused/ungraded
  totals), CT-09 (PASSING), CT-10 (BORDERLINE/FAILING/INCOMPLETE),
  CT-11 (grade-change flip), CT-12 (attendance alone does not change
  eligibility); full suite run regardless.

## 2. What was created and changed

Created (new Delta service layer, namespace `RosarioSIS\Core`, loaded by
the existing `Warehouse.php` autoloader; no new framework or Composer
dependency):

| File | Lines | Responsibility |
|---|---:|---|
| `classes/RosarioSIS/Core/GradebookPointsCalculator.php` | 154 | Shared aggregation core with `forFinalGrade()` and `forEligibility()` modes |
| `classes/RosarioSIS/Core/EligibilityEvaluator.php` | 61 | PASSING/BORDERLINE/FAILING/INCOMPLETE decision with legacy precedence |
| `classes/RosarioSIS/Core/GradebookConfig.php` | 27 | Value object for WEIGHT / WEIGHT_ASSIGNMENTS flags |
| `classes/RosarioSIS/Core/GradebookResult.php` | 23 | Value object: ratio (null = N/A) + denominator used |

Changed (thin adapters; SQL, session/config reads, persistence and
rendering stay in place):

| File | Change |
|---|---|
| `modules/Grades/includes/FinalGrades.inc.php` | `FinalGradesQtrOrProCalculate()` delegates aggregation to the calculator; points SQL, letter-grade lookup, clamp (`9.999`/`0`), rounding to one decimal and return shape unchanged. Function span 128 → 81 physical lines |
| `modules/Eligibility/EnterEligibility.php` | Gradebook block delegates aggregation and code decision; queries, letter-grade lookup, update-in-window/insert persistence and manual save unchanged. File 374 → 361 physical lines |

Diff against the untouched candidate clone: 6 files, +304 / −99 lines
(`hidden_files/working/increment-1.patch`). The new service files carry
the explanatory comments; the frozen-core files shrink.

Service purity check: no `global`, `$_SESSION`, `$_REQUEST`, database
calls, `date()` or `time()` anywhere in `classes/RosarioSIS/Core/`
(grep-verified). Every input arrives as an argument: partial rows,
gradebook flags, matched grade row, denominator and reporting GP scale.

Behaviour details preserved exactly:

- Eligibility precedence INCOMPLETE (zero denominator) before FAILING
  (missing grade or empty/zero GPA value) before BORDERLINE
  (GPA value below half the reporting GP scale) before PASSING.
- N/A final grade stays a null percent (excused for all assignments or
  extra credit only); the eligibility letter-grade lookup still
  receives 0 in the N/A case, as before.
- Weighted-category, weighted-assignment and unweighted arithmetic,
  including the assignment-weighted override conditions and the
  zero-total-row handling that differs between the two modes.
- Percent clamp and one-decimal rounding in the adapter, unchanged.

One deliberate design note: `forEligibility()` takes the
category-weighting flag even though the arithmetic is the same either
way, because the rows already carry the matching
`FINAL_GRADE_PERCENT` values from the two different SQL queries. The
flag documents which query produced the rows and keeps the mode
explicit. Value-object properties use docblock types rather than typed
properties, matching the existing `classes/RosarioSIS/Functions/`
style and the upstream PHP version floor.

## 3. Behaviour-preservation evidence (C1)

Environment: Ubuntu 24.04.5, PHP 8.3.6, MariaDB 10.11.14, dedicated
`rosariosis_test` database. The suite was pointed at the working copy
with the existing `ROSARIOSIS_ROOT` override; no harness change was
needed and `golden.json` was not touched.

| Run | Code | Result | Runtime |
|---|---|---|---|
| Baseline on working copy, before changes | Untouched copy of `5eb5032` | **14/14 PASS (100%)** | 3.892s |
| After Increment 1, run 1 | Working copy with services | **14/14 PASS (100%)** | 3.745s |
| After Increment 1, run 2 | Working copy with services | **14/14 PASS (100%)** | 3.615s |

Identical-result percentage: **100%** (14/14), above the brief's 95%
floor. No differences to classify. Golden SHA-256 before and after:
`dc3882382b39bcf4a531283b2b8548ddaf0e6bc560abaa78e5376888e93eaae8`
(unchanged). `php -l` clean on both changed files and all four new
service files.

## 4. Data reconciliation (C3)

No schema change in this increment. Derived-data counts and checksums on the seeded test
database after a full suite run, before vs after the increment
(checksum = sum of CRC32 over ordered key/value columns; eligibility
compared by student/course-period/code, excluding the run-date stamp,
matching the suite's documented normalisation):

| Table | Before | After | Result |
|---|---|---|---|
| `eligibility` | 12 rows, checksum 25028603402 | 12 rows, checksum 25028603402 | Identical |
| `student_report_card_grades` | 28 rows, checksum 50936041162 | 28 rows, checksum 50936041162 | Identical |
| `gradebook_grades` (source control) | 29 rows, checksum 75126477298 | 29 rows, checksum 75126477298 | Identical |

## 5. Metrics before / after (C5)

Same scripts and method as `Baseline_Metrics.md`
(`measure_core.py`, `measure_baseline.py`) on the same frozen 29-file
list; new service files are reported separately and do not inflate the
baseline core.

| Metric | Baseline | After Increment 1 | Reading |
|---|---:|---:|---|
| Core code lines | 9,624 | 9,575 | −49; duplicated aggregation deleted from both callers |
| Core physical lines | 13,610 | 13,550 | −60 |
| Core global statements | 35 | 35 | Unchanged, as forecast (Delta Plan §4, target T3); services have 0 global/session reads |
| Functions over 100 lines | 13 | 12 | `FinalGradesQtrOrProCalculate()` 128 → 81 lines |
| Mean function span | 60.1 | 59.6 lines | Median unchanged at 42 |
| Longest routine | 806 | 806 | `ReportCardsGenerate()` deferred (D-09) |
| Extracted services | 0 | 2 (+2 value objects, 265 lines) | M1 target T2 (≥3 across increments) on track |
| Gradebook aggregation paths | 2 copies | 1 shared calculator, 2 explicit modes | M1 target T5 met |
| Textual duplication | 2,319 duplicate occurrences (33.41%) | 2,312 (33.42%) | Barely moves: the metric is a textual upper bound over the whole core and the denominator shrank; the rule-level duplication is what was removed |

Smell types addressed by this increment: duplicated logic, primitive
obsession (eligibility codes as named constants with one decision
home), mixed responsibilities (page script and include file no longer
own the arithmetic), hidden configuration (gradebook flags are an
explicit `GradebookConfig`), long method (one measured function below
the 100-line threshold).

## 6. Manual smoke test

Working copy served with the PHP built-in server against the local
installer-seeded database (temporary `config.inc.php`, removed
afterwards; no credentials recorded). Teacher login redirected to the
portal as expected, and the three touched-area pages rendered with
HTTP 200 and no fatal/parse errors or warnings:
`Eligibility/EnterEligibility.php`, `Grades/FinalGrades.php`,
`Grades/InputFinalGrades.php`. The installer seed has no courses, so
this checks page rendering and login only; the calculation paths
themselves are exercised by CT-06/CT-09/CT-10/CT-11 on the seeded test
database.

## 7. Rollback procedure

Code rollback: discard the working-copy changes (or, once the team
repository exists, revert the merge / check out the `baseline` tag).
The two adapter files return to their upstream content and the four
service files are removed; nothing else references them. Data
rollback: none needed — no schema change in this increment, and eligibility/final-grade
rows written during testing live in the disposable `rosariosis_test`
database, which the suite rebuilds from installer schema + seed on
every run. Rollback was effectively rehearsed by the baseline run on
the untouched working copy (14/14) before the change was applied.

## 8. Effort note

Plan estimate for Increment 1 was 16 person-hours including
implementation, regression, report and review. Implementation and
verification were completed in one working session on 30 Dec 2026;
second-member review and team-repository tagging are still outstanding
and will be logged in `EFFORT_LOG.md` when they happen. No person-hour
actual is claimed here beyond that.

## 9. Limitations and outstanding items

- Tag `increment-1` and second-member review pending team-repository
  creation (Hamza/Ubaid GitHub usernames and repo owner unconfirmed).
  No commit was made and no contribution fabricated.
- MariaDB path only; PostgreSQL end-to-end behaviour of the adapters
  is unexercised (services are dialect-free PHP).
- The Warehouse autoloader resolves `classes/...` relative to the
  working directory, as it does for existing classes; pages and the
  characterization harness run from the application root. Demo-laptop
  verification still pending.
- Report-card generation (806 lines) and the remaining final-grade
  long methods are Increment 3 / residual scope, unchanged here.
- Core globals target T3 remains forecast to miss overall; this
  increment removed none, by design (see Delta Plan §4 and D-14).
