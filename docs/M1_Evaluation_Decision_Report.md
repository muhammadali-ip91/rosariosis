# M1 — Evaluation and Decision Report: RosarioSIS

COMP-473 Software Re-engineering CCP, Dr. Rashid Naseem, Fall 2026.
Team of 3: Muhammad Ali, Hamza Rafique Awan, Ubaid Ullah Khan.
Report date: 30 December 2026. The brief's M1 window was 9–15 November
2026; this report is therefore late evidence with its real date, not a
backdated submission. Department late policy remains unconfirmed.

System approved by Dr. Rashid Naseem by email on 30 December 2026 at
8:00 AM. Baseline commit measured:
`5eb503245dc40c680c079457bdd7dbf2f4639718`.

## 1. Executive decision

**Decision: Reengineer incrementally.**

RosarioSIS has enough continuing business value to justify keeping its
behaviour and data model, but the frozen Academic Performance Core is
procedural, untested and difficult to change safely. Freezing would
preserve the maintenance problem. Replacement or redevelopment would
discard years of school-specific rules and create unacceptable
behaviour/data risk inside the CCP timetable. Wrapping alone would hide
the interface without repairing the calculation logic that most needs
change. Incremental reengineering is therefore the only option that
protects current behaviour while measurably improving maintainability.

The transformation boundary is the frozen 29-file core across Students,
Scheduling, Attendance, Grades and Eligibility: **9,624 code lines**,
11,380 non-empty lines, **0 classes**, **35 global statements**, 90
functions and **13 functions over 100 lines**. The whole measured PHP
codebase is 96,977 lines including vendored libraries; `modules/` alone
is 56,736 lines.

## 2. System characterization

RosarioSIS is a web-based Student Information System for school
administration. The verified local installation is version 13.1 and
exposes student records, scheduling, grades, attendance, eligibility,
users, discipline, accounting, student billing, food service and
resources. It began as a fork of Centre/SIS in 2013 and is released
under GPL-2.0. The stack is PHP with PostgreSQL or MySQL/MariaDB.

For this CCP the relevant legacy type is a **business-critical,
database-centred, procedural web information system**:

- Business rules are embedded in page scripts, include files, SQL,
  database routines/triggers and configuration values.
- The five core modules interact through shared identifiers and tables,
  especially student, school year, school, course period and marking
  period.
- The core has no classes, so domain concepts such as enrolment,
  schedule conflict, attendance aggregation, final-grade calculation and
  eligibility evaluation exist as procedures and arrays rather than
  explicit objects.
- The system is actively maintained upstream. The legacy case therefore
  does **not** rest on abandonment or unsupported technology; it rests
  on missing tests, coupling, long routines, duplicated logic and
  hard-to-trace rules.
- Passwords already use bcrypt, so weak password storage is not claimed
  as a symptom.

### Verified baseline evidence

| Evidence | Measured / verified result |
|---|---|
| Whole PHP codebase | 96,977 lines including vendored libraries |
| `modules/` | 56,736 lines |
| Frozen core | 29 files, 5 modules, 9,624 code lines |
| Frozen-core classes | 0 |
| Frozen-core global statements | 35 |
| Whole-codebase global statements | 516 |
| Frozen-core functions | 90 |
| Frozen-core functions over 100 lines | 13 |
| Whole-codebase functions over 100 lines | 108 |
| Longest frozen-core routine | `ReportCardsGenerate()`, 806 physical lines |
| Automated tests found | 0 |
| SQL schemas maintained in parallel | PostgreSQL and MySQL/MariaDB, 95 `CREATE TABLE` statements each when checked |
| Local run | PHP 8.3.6 + MariaDB 10.11.14; installer success; diagnostic properly configured |
| Installed database objects | 99 tables, 3 triggers, 6 routines, 4 views |
| Seeded logins verified | Admin, teacher, student, parent |
| Installer seed | 1 school, 1 student, 3 staff/parent users, 0 courses/schedule/attendance/grades |

