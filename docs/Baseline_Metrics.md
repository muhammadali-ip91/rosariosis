# Baseline Metrics — RosarioSIS Academic Performance Core

COMP-473 CCP, WS3/C5 baseline. Measured 30 Dec 2026 on untouched
RosarioSIS at upstream commit `5eb503245dc40c680c079457bdd7dbf2f4639718`,
against the frozen 29-file core (`files/core_files.txt`,
`files/Core_Scope_Freeze.md`). Re-measure with the same scripts after
each increment; do not change the method mid-project without recording
why, or before/after comparison becomes meaningless.

Reproduction commands:

```bash
python3 hidden_files/measure_core.py hidden_files/candidates/rosariosis \
  files/core_files.txt files/core_size_evidence.csv
python3 hidden_files/measure_baseline.py hidden_files/candidates/rosariosis \
  files/core_files.txt
php hidden_files/characterization/run.php
```

## Family 1 — Size and complexity

Frozen core (29 files, 5 modules):

| Module | Files | Physical lines | Non-empty | Code lines | Comment-only | Functions | Functions >100 lines |
|---|---:|---:|---:|---:|---:|---:|---:|
| Students | 5 | 1,760 | 1,496 | 1,320 | 176 | 3 | 2 |
| Scheduling | 4 | 2,457 | 2,081 | 1,711 | 370 | 24 | 3 |
| Attendance | 7 | 2,603 | 2,183 | 1,912 | 271 | 18 | 0 |
| Grades | 7 | 5,684 | 4,722 | 3,872 | 850 | 38 | 8 |
| Eligibility | 6 | 1,106 | 898 | 809 | 89 | 7 | 0 |
| **Core total** | **29** | **13,610** | **11,380** | **9,624** | **1,756** | **90** | **13** |

- Code lines exclude blank and comment-only lines (lexer in
  `hidden_files/measure_core.py`). The 9,624 code lines clear the brief's
  8 KLOC team-of-3 core minimum; whole-module counts must not be quoted
  as core size.
- Function length (physical span, same lexer): mean 60.1 lines, median
  42, 36 of 90 functions over 50 lines, 13 over 100 lines (14.4%).
- Longest routines: `ReportCardsGenerate()` 806 lines
  (`modules/Grades/includes/ReportCards.fnc.php:323-1128`),
  `ReportCardsIncludeForm()` 264, `SaveEnrollment()` 152,
  `FinalGradesSemOrFYCalculate()` 143, `_makeLetterPercent()` 129,
  `FinalGradesQtrOrProCalculate()` 128.
- Whole system context (non-empty PHP lines, all 431 PHP files):
  122,231 total — `modules/` 65,061 (244 files), `classes/` 26,080
  (80 files, includes vendored libraries), `ProgramFunctions/` 10,243,
  `functions/` 10,805, `plugins/` 5,090, root scripts 4,952. The frozen
  core is therefore a selected-files subset of a much larger system,
  which is exactly why the core file list is frozen and quoted.

## Family 2 — Coupling and cohesion

Measured by pattern counts over the frozen core
(`hidden_files/measure_baseline.py`); these are coupling indicators,
not a full static-analysis call graph.

| Module | `global` statements | `$_SESSION` refs | Request superglobal refs | DB helper calls | SQL keywords | include/require | echo statements | Classes |
|---|---:|---:|---:|---:|---:|---:|---:|---:|
| Students | 1 | 5 | 125 | 44 | 70 | 50 | 40 | 0 |
| Scheduling | 11 | 1 | 47 | 55 | 118 | 5 | 14 | 0 |
| Attendance | 9 | 2 | 159 | 57 | 93 | 7 | 41 | 0 |
| Grades | 9 | 7 | 285 | 91 | 173 | 24 | 32 | 0 |
| Eligibility | 5 | 2 | 63 | 34 | 43 | 1 | 28 | 0 |
| **Core total** | **35** | **17** | **679** | **281** | **497** | **87** | **155** | **0** |

Reading of the baseline:

- **0 classes in the core.** The core is procedural page controllers
  plus function libraries; this is the procedural-to-OO migration case
  in the brief, and it sets the transformation target (extracted
  calculation/policy services) for WS5.
- **Implicit context coupling:** 35 `global` statements, 17 direct
  `$_SESSION` references and 679 request-superglobal references mean
  behaviour depends on session/request state (current school, year,
  marking period, student, course period) rather than explicit
  parameters. M1 target T3: core globals 35 → ≤28, extracted services
  with 0 direct global/session reads.
- **Data coupling:** 281 DB helper calls and 497 SQL keywords inside
  the core files; SQL is embedded in page/function code, and further
  logic lives in the database itself (3 triggers, 6 routines, 4 views
  in the installed MySQL schema, including the `credit()` function and
  class-rank/GPA statistics procedures).
