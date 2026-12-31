# Verification and Quality Report — RosarioSIS Academic Performance Core

COMP-473 Software Re-engineering CCP, WS6 (Verify and assess), M4
evidence. Report date: **30 December 2026** (real date; work started
29–30 Dec 2026, after the M0–M3 windows had passed — nothing is
backdated). Baseline: RosarioSIS upstream commit
`5eb503245dc40c680c079457bdd7dbf2f4639718`. Frozen core: 29 files
across Students, Scheduling, Attendance, Grades, Eligibility
(`Core_Scope_Freeze.md`). All three transformation increments are
implemented in the working copy
(`hidden_files/working/rosariosis-team/`); the candidate clone is
untouched and verified clean. Increment tags and second-member review
are still pending team-repository creation (GitHub usernames
unconfirmed), so "increment state" below means the working-copy state
recorded by each increment patch and report.

## 1. Behaviour preservation (C1)

Golden-master characterization: 14 scenarios (CT-01..CT-14) captured
from untouched code, one command (`php run.php`, reset + seed +
scenarios + golden comparison), golden SHA-256
`dc3882382b39bcf4a531283b2b8548ddaf0e6bc560abaa78e5376888e93eaae8`.
Normal mode never writes the golden file; the hash is unchanged from
baseline capture to this report.

| State | Runs recorded | Result | Identical |
|---|---|---|---:|
| Baseline (untouched) | Capture + 2 normal runs | 14/14 PASS each | 100% |
| Working copy before Increment 1 | 1 | 14/14 PASS | 100% |
| After Increment 1 | 2 | 14/14 PASS each | 100% |
| Before Increment 2 | 1 | 14/14 PASS | 100% |
| After Increment 2 | 2 | 14/14 PASS each | 100% |
| Before Increment 3 | 1 | 14/14 PASS | 100% |
| After Increment 3 | 2 | 14/14 PASS each | 100% |
| **Final verification run, 30 Dec 2026** | **1** | **14/14 PASS, 4.051s reset+seed+scenarios** | **100%** |

**Difference classification:** no scenario produced a different result
at any increment, so there are no intended changes, defect fixes or
regressions to classify. The brief's C1 threshold is 95%; with 14
scenarios, 13/14 would be 92.9% and would fail, so the working gate
was 14/14 at every increment and it was met every time. Increment 3
also ran 18/18 supplementary direct-service boundary checks (weighted
semester aggregation, N/A skip, unconfigured percentages, clamp,
credit at/below passing GP) for paths outside the golden set; these
are additional evidence, not part of the C1 percentage.

Always-runnable (C2): each increment state was smoke-tested by serving
the working copy and loading the touched-area pages (login redirect,
HTTP 200, no fatal/parse errors) in addition to the full suite. The
installer seed has no courses, so smoke checks rendering/login; the
calculation paths are exercised by the seeded characterization suite.

## 2. Final metrics vs baseline (C5)

Same scripts and method as `Baseline_Metrics.md`
(`measure_core.py`, `measure_baseline.py`) on the same frozen 29-file
list. New service files are reported separately and do not inflate or
deflate the baseline core.

### Family 1 — Size and complexity

| Metric | Baseline | Final (after Inc 3) | Change |
|---|---:|---:|---:|
| Core code lines | 9,624 | 9,555 | −69 |
| Core physical lines | 13,610 | 13,550 | −60 |
| Functions in core | 90 | 90 | 0 |
| Functions over 100 lines | 13 | 12 | −1 |
| Mean / median function span | 60.1 / 42 | 59.4 / 43.5 | −0.7 / +1.5 |
| Longest routine | 806 (`ReportCardsGenerate()`) | 806 (unchanged, deferred) | 0 |
| Extracted OO services | 0 | 6 (+4 value objects, 765 service-layer lines) | +6 |