The local run was verified in Muse's Ubuntu environment. The team's
demo laptop has not yet been verified, so clean-checkout/demo readiness
is not claimed complete.

## 3. Business value assessment

Business value is assessed separately from code quality. A system can
be valuable and still be technically hard to maintain; RosarioSIS is
exactly that case.

### 3.1 Value drivers

1. **Operational centrality.** Enrolment, scheduling, attendance,
   grades and eligibility are daily school processes. Errors affect
   student records, teacher workload, report cards and activity
   eligibility, so behaviour preservation has real value.
2. **Accumulated domain rules.** Marking-period hierarchy, weighted and
   unweighted grade calculation, credit earned, attendance minutes,
   schedule conflicts and eligibility codes encode years of school
   practice. Rewriting them from interviews alone would lose edge cases.
3. **Role coverage.** Administrator, teacher, student and parent views
   already exist and were verified locally. A replacement would need to
   recreate permissions and workflows, not only calculations.
4. **Data continuity.** The installed schema contains 99 tables. Even
   though the CCP seed is small, a real school's historical enrolment,
   attendance and grade data would make migration risky.
5. **Open-source modifiability.** GPL-2.0 permits the team to inspect,
   modify and redistribute under licence conditions. This makes
   reengineering legally and practically feasible.
6. **Explainability.** The school domain is understandable to the team
   and examiners, allowing viva discussion to focus on reengineering
   decisions rather than obscure domain reconstruction.

### 3.2 Business-value risks if changed badly

- A silent grade or GPA change can alter report cards, class rank,
  credit earned and eligibility.
- A scheduling change can double-book students or exceed section seats.
- An attendance aggregation change can misstate daily presence and
  report-card absences.
- An enrolment change can create overlapping records or lose next-year
  rollover behaviour.
- A database migration error can corrupt historical records even when
  screens appear to work.

These risks argue against a big-bang rewrite and for characterization
tests before transformation.

### 3.3 Value conclusion

**Business value: high.** The system supports core school operations,
contains valuable accumulated rules and remains runnable on a modern
PHP/MariaDB stack. The correct strategy is to preserve its behaviour
and data while improving the internal design of the highest-risk core.

## 4. Technical quality assessment

### 4.1 Strengths

- Runs on PHP 8.3.6 with MariaDB 10.11.14 in the verified environment.
- Supports both PostgreSQL and MySQL/MariaDB.
- Has a recognizable module structure and a central request/bootstrap
  path.
- Uses bcrypt for passwords.
- Installer creates the schema and template users; diagnostic page
  confirms configuration.
- Recent upstream maintenance means the platform is not obsolete.

### 4.2 Maintenance problems

| Problem | Evidence | Maintenance consequence |
|---|---|---|
| No automated safety net | 0 automated tests found | Every refactoring is unverified until manual testing |
| Procedural core | 0 classes in 29 frozen files | Rules have no explicit domain objects or encapsulated invariants |
| Global/session coupling | 35 globals in core; 516 in whole codebase | Behaviour depends on request/session state and is hard to unit test |
| Long routines | 13 core functions over 100 lines; longest 806 lines | High comprehension cost and regression risk |
| Mixed responsibilities | Page scripts combine request handling, SQL, rules and HTML | A display change can break calculation or persistence |
| Duplicated calculation logic | Gradebook points are aggregated in both final-grade and eligibility paths | The same rule can drift and produce inconsistent outcomes |
| Duplicated schema artefacts | Two hand-maintained 95-table SQL schemas | Schema changes must be repeated and can diverge |
| Configuration-driven rules | Gradebook, eligibility, attendance and class-rank behaviour depend on config values | Behaviour cannot be understood from code alone |
| Database-hidden logic | 3 triggers and 6 routines installed; class rank calls a database procedure | Static PHP reading alone misses behaviour |
| SQL string construction | Core code builds many SQL statements by concatenation, with inconsistent casting/escaping patterns | Security review and refactoring require careful tracing |
| Date dependence | Attendance and eligibility use current date/week windows | Tests can become non-deterministic unless dates are pinned |
| Vendored libraries | About 7.4K lines of third-party code in `classes/` | Dependency updates and security ownership are unclear |