- **Presentation coupling:** 155 `echo` statements in core files;
  controller, rule and HTML output are interleaved, which is why
  characterization goldens compare values/DB state, not raw HTML.
- Most-included core-adjacent file: `ProgramFunctions/_makeLetterGrade.fnc.php`
  (6 includes from core files) — letter-grade policy is shared by
  Grades and Eligibility, a natural extraction seam.

## Family 3 — Duplication

Method (explicit, reproducible): normalize each core line (trim,
collapse whitespace; drop blank, comment-only, brace-only and PHP-tag
lines), then count exact duplicates. This is a textual upper bound —
repeated SQL/HTML fragments count as duplication — so it is reported
alongside exact 6-line block duplication, which is the stricter signal.

- Normalized core lines: 6,940; distinct: 4,621.
- Duplicate line occurrences beyond the first: 2,319 (33.41% of
  normalized lines). Occurrences of lines appearing in more than one
  core file: 2,131.
- Exact duplicated 6-normalized-line blocks: 147 distinct blocks,
  155 duplicate occurrences beyond the first.
- **Schema duplication:** two hand-maintained installer schemas,
  `rosariosis.sql` (PostgreSQL, 3,804 physical lines) and
  `rosariosis_mysql.sql` (MySQL, 3,609 lines). Both define the same
  95 tables (95 common, 0 only in either) and 443 INSERT statements
  each; views/triggers/routines differ by dialect (PostgreSQL file:
  5 views, 2 triggers; MySQL file: 4 views, 3 triggers, 2 functions,
  4 procedures). Every schema change must be made twice.
- **Rule duplication found in recovery:** gradebook point aggregation
  is implemented in both `FinalGradesGetAssignmentsPoints()` (Grades)
  and the `EnterEligibility.php` gradebook path (Eligibility), with
  slightly different weighting handling. M1 target T5 is one shared
  calculation path; CT-06/CT-09/CT-11 pin both behaviours before the
  merge so any divergence is detected, not assumed away.

## Family 4 — Tests, runtime, coverage equivalent

- Upstream automated tests at baseline: **0**. No test directory, no
  `*Test.php` files, no PHPUnit in `composer.json` (only
  `friendsofphp/php-cs-fixer` as a dev dependency).
- Characterization suite built in WS3: **14 scenarios** (CT-01..CT-14),
  brief minimum is 10. One command: `php run.php` in
  `hidden_files/characterization/` (reset + seed + scenarios + golden
  comparison).
- Runtime measured 30 Dec 2026 (PHP 8.3.6, MariaDB 10.11.14, this
  environment): capture 3.71s; normal runs 3.735s and 3.775s including
  database drop/recreate, schema import and seed. Seed alone: ~0.55s.
- Baseline result: **14/14 scenarios identical to golden (100%)** on
  two consecutive normal-mode runs from reset; golden SHA-256
  `dc3882382b39bcf4a531283b2b8548ddaf0e6bc560abaa78e5376888e93eaae8`
  unchanged by normal mode. Full record:
  `files/Characterization_Baseline_Run.md`.
- **Code coverage: not claimed.** Neither Xdebug nor PCOV is available
  in this environment (`php -m` checked 30 Dec 2026), so no coverage
  percentage is reported. Approved-equivalent statement: the 14
  scenarios exercise all 5 core modules and every calculation path the
  increments plan to extract (enrolment overlap, seat calculation,
  scheduling conflict/full/duplicate, attendance daily state and
  summary, unweighted/weighted/excused gradebook totals, final-grade
  save/credit/GPA/class metrics, report-card absences, eligibility
  PASSING/BORDERLINE/FAILING/INCOMPLETE and grade-change flip,
  semester calculation, role access). If Xdebug/PCOV becomes available
  on the demo laptop, coverage will be measured and added; until then
  any percentage would be invented.

## Targets carried from M1 (for after-increment comparison)

| ID | Baseline (this file) | Target |
|---|---|---|
| T1 | 14 scenarios, 14/14 identical | ≥95% identical after each increment |
| T2 | 0 extracted services, 0 core classes | ≥3 extracted calculation/policy services |
| T3 | 35 core globals | ≤28; services 0 direct global/session reads |
| T4 | 13 functions >100 lines, longest 806 | ≤10, or documented reason report generation stays |
| T5 | Gradebook aggregation duplicated in Grades + Eligibility | 1 shared calculation path |
| T6 | — | ≥5 distinct smell types across 3 increments |
| T7 | — | 100% record-count reconciliation; rollback tested |
| T8 | Suite runtime ~3.7s after DB setup | Clone-to-running + tests ≤30 minutes |
| T9 | Effort log from WS1 | Variance explained if overrun >20% |
| T10 | Gap list in Recovery Package | Honest residual-problem list at freeze |