Reading: the core did not shrink dramatically, and that is expected —
strangler extraction moves decisions into services while adapters keep
SQL, session handling and rendering. The quality gain is where the
logic lives (pure, explicit-input services), not line count. The
long-function count fell by only one because two extracted adapters
remain over 100 lines due to SQL/translation that correctly stays in
the adapter; functions were not split cosmetically to hit the number.

### Family 2 — Coupling and cohesion

| Metric | Baseline | Final | Change |
|---|---:|---:|---:|
| Core `global` statements | 35 | 33 | −2 (`$DatabaseType`, `$warning` removed from calculation paths) |
| Direct global/session/request/DB reads inside extracted services | n/a (no services) | 0 in all 10 service-layer files (grep-verified) | — |
| Classes in frozen core files | 0 | 0 (services live outside the frozen list) | 0 |
| Core `$_SESSION` / request-superglobal / DB-helper / echo counts | 17 / 679 / 281 / 155 | Not re-measured as a family; adapters retain session/SQL/rendering by design | — |

Reading: coupling inside the extracted decision logic is eliminated
(explicit arguments only). Coupling in the page-controller shell
remains, because replacing the shell was out of scope and would have
broken C1/C2. Most remaining core globals are ListOutput display
callbacks, not calculation seams (Decision Log D-14).

### Family 3 — Duplication

| Metric | Baseline | Final | Change |
|---|---:|---:|---:|
| Gradebook aggregation copies | 2 (Grades + Eligibility, non-identical) | 1 shared calculator, two explicit modes | Rule duplication removed |
| Day-overlap rule copies | 2 | 1 (`ScheduleConflictChecker::daysConflict()`) | Rule duplication removed |
| Clamp/round policy copies | 2 | 1 (`FinalGradeCalculator`) | Rule duplication removed |
| Textual duplicate line occurrences | 2,319 (33.41%) | 2,303 (33.25%) | −16 |
| Distinct duplicated 6-line blocks | 147 | 143 | −4 |
| Installer schemas | 2 hand-maintained, 95 tables each | Unchanged through the 3 increments; SCR added `audit_log` to both (96 tables) | Residual |

Reading: the textual metric is an upper bound dominated by repeated
SQL/HTML fragments; it barely moves. The meaningful duplication
removed is rule-level: three business rules that previously had two
homes now have one, with both callers characterized.

### Family 4 — Tests

| Metric | Baseline | Final |
|---|---:|---:|
| Upstream automated tests | 0 | 0 upstream; team suite added |
| Characterization scenarios | 14 built in WS3 | 14, all passing at every state |
| One-command runtime | ~3.7s reset+seed+run | 4.051s final run (same environment) |
| Code coverage | Not measured (no Xdebug/PCOV) | Still not claimed |

## 3. M1 targets T1–T10 — final status

| ID | Target | Status | Evidence / analysis |
|---|---|---|---|
| T1 | ≥14 scenarios, ≥95% identical per increment | **Met** | 14 scenarios; 100% identical at baseline, every increment and final run |
| T2 | ≥3 extracted services | **Met** | 6 services + 4 value objects used by existing entry points |
| T3 | Globals ≤28; 0 service global/session reads | **Missed (numeric), met (services)** | 35 → 33. Forecast miss recorded before implementation (D-14): remaining globals are mostly ListOutput display callbacks outside the calculation seams. Removing them would require shell redesign, not calculation extraction. All service files have 0 global/session/request/DB reads |
| T4 | ≤10 functions >100 lines, or documented reason | **Missed (numeric), documented-reason clause applies** | 13 → 12. `ReportCardsGenerate()` (806) and `ReportCardsIncludeForm()` (264) deliberately untouched: rendering-heavy, PDF path uncharacterized, highest regression risk (D-09). Semester/save adapters remain >100 lines because SQL and translation stay in the adapter |
| T5 | One shared gradebook calculation path | **Met** | Increment 1 shared calculator with explicit final-grade/eligibility modes (the two legacy copies were not identical, so modes were kept visible rather than merged silently) |
| T6 | ≥5 distinct smell types | **Met** | 7: duplicated logic, primitive obsession, mixed responsibilities, hidden configuration, long method, global state, data clumps |
| T7 | 100% reconciliation; rollback tested | **Met (increments: no schema change; SCR `audit_log` rollback executed)** | §4 below: identical counts/checksums at every increment; rollback sequence actually executed on a disposable copy on 30 Dec 2026 |
| T8 | Clone-to-running + tests ≤30 minutes | **Not yet met** | Suite runs in ~4s after database setup and local run is verified in this environment, but team repository, README integration and timed clean-checkout test on the demo laptop are pending GitHub accounts |
| T9 | Effort logged; variance explained if >20% overrun | **In progress** | Declared 135 person-hour budget still needs team confirmation; actuals are not yet logged (see Economics report). No overrun can be claimed or denied until the log exists |
| T10 | Honest residual-problem list | **Met by this report** | §5 below distinguishes fixed, partly fixed and untouched |