### 4.3 Technical-quality conclusion

**Technical quality: low to moderate.** The platform and module
boundaries are serviceable, but the core's internal design is not safe
to change at speed. The highest-value improvement is not a visual
redesign; it is extracting calculation/policy logic into testable
object-oriented services while keeping existing entry points and data
behaviour stable.

## 5. Stakeholder analysis

| Stakeholder group | Primary needs | What failure looks like |
|---|---|---|
| School administrators / office staff | Correct enrolment, scheduling, reports, rollover and auditability | Wrong student placement, duplicate enrolment, incorrect report cards |
| Teachers | Fast attendance, grade entry, eligibility entry and predictable calculations | Extra manual checking, disputed grades, missed eligibility deadlines |
| Students and parents | Accurate grades, attendance, schedule and eligibility visibility | Loss of trust, appeals, incorrect activity participation |
| Maintainers / developers | Understandable rules, tests, small change surfaces, safe refactoring | Fear of change, regressions, duplicated fixes |
| Operations / IT | Reproducible install, database integrity, backup/rollback, offline demo reliability | Failed deployment, data loss, unrecoverable migration |
| Security / compliance | Role separation, no cross-roster data assignment, safe handling of student data | Privacy breach, unauthorized grade/eligibility changes |

### 5.1 Conflict register

#### Conflict 1 — Preserve exact behaviour vs improve design

- **Tension:** Teachers and administrators need grade, attendance and
  eligibility results to remain stable; maintainers need to restructure
  the code that produces those results.
- **Decision:** Characterization tests first; extract services behind
  existing entry points; no intentional behaviour change inside a
  refactoring increment.
- **Trade-off accepted:** Slower initial progress and some legacy quirks
  remain until separately classified as defects.
- **Evidence of resolution:** At least 95% identical characterization
  results after every increment, with every difference classified.

#### Conflict 2 — Continuity vs modernization

- **Tension:** Operations needs the system runnable after every step;
  maintainers want object-oriented design rather than procedural page
  scripts.
- **Decision:** Incremental strangler migration, one calculation/policy
  service at a time, with tagged runnable increments.
- **Trade-off accepted:** Old and new designs coexist during the CCP;
  the whole system is not converted.
- **Evidence of resolution:** Clean run/login check and regression suite
  at `baseline`, `increment-1`, `increment-2` and `increment-3`.

#### Conflict 3 — Understand fully vs stay within effort budget

- **Tension:** Complete recovery of a 96,977-line system is impossible
  in the available period; changing an ununderstood core is unsafe.
- **Decision:** Freeze a 9,624-line interacting core and recover that
  deeply; treat outside modules as context unless a dependency crosses
  the boundary.
- **Trade-off accepted:** Residual problems outside the core remain and
  must be listed honestly.
- **Evidence of resolution:** Recovery package traces rules to frozen
  files/lines; exclusions are explicit in the scope freeze.

#### Conflict 4 — Teacher convenience vs correctness/security

- **Tension:** Teachers want bulk entry and automatic eligibility from
  gradebook grades; administrators/security need roster boundaries and
  auditable manual overrides.
- **Decision:** Preserve automatic calculation and manual entry, but
  characterize roster scoping and completion behaviour before changing
  either path.
- **Trade-off accepted:** More test scenarios around course-period and
  student identity; no shortcut that bypasses roster checks.
- **Evidence of resolution:** Scenarios cover eligible, borderline,
  failing and incomplete outcomes plus manual save behaviour.

#### Conflict 5 — Data integrity vs schema improvement

- **Tension:** Maintainers may want schema cleanup; operations and
  administrators cannot tolerate silent record loss.