Missed-target analysis (C5): T3 and T4 were set in M1 before the
increment seams were fully designed. Both misses have the same root
cause — the remaining globals and long routines live in the
presentation/reporting shell, while the increments deliberately
targeted calculation/policy seams where behaviour could be pinned by
characterization tests. Chasing either number inside the CCP would
have meant touching the uncharacterized report-card/PDF path or
splitting adapters cosmetically, trading real regression risk for a
metric. The honest outcome is reported instead.

## 4. Data reconciliation and rollback (C3)

No database schema change was made in any of the three
transformation increments (Decision Log D-07): same tables, columns,
state values, triggers and routines; the dual PostgreSQL/MySQL
installer schemas were not touched by the increments. The only
schema addition in the project is the SCR audit trail's new
`audit_log` table, added to both installer schemas with separate
migration files; its executed rollback test is recorded below and
in the SCR implementation report. Derived-data
reconciliation was still performed at every increment on the seeded
test database (record counts + CRC32-sum checksums over ordered
key/value columns, before vs after a full suite run):

- Increment 1: `eligibility` (12 rows), `student_report_card_grades`
  (28), `gradebook_grades` control (29) — all identical.
- Increment 2: `attendance_day` (10), `schedule` (22), plus
  eligibility/report-card/attendance-period/gradebook controls — all
  identical.
- Increment 3: `student_report_card_grades` (28),
  `transcript_grades` view (25), plus eligibility/attendance-day/
  schedule/gradebook controls — all identical.

Golden outputs act as sampled-value comparison on top of the
checksums: every derived value the scenarios observe (eligibility
codes, attendance states, percents, letters, GPA, credit, absences)
is byte-identical after normalization at every state.

**Rollback test actually performed, 30 Dec 2026:** on a disposable
copy of the final working copy (the real working copy was not
touched), the three increment patches were reverse-applied in order
(Increment 3, then 2, then 1). After each step the expected service
files disappeared and the adapters returned to their previous state;
after reversing Increment 1 the tree was **byte-identical to the
untouched candidate clone** (`diff -rq` empty, excluding `.git`). The
three patches were then forward-applied in order and the result was
**byte-identical to the final working copy**. Data rollback needs no
separate restore in this scope: no increment changed the schema,
and the suite rebuilds the disposable `rosariosis_test` database
from installer schema + seed on every run.

**SCR schema rollback test actually performed, 31 Dec 2026:** on
the disposable `rosariosis_test` database (38 audit rows present),
`DROP TABLE audit_log` was executed and the table verified gone. A
real final-grade change (student 1001, course period 5001, marking
period 4, A 96.4% → A 97.0%) was then saved through
`FinalGradesSave()`: the grade saved and the call returned true,
confirming the fail-open policy — but the first attempt exposed a
defect: the adapters used `DBInsert()`, whose error path renders a
fatal error page, so the request died after saving. The adapters
were fixed to use a silent query (`db_query(..., false)`) and the
sequence re-run cleanly: drop, grade save succeeds with no error
page, migration `installer/audit_log_migration_mysql.sql`
re-applied (table back, 0 rows), grade saved back to A 96.4%, and
exactly one new audit row verified
(`FINAL_GRADE_SAVED`, actor 1, `A 97.0% → A 96.4%`). The main
database was not touched. Once the team repository
exists, the same rollback is a checkout of the previous increment
tag; that tag-based path is not yet tested because the repository
does not exist yet.

## 5. Residual problems (T10)

### Fixed

- Gradebook aggregation duplicated across Grades/Eligibility — one
  shared calculator (explicit modes preserved).
- Eligibility decision embedded in a page script — pure
  `EligibilityEvaluator` with legacy precedence.
- Attendance daily-state and scheduling-conflict decisions embedded
  in procedural code — pure services; day-overlap rule has one home.
- Semester aggregation, clamp/round and credit decisions inline with
  a global `$warning` — extracted; global removed from calculation
  path.
- Zero automated tests — 14-scenario one-command safety net.

### Partly fixed

- Global coupling: 35 → 33 in core; eliminated inside services,
  remaining globals are mostly display callbacks in the shell.
- Long routines: 13 → 12 over 100 lines; extracted adapters can
  still exceed 100 lines due to retained SQL/translation.
- Textual duplication: 33.41% → 33.25%; rule-level duplication
  removed, SQL/HTML fragment duplication remains.
- Hidden configuration: extracted services take config explicitly;
  the shell still reads program/teacher configuration implicitly.

### Untouched / residual debt

- `ReportCardsGenerate()` (806 lines) and report-card rendering/PDF
  path: uncharacterized (wkhtmltopdf not installed here), largest
  single maintenance risk, deliberately deferred (D-09).
- Automatic scheduler (`Scheduler.php`) keeps its own conflict logic;
  only manual scheduling was extracted.
- Students enrolment/rollover logic not extracted.
- PostgreSQL path unexercised: all verification is MariaDB/MySQL;
  dual-schema drift risk remains for any future schema change.
- Code coverage not measured (no Xdebug/PCOV in this environment);
  coverage-equivalent statement is in `Baseline_Metrics.md`.
- No unique constraint prevents duplicate
  `student_report_card_grades` rows for the same
  student/course-period/marking-period; the adapter map would
  collapse duplicates. Normal upsert keeps one row; recorded as a
  data-integrity limitation, not fixed (schema change out of scope).
- Database-resident logic (`credit()`, class-rank procedure,
  triggers) remains split between PHP and SQL by design.
- Demo-laptop setup, team repository/tags, README clean-checkout
  30-minute test (T8) and effort actuals (T9) are pending.
- Surprise Change Request: resolved 31 Dec 2026 — instructor
  permitted self-selection; brief C8 audit trail implemented,
  CT-15…CT-22 8/8 pass, characterization gate re-run 14/14 identical
  with golden unchanged, 38 audit rows verified in the test
  database. See `SCR_Implementation_Report.md`.

## 6. Threats to validity

- **Seed realism:** characterization pins behaviour on a deterministic
  seeded dataset, not production data. Edge cases outside the seed
  (dirty data, orphan records, unusual configuration) are not proven
  identical; supplementary boundary checks cover only the paths they
  name.
- **Single database engine:** MariaDB only. PostgreSQL dialect
  branches in adapters were preserved textually but not executed.
- **HTML not compared:** goldens compare normalized values/DB state,
  so a purely cosmetic rendering change would not be caught; smoke
  tests check pages render, not pixel equality.
- **Metric methods:** coupling/duplication figures are pattern counts
  with stated methods, not a full static-analysis call graph; they
  are comparable before/after because the method did not change.
- **Environment:** verification ran in Muse's Ubuntu environment
  (PHP 8.3.6, MariaDB 10.11.14), not yet on the demo laptop.
- **Effort evidence:** person-hour actuals are not yet logged, so
  economics variance cannot yet be verified (T9).