- **Decision:** No schema change without before/after counts, sampled
  value comparison or checksums, and a tested rollback.
- **Trade-off accepted:** Some duplicated or awkward schema structures
  may remain if the benefit does not justify migration risk.
- **Evidence of resolution:** Data reconciliation report for any
  restructured/migrated store.

#### Conflict 6 — Demo speed vs honest evidence

- **Tension:** The compressed timetable rewards quick claims;
  examiners require reproducible evidence and individual accountability.
- **Decision:** Real dates, measured numbers, no fabricated teammate
  contributions, and explicit unconfirmed items.
- **Trade-off accepted:** Late-milestone and contribution risks remain
  visible rather than being hidden.
- **Evidence of resolution:** Decision/effort/AI-use logs and Git
  history with real authorship.

## 6. Options analysis

Options are judged against behaviour preservation, data risk, effort,
maintainability gain, demo reproducibility and CCP evidence value.
Scores below are qualitative analysis, not measured facts.

| Option | Benefits | Costs / risks | Verdict |
|---|---|---|---|
| **Freeze** | Lowest immediate change risk; no migration; current behaviour preserved | Zero tests, globals, long routines and duplicated rules remain; fails transformation purpose | Reject |
| **Replace** with another SIS/product | Could obtain a newer product and vendor support | Data migration, retraining, feature mismatch, licence/hosting uncertainty; accumulated rules may not map | Reject for this CCP |
| **Redevelop** from scratch | Clean OO design and modern stack | Highest effort and behaviour-loss risk; must recreate 99-table data model, roles, reports and edge cases; unrealistic in timetable | Reject |
| **Reengineer incrementally** | Preserves behaviour/data; targets worst core; measurable before/after; runnable after each increment | Requires characterization seed, careful extraction and coexistence of old/new code | **Select** |
| **Wrap** with API/UI layer | Can modernize access without touching internals; useful for integration | Calculation logic remains procedural and untested; wrapping alone does not satisfy OO migration | Reject as sole strategy; possible future complement |

### 6.1 Why reengineering wins

1. The business rules are valuable and already encoded.
2. The technical problems are localized enough to improve measurably.
3. The core is large enough for the brief but small enough to recover.
4. Existing entry points provide seams for strangler extraction.
5. Characterization tests can prove behaviour preservation.
6. Three increments can each deliver a visible design improvement
   without a big-bang cutover.

## 7. Reengineering objectives and measurable targets

Targets are set against the verified baseline. A missed target must be
analysed, not hidden.

| ID | Objective | Baseline | Target | Measurement |
|---|---|---:|---:|---|
| T1 | Behaviour preservation | 0 automated tests | At least 14 characterization scenarios; 100% pass on untouched baseline; at least 95% identical after each increment | One-command suite output per tag |
| T2 | OO migration | 0 classes in frozen core | At least 3 extracted calculation/policy services used by existing entry points | Code inspection + regression evidence |
| T3 | Reduce global coupling in touched core | 35 global statements | No more than 28 global statements in frozen core, and 0 direct global/session reads inside extracted services | Same measurement script before/after |
| T4 | Reduce long-routine risk | 13 functions over 100 lines; longest 806 | No more than 10 functions over 100 lines in frozen core, or a documented reason if report generation remains untouched | Function-span measurement |
| T5 | Remove duplicated rule logic | Gradebook aggregation implemented in final-grade and eligibility paths | One shared calculation path for the extracted rule, with both callers characterized | Call-site inspection + identical outputs |
| T6 | Address distinct smells | Long method, global state, duplicated logic, mixed responsibilities, hard-coded/config-hidden rules | At least 5 distinct smell types addressed across 3 increments | Increment reports |
| T7 | Data integrity | Installer creates 99 tables; no reconciliation evidence yet | 100% record-count reconciliation and sampled/checksum comparison for any migrated/restructured data; rollback tested | Reconciliation report |
| T8 | Reproducibility | Local run verified in Muse Ubuntu; demo laptop unverified | Reviewer clone-to-running system + tests within 30 minutes from README | Timed clean-checkout check |
| T9 | Effort control | Proposed budget 135 person-hours, team confirmation pending | Actual effort logged; variance explained if overrun exceeds 20% | Effort log vs budget |
| T10 | Residual honesty | Maintenance problems listed in this report | Final residual-problem list distinguishes fixed, partly fixed and untouched problems | Verification report |

Target T3/T4 are deliberately modest. Deleting lines or splitting
functions cosmetically to hit a number would not prove better design;
the increment reports must show reduced coupling or clearer
responsibilities as well.

## 8. Baseline maintenance-problem diagnosis

The core's central maintenance problem is **change amplification**:
one academic rule can require edits in a page script, an include file,
configuration, SQL and a database routine, with no automated test to
show whether another module changed behaviour.

Examples:

- Final-grade calculation depends on teacher gradebook configuration,
  assignment types, marking-period hierarchy, grade scale and database
  credit logic.
- Eligibility repeats gradebook aggregation instead of reusing the
  final-grade calculation path.
- Attendance daily state depends on schedule, course-period attendance
  flags, school periods, calendar minutes and attendance codes.
- Report-card generation combines grades, GPA, comments, absences and
  tardies in an 806-line routine.
- Class-rank calculation is triggered through configuration state and
  executed by a database procedure, so PHP-only inspection is
  incomplete.

The Delta should therefore introduce explicit services for calculation
and policy decisions, with database access and request/session handling
kept at the boundary. Exact service boundaries belong to WS4 after the
recovery package and characterization seed are complete.

## 9. Risks and mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| Characterization seed is unrealistic | Tests pass but miss real edge cases | Seed courses, periods, schedule, attendance, assignments, grades and eligibility boundary cases |
| Date-dependent behaviour | Flaky golden outputs | Pin school dates/marking periods; document current-date paths |
| Demo laptop setup differs | Live demo failure | Repeat install/diagnostic/login checks on demo laptop; keep backup snapshot |
| Selected-files core challenged | Scope/marks risk | Frozen list, measured size, whole-module counts retained; seek explicit instructor confirmation |
| Late M0–M3 policy unknown | Up to 60 milestone marks affected | Produce full-quality evidence with real dates; protect M4/M5; ask instructor |
| Surprise Change Request unconfirmed | C8 evidence gap | Do not invent it; prepare impact-analysis capacity and ask instructor |
| Teammate roles/GitHub unconfirmed | Contribution-factor risk | Attach only real GitHub accounts; no fabricated commits or authorship |
| Extraction changes rounding/null behaviour | Grade/eligibility regression | Boundary scenarios for null, zero, extra credit, weighted and unweighted cases |

## 10. Decision record

- **Selected option:** Incremental reengineering.
- **Scope:** Frozen Academic Performance Core, 29 files, 9,624 code
  lines.
- **Strategy:** Characterization first, then strangler extraction of
  calculation/policy services behind existing procedural entry points.
- **Non-goals:** Full rewrite, visual redesign, converting all modules,
  changing business rules silently, or claiming demo-laptop readiness
  before verification.
- **Success proof:** Runnable tagged increments, at least 95% identical
  characterization results, three metric families measured against
  baseline, data reconciliation, and an honest residual-problem list.

## 11. Unconfirmed items

- Department late policy for M0–M3 and required submission format.
- Whether the instructor explicitly accepts the selected-files core
  definition; approval to proceed with RosarioSIS is confirmed, but the
  separate core question was not answered in the approval email.
- Surprise Change Request type/content and whether it still applies.
- Hamza Rafique Awan's and Ubaid Ullah Khan's registration numbers,
  roles, GitHub accounts and person-hour agreement.
- Demo laptop owner, installed PHP/MariaDB versions and offline run.
- Exact M5 presentation/demo date inside 4–17 January 2027.
