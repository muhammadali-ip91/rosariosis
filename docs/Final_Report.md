# Reengineering a Business-Critical Legacy System Under Conflicting Constraints

## RosarioSIS Academic Performance Core

**Course:** COMP-473 — Software Re-engineering

**Instructor:** Dr. Rashid Naseem

**Semester:** Fall 2026

**Institution:** Pak-Austria Fachhochschule: Institute of Applied Sciences and Technology (PAF-IAST), Haripur

**School:** School of Computing Sciences

| Member | Registration number |
|---|---|
| Muhammad Ali | B23F0001SE004 |
| Hamza Rafique Awan | B23F0001SE024 |
| Ubaid Ullah Khan | B23F0241SE042 |

**Report date:** 30 December 2026

**Final milestone window (M5):** 4–17 January 2027 (exact presentation/demo date to be confirmed)

> Team registration numbers were confirmed by Muhammad Ali on
> 30 December 2026.

---

## Abstract

This report describes the reengineering of RosarioSIS, an open-source
Student Information System used by real schools, for the COMP-473
Complex Computing Problem. The team selected RosarioSIS after cloning
and measuring seven candidate legacy systems, and the selection was
approved by the instructor on 30 December 2026. The in-scope core was
frozen as 29 PHP files across five interacting modules — Students,
Scheduling, Attendance, Grades and Eligibility — measuring 9,624 code
lines with zero classes, 35 global statements and 13 functions over
100 lines. Business value and technical quality were assessed
separately: the system is valuable because it encodes years of school
rules, but its procedural core had no automated tests, duplicated
calculation logic and heavy global/session coupling. The team decided
to reengineer incrementally rather than freeze, replace, redevelop or
wrap the system.

Before changing any code, the team recovered the architecture, data
model and 15 business rules traced to exact files and lines, and built
a golden-master characterization suite of 14 scenarios captured from
the untouched system. Three transformation increments then extracted
six pure object-oriented services — gradebook calculation, eligibility
evaluation, attendance daily calculation, scheduling conflict
checking, semester final-grade calculation and credit policy — behind
the existing procedural entry points, addressing seven distinct smell
types with no database schema change in any of the three increments
(the SCR audit trail later added one new table, `audit_log`; see
Appendix D). After every increment the
characterization suite gave 14/14 identical results (100%, above the
brief's 95% requirement), derived-data counts and checksums matched,
and a rollback sequence was executed and verified byte-identical in
both directions. Two numeric targets were missed honestly: core
globals fell from 35 to 33 against a target of at most 28, and
functions over 100 lines fell from 13 to 12 against a target of at
most 10; both misses are analysed rather than hidden. The declared
effort budget is 135 person-hours; actual hours were not yet logged
when this report was prepared, so effort variance is reported as not
yet evaluable instead of being invented. Update 31 December 2026:
the instructor confirmed no formal late policy with consolidated
submission, accepted the 29 selected files, and permitted a
self-selected Surprise Change Request; the team implemented a brief
C8 audit trail (gate still 14/14 identical, new scenarios 8/8).
Demo-laptop verification and teammate review commits remain pending
and are stated as such.

**Keywords:** software reengineering, legacy system, characterization
tests, strangler migration, refactoring, object-oriented migration,
behaviour preservation

---

## Contents

1. Introduction
2. System Selection (M0)
3. Evaluation and Decision (M1)
4. Recovery (M2, WS2)
5. Characterization Safety Net and Baseline Metrics (M2, WS3)
6. Delta Design and Reengineering Plan (M2, WS4)
7. Transformation Increments (M3–M4, WS5)
8. Verification and Quality (M4, WS6)
9. Economics and Effort (M4, WS7)
10. Residual Debt and Limitations
11. Conclusion
12. References

- Appendix A. Evidence Index
- Appendix B. Decision Log Summary
- Appendix C. Pending Items Before Submission

---

## 1. Introduction

### 1.1 The problem

The COMP-473 Complex Computing Problem asks a team of three or four
students to reengineer a real, business-critical legacy system under
conflicting constraints. Users cannot tolerate disruption, management
will not pay for a full rewrite, operations want a modern platform,
security wants weaknesses closed, and maintainers want to change the
system without fear. The team must evaluate the system and decide
whether to freeze, replace, redevelop, reengineer or wrap it; recover
its architecture, design, data and hidden business rules; protect its
behaviour with tests before changing anything; transform it increment
by increment into a measurably better object-oriented form; prove with
before-and-after evidence that the result is better; and justify the
effort technically and economically before handing it over.

The brief binds the work with eight constraints: at least 95% of
characterization tests must give identical results before and after
(C1); the system must remain runnable after every increment (C2);
migrated data needs reconciliation and rollback (C3); effort is
declared in person-hours and variance reported (C4); at least three
quality-metric families are measured against baseline and targets
(C5); every change traces to an objective, finding or stakeholder
need through a decision log (C6); a reviewer must clone, build, run
and test within 30 minutes from the README (C7); and a Surprise Change
Request (SCR) is assigned mid-project (C8).

### 1.2 Team, timeline and honest dating

The team is Muhammad Ali, Hamza Rafique Awan and Ubaid Ullah Khan.
Work started from scratch on 29–30 December 2026, after the M0–M3
milestone windows (26 October – 20 December 2026) had already passed
and while the M4 window (28 December 2026 – 3 January 2027) was open.
All evidence in this report carries real dates; nothing is backdated
to the earlier windows. On 31 December 2026 the instructor replied:
no formal late policy and consolidated submission permitted; the
team may independently select and implement an appropriate Surprise
Change Request; the 29 selected files are acceptable; separate
M0–M4 documents are to be submitted together electronically or in
print, with final instructions to follow. The final
milestone M5 (final report, repository freeze, handover, 15-minute
presentation and 10-minute live demo) falls in 4–17 January 2027.

Proposed workstream ownership, still to be confirmed by the members,
is: Muhammad Ali — WS1 Evaluate, WS4 Plan the Delta, WS7 Justify and
hand over; Hamza Rafique Awan — WS2 Recover, WS5 Transform; Ubaid
Ullah Khan — WS3 Safety net, WS6 Verify. Every member is expected to
contribute to every workstream and to explain their own workstream in
the viva. No contribution is fabricated in this report: where a
member's role or GitHub account is unconfirmed,
it is marked as such.

### 1.3 AI assistance disclosure

AI assistance (Muse) was used under Muhammad Ali's direction for
candidate measurement, document drafting, implementation and
verification. This is disclosed here and in the economics report, and
belongs in the repository AI-use log when the team repository is
created. All reported numbers were measured from the actual code and
database, and all test results were produced by running the suite;
no result, log or metric was invented.

### 1.4 Report structure

Sections 2–9 follow the seven workstreams and milestones in order:
selection, evaluation, recovery, safety net, Delta plan,
transformation, verification and economics. Section 10 lists what is
still wrong. Appendix A indexes the evidence files behind every
claim, Appendix B summarises the decision log, and Appendix C lists
the pending items that must be closed before submission.

---

## 2. System Selection (M0)

### 2.1 Candidate research

Six candidate systems were cloned and measured directly on
29 December 2026 — Roundup, MyBB, Askbot, osTicket, MantisBT and
Trac — recording source size, test size, largest files and routines,
global statements, licence and whether each system could be run.
RosarioSIS was then measured the same way and compared head-to-head
with MyBB, the strongest alternative. MyBB was stronger on age (2002)
and demo safety (its installer was verified and it has an SQLite
driver), but a forum domain offers weaker business rules and weaker
stakeholder conflict. RosarioSIS was selected because a school system
has real conflicting stakeholders, rich recoverable rules (grades,
GPA, attendance, eligibility, scheduling conflicts, marking periods),
clean legacy-symptom evidence, modules that map naturally to
increments, and a domain the team can explain in viva. The accepted
cost is that a local demo needs MariaDB or PostgreSQL with
configuration and database installation.

RosarioSIS is an open-source Student Information System (student
records, scheduling, attendance, grades, eligibility, discipline,
accounting, student billing, food service and resources). It began as
a fork of Centre/SIS in 2013, originally for Colombia's Nuestra
Señora del Rosario school, and is now used by schools internationally.
The stack is PHP with PostgreSQL or MySQL/MariaDB, the licence is
GPL-2.0, and the verified local version is 13.1. Dr. Rashid Naseem
approved RosarioSIS by email on 30 December 2026 at 8:00 AM, stating
the justification was sufficient to proceed.

### 2.2 Eligibility against the brief

| ID | Criterion | Evidence | Status |
|---|---|---|---|
| E1 | Real and runnable | Hosted demo v13.1 verified read-only 29 Dec; local run verified 30 Dec (PHP 8.3.6, MariaDB 10.11.14, installer success, diagnostic properly configured, admin/teacher/student/parent logins). Demo laptop unverified | Met in verification environment; demo-laptop check pending |
| E2 | At least 20 KLOC overall; core at least 8 KLOC (team of 3) across at least 5 modules | 96,977 PHP lines including vendored libraries; modules/ alone 56,736. Frozen core 29 files, 9,624 code lines, 5 modules | Met |
| E3 | At least 4 legacy symptoms with proof | Six evidenced in Section 2.3 | Met |
| E4 | Object-oriented path | Core is procedural (0 classes); migrated to OO services | Met |
| E5 | History over several years | Forked 2013; actively maintained | Met |
| E6 | Rights | GPL-2.0; no confidential data | Met |
| E7 | Not a toy | Production system used by real schools since 2013 | Met |
| E8 | Uniqueness | Approved for this team 30 Dec 2026 | Met |

### 2.3 Legacy symptoms with proof

Six of the brief's eight symptoms are evidenced by measurement:

1. **No automated tests.** Zero automated tests were found in the
   clone. Every change was unverifiable before this project.
2. **High coupling / global state.** 516 global statements across the
   codebase; 35 in the frozen core alone.
3. **Very large routines.** 108 functions over 100 lines in the whole
   codebase; the largest measured were ListOutput() at 861 lines and
   ReportCardsGenerate() at 806 lines in the frozen core.
4. **Duplicated logic.** Two parallel hand-maintained SQL schemas
   (PostgreSQL and MySQL), each with 95 CREATE TABLE statements, plus
   duplicated gradebook aggregation found during recovery.
5. **Hard-coded configuration and business rules.** Rules are embedded
   in procedural module code and configuration values rather than
   testable policy objects.
6. **Vendored third-party code in-tree.** About 7.4K lines of
   libraries (PHPMailer, Parsedown, PhpMyAdmin, Markdownify) live
   inside the repository.

Two symptoms are honestly not claimed: passwords already use bcrypt,
so there is no weak-password symptom, and the system is actively
maintained, so it is not abandoned or unsupported technology.

### 2.4 The frozen in-scope core

An early proposed core of Grades, Attendance and Eligibility was
corrected because three modules fail the brief's at-least-five-modules
rule. The Academic Performance Core is Students, Scheduling,
Attendance, Grades and Eligibility — one interacting chain:
Student, then Enrolment, then Schedule, then Attendance and Grades,
then Report Card and Eligibility. The exact 29-file core was frozen
on 30 December 2026 at upstream commit
5eb503245dc40c680c079457bdd7dbf2f4639718 and measured with a
documented method (code lines exclude blank and comment-only lines):

| Module | Files | Code lines | Globals | Functions | Functions over 100 lines |
|---|---:|---:|---:|---:|---:|
| Students | 5 | 1,320 | 1 | 3 | 2 |
| Scheduling | 4 | 1,711 | 11 | 24 | 3 |
| Attendance | 7 | 1,912 | 9 | 18 | 0 |
| Grades | 7 | 3,872 | 9 | 38 | 8 |
| Eligibility | 6 | 809 | 5 | 7 | 0 |
| **Frozen core** | **29** | **9,624** | **35** | **90** | **13** |

The core clears the 8,000-line team-of-three minimum by 1,624 lines
(about 20%). Whole-module counts are much larger (for example Grades
14,608 non-empty lines across 32 files), so the core is explicitly a
selected-files subset; whole-repository counts are never quoted as
core size. The instructor explicitly accepted the 29 selected files
on 31 December 2026.

### 2.5 Local run verification

On 30 December 2026 RosarioSIS 13.1 was installed locally with PHP
8.3.6 and MariaDB 10.11.14. The installer returned success, creating
99 tables, 3 triggers, 6 routines and 4 views; the diagnostic page
reported the installation properly configured; and admin (including
first-login password change), teacher, student and parent accounts
all logged in. The installer seed is minimal — one school, one
student, three staff/parent users, zero courses, schedule, attendance
or grades — which is why the characterization suite needed a scripted
academic seed. This verification was in the team's Ubuntu
environment, not yet on the actual demo laptop.

---

## 3. Evaluation and Decision (M1)

### 3.1 Business value

Business value is assessed separately from code quality. RosarioSIS
has **high business value**: enrolment, scheduling, attendance,
grades and eligibility are daily school processes; the code encodes
years of school practice (marking-period hierarchy, weighted and
unweighted grade calculation, credit earned, attendance minutes,
schedule conflicts, eligibility codes); administrator, teacher,
student and parent roles already exist; the 99-table data model holds
historical records that would make migration risky; and GPL-2.0 makes
inspection and modification legal. A silent grade or GPA change can
alter report cards, class rank, credit and eligibility, which argues
against any big-bang rewrite.

### 3.2 Technical quality

Technical quality is **low to moderate**. Strengths: it runs on a
modern PHP/MariaDB stack, supports two database engines, has a
recognizable module structure, uses bcrypt, and is actively
maintained. Maintenance problems, each with evidence, include: zero
automated tests; a procedural core with zero classes; 35 core global
statements and heavy session/request coupling; 13 core functions over
100 lines with the longest at 806; page scripts mixing request
handling, SQL, rules and HTML; gradebook aggregation duplicated in
final-grade and eligibility paths; two hand-maintained schemas;
configuration-driven rules; logic hidden in database triggers and
routines; SQL built by string concatenation; current-date
dependence; and vendored libraries. The central problem is change
amplification: one academic rule can require edits in a page script,
an include file, configuration, SQL and a database routine, with no
test to show whether another module changed behaviour.

### 3.3 Stakeholders and conflicts

Six stakeholder groups were analysed: school administrators, teachers,
students and parents, maintainers, operations/IT, and
security/compliance. Six conflicts were recorded with decisions and
accepted trade-offs:

1. **Preserve exact behaviour vs improve design** — characterization
   tests first; extract behind existing entry points; legacy quirks
   remain until classified as defects.
2. **Continuity vs modernization** — incremental strangler migration;
   old and new designs coexist during the project.
3. **Understand fully vs stay within budget** — freeze and recover a
   9,624-line core deeply; outside modules are context, and residual
   problems are listed honestly.
4. **Teacher convenience vs correctness/security** — preserve
   automatic eligibility and manual entry, but characterize roster
   scoping before changing either path.
5. **Data integrity vs schema improvement** — no schema change
   without reconciliation and tested rollback; in the event, the
   three transformation increments made no schema change at all, and
   the only schema addition in the project is the SCR audit trail's
   new `audit_log` table (Appendix D), with its own migration,
   reconciliation and tested rollback.
6. **Demo speed vs honest evidence** — real dates, measured numbers,
   no fabricated contributions, explicit unconfirmed items.

### 3.4 Options analysis and decision

| Option | Verdict | Reason |
|---|---|---|
| Freeze | Reject | Preserves zero tests, globals and duplicated rules; fails the transformation purpose |
| Replace | Reject | Data migration, retraining, feature mismatch; accumulated rules may not map |
| Redevelop | Reject | Highest effort and behaviour-loss risk; must recreate a 99-table model, roles, reports and edge cases |
| Reengineer incrementally | **Select** | Preserves behaviour and data, targets the worst core, measurable before/after, runnable after each increment |
| Wrap only | Reject as sole strategy | Modernizes access without repairing untested procedural calculation logic |

### 3.5 Measurable targets

Ten targets (T1–T10) were set against the verified baseline:
behaviour preservation (at least 14 scenarios, at least 95% identical
per increment); at least three extracted services; core globals from
35 to at most 28 with zero global/session reads inside services;
functions over 100 lines from 13 to at most 10 or a documented reason;
one shared gradebook calculation path; at least five distinct smell
types; full data reconciliation with tested rollback;
clone-to-running within 30 minutes; effort logged with variance
explained above 20% overrun; and an honest residual-problem list.
Section 8 reports the final status of each target, including the two
numeric misses.

---

## 4. Recovery (M2, WS2)

### 4.1 Method

Recovery combined static code reading of the frozen files (SQL,
request parameters, configuration reads, function boundaries,
includes), measured structure (sizes, globals, function spans, table
references), and dynamic verification (local installation, diagnostic
check, four role logins). Rules were recovered from code and schema;
the characterization seed later exercised them with realistic
academic data.

### 4.2 Architecture view

RosarioSIS is a classic page-controller web application. The browser
reaches index.php for login, then Modules.php with a module program
name; Warehouse.php bootstraps configuration, database support,
session/user/school/year/marking-period context, shared program
functions and page rendering; the module page script or include file
then reads request/session state, builds SQL, applies the business
rule, writes the database and echoes HTML. Important context — current
user, school, school year, marking period, student or course period,
teacher gradebook configuration, program configuration and current
date — is carried outside function parameters, which is the root of
the coupling problem. The database is not passive: the verified
install has 99 tables, 3 triggers, 6 routines and 4 views, and core
code calls database logic such as the credit() function and the
set_class_rank_mp() procedure. Any extraction therefore had to decide
whether a rule lives in PHP, in SQL, in a database routine, or in all
three.

The five core modules interact in one chain. Students creates and
enrols the student record. Scheduling places the student into course
periods, checks conflicts and calculates filled seats. Attendance
records period attendance and derives daily totals and percentages.
Grades calculates final grades, GPA-related rows, class rank and
report cards. Eligibility uses scheduled course-period gradebook
performance to record passing, borderline, failing or incomplete
codes. One correction from code reading shaped the whole project:
automatic eligibility is gradebook/GPA-driven, while attendance
affects report-card absences. An attendance-only eligibility flip
does not exist in the code and was never claimed; the test plan was
corrected accordingly.

### 4.3 Design view and candidate objects

Grades is the largest and riskiest module (3,872 core code lines),
with calculation, persistence and rendering intertwined. Eligibility
calculation was embedded in a page script. Scheduling conflict logic
existed in manual scheduling, the automatic scheduler and verification
paths. Recovery identified candidate objects — enrolment policy,
schedule conflict checker, seat calculator, attendance daily
calculator, gradebook points calculator, final-grade calculator,
credit policy, eligibility evaluator and report-card assembler — and
concluded that the safest first extractions are pure
decision/calculation units whose inputs can be made explicit, while
report-card assembly is too rendering-heavy for a first increment.

### 4.4 Data model

The recovered core entities include schools, students,
student_enrollment, school_marking_periods, courses, course_periods,
school_periods, schedule, schedule_requests, attendance calendars,
codes, period and day records, gradebook assignment types,
assignments and grades, report-card grade scales and saved grades,
transcript grades, eligibility records and activities, and
configuration tables. Most queries scope by school year, school,
student, course period, marking period and school date; dropping one
scope field can leak or overwrite another period's data. Source data
(enrolment, schedule, period attendance, gradebook points) was
distinguished from derived data (daily attendance state, final-grade
percent and letter, semester grade, credit earned, eligibility code,
report-card GPA and absences). Derived data became the
characterization target because inputs and outputs can be compared
exactly before and after extraction. The highest-risk shared
dependency is course_periods, connecting teacher, calendar, marking
period, grade scale, seats and attendance behaviour.

### 4.5 Business-rule catalogue

Fifteen business rules were recovered and traced to exact files and
line ranges at the baseline commit. In summary:

| ID | Rule |
|---|---|
| BR-01 | A student cannot be enrolled twice on the same date |
| BR-02 | Next-year enrolment has explicit eligibility conditions |
| BR-03 | Manual scheduling warns on full, duplicate and period conflicts; exact duplicate course period is refused |
| BR-04 | Filled seats are the maximum daily scheduled count in range |
| BR-05 | Automatic scheduling respects seats and existing period conflicts |
| BR-06 | Daily attendance state is full (1.0), half (.5) or zero (0.0) from minutes present |
| BR-07 | Attendance percentage uses derived daily state, guarded against zero denominator |
| BR-08 | Quarter/progress final grade aggregates gradebook points by teacher configuration; excused/extra-credit-only gives null N/A; rounded to one decimal and clamped |
| BR-09 | Semester/full-year grade is a configured weighted average of child periods; N/A children are skipped |
| BR-10 | Credit is earned only when weighted GP is non-zero and at or above the grade scale passing GP |
| BR-11 | Eligibility is gradebook-driven with INCOMPLETE, FAILING, BORDERLINE and PASSING codes in that precedence |
| BR-12 | Eligibility entry is time-windowed and roster-scoped |
| BR-13 | Report-card absences sum 1 minus daily state value, so a half day counts 0.5 |
| BR-14 | Class rank is configuration-triggered and executed by a database procedure |
| BR-15 | Ungraded course periods do not produce final grades |

### 4.6 Gap list

Twelve gaps were recorded, including: the corrected eligibility
assumption; the unrealistic installer seed; zero automated tests;
demo-laptop setup unverified; (selected-files core, late policy and
SCR were resolved by the instructor's 31 December 2026 reply);
database-hidden logic; configuration changing behaviour; current-date
dependence; duplicated gradebook aggregation; dual schemas that can
drift; and incomplete team contribution evidence. Each gap had a
required action, and the safety net and Delta plan were built around
closing the closable ones.

---

## 5. Characterization Safety Net and Baseline Metrics (M2, WS3)

### 5.1 Approach

Because upstream RosarioSIS has zero automated tests, the team built
a golden-master characterization suite before changing anything. A
scripted, resettable seed creates a complete academic chain in a
dedicated test database — marking periods, calendar, students,
enrolments, courses, course periods, schedule, attendance codes and
records, gradebook types, assignments and grades, grade scales,
final grades and eligibility boundary cases. Fourteen scenarios
(CT-01 to CT-14) drive the real code — real functions where they
exist, real page requests where logic lives in page scripts — and
compare normalized outputs and database state against golden results
captured from the untouched system. One command runs everything:
php run.php resets, seeds, runs and compares, exiting non-zero on
failure. Normal mode never overwrites the golden file; a separate
capture mode was used once on untouched code. SQL is used only for
state read-back; business logic is not copied into the tests.

The scenarios cover enrolment and overlap refusal, scheduling and
seat counts, scheduling conflicts (warn-and-confirm versus exact
duplicate refusal), attendance daily states and percentage, gradebook
totals (unweighted, weighted, excused/extra-credit N/A, ungraded),
final grades with GPA, class average, rank and credit, report-card
rows and absences, eligibility PASSING/BORDERLINE/FAILING/INCOMPLETE,
a grade change flipping eligibility, attendance not flipping
eligibility, semester calculation with N/A skipped, and the
admin/teacher/parent/student access matrix.

### 5.2 Baseline result

Golden capture and two consecutive normal runs from reset each gave
**14/14 PASS, 100% identical**, in about 3.7 seconds including
database rebuild and seed. The golden file hash remained unchanged by
normal runs. With 14 scenarios, 13/14 would be 92.9% and would fail
the brief's 95% requirement, so the working gate for every increment
was 14/14 identical, with any difference classified as intended
change, defect fixed or regression. No code-coverage percentage is
claimed because neither Xdebug nor PCOV was available; instead, the
suite exercises all five core modules and every calculation path the
increments extract.

### 5.3 Baseline metrics

Four metric families were recorded with explicit, reproducible
methods on the frozen core. Size and complexity: 9,624 code lines, 90
functions, mean span 60.1 lines, median 42, 13 functions over 100
lines, longest 806. Coupling: 35 global statements, 17 session
references, 679 request-superglobal references, 281 database-helper
calls, 497 SQL keywords, 155 echo statements, zero classes.
Duplication: 2,319 duplicate normalized-line occurrences (33.41%, a
textual upper bound), 147 distinct duplicated six-line blocks, two
hand-maintained 95-table schemas, and gradebook aggregation
implemented in both Grades and Eligibility with slightly different
weighting handling. Tests: zero upstream tests; 14 team scenarios;
about 3.7-second one-command runtime; coverage not claimed.

---

## 6. Delta Design and Reengineering Plan (M2, WS4)

### 6.1 Strategy

The Delta uses incremental strangler migration. Calculation and
policy decisions are extracted into object-oriented services under
classes/RosarioSIS/Core/, using the existing Warehouse autoloader and
no new framework or Composer dependency. Existing entry points —
page scripts, procedural functions, URLs, form fields and the
database schema — stay in place and delegate to the services. Page
scripts become thin adapters that read session/request context, run
the existing SQL, build explicit input objects, call one service for
the decision, persist with the existing database helpers and render
the existing HTML and warnings. Old and new code coexist after every
increment, so the system is runnable at every step (C2) and each
increment can be rolled back independently.

Dependency rules keep the design honest: services depend on nothing
in RosarioSIS — no database calls, no session or request reads, no
globals, no current-date reads; every value arrives as an argument.
Adapters own context and persistence and translate between legacy
rows and service inputs. One decision has one home: the old inline
copy is deleted in the same increment that extracts it. Behaviour
preservation beats cleanliness: rounding, null/N/A handling, string
state values, warning order and confirm-versus-refuse semantics are
preserved exactly. Database logic stays in the database; services
compute the PHP-side decision while adapters keep calling the same
database objects. Hidden configuration becomes explicit at the
boundary — for example gradebook weighting flags become a
GradebookConfig value object, and the reporting GP scale is passed as
an argument to the eligibility evaluator.

### 6.2 Service catalogue

Six services and four small value objects were designed:
GradebookPointsCalculator (shared aggregation with explicit
final-grade and eligibility modes, because the two legacy copies were
not identical), EligibilityEvaluator (the four codes in legacy
precedence), AttendanceDailyCalculator (minutes present, full-day
fallback and daily state), ScheduleConflictChecker (full, duplicate
and period warnings in legacy order, with exact-duplicate refusal),
FinalGradeCalculator (semester aggregation and clamp/round policy)
and CreditPolicy (credit-earned decision and full-year precision).
Deliberately not extracted: the 806-line report-card generation
routine and its form routine (rendering-heavy, PDF path
uncharacterized, highest regression risk), enrolment save/rollover,
the automatic scheduler, and the class-rank database procedure. These
are recorded as residual debt rather than silently ignored.

### 6.3 The three increments and rollback

Increment 1 extracts shared gradebook calculation and eligibility
evaluation, where duplication and boundary coverage are strongest.
Increment 2 extracts the attendance daily decision and the scheduling
conflict decision, two small pure decisions in different modules, and
removes one global. Increment 3 extracts semester final-grade
calculation and credit policy, removing the global warning from the
calculation path. Across the three increments, seven distinct smell
types are addressed: duplicated logic, mixed responsibilities,
primitive obsession, hidden configuration/date dependence, global
state, long method and data clumps — above the brief's minimum of
five. Long-method credit is claimed only where a measured function
span actually drops.

No database schema change was made in any of the three
transformation increments. The Delta changes where decisions are
computed, not what is stored, so both installer schemas remained
valid through the increments and no migration risk was taken there.
The single schema addition in the project came later, with the SCR:
one new `audit_log` table (Appendix D).
Reconciliation evidence is still produced for derived data
(counts, checksums and golden sampled values), and rollback is
checkout of the previous increment state, tested as described in
Section 8. Effort was planned inside the declared 135 person-hour
budget, with transformation estimated at 46 hours.

---

## 7. Transformation Increments (M3–M4, WS5)

All three increments were implemented in a working copy on
30 December 2026, ahead of the planned 2/3/6 January targets, each
preceded and followed by full characterization runs. Increment tags
and second-member review remain pending team-repository creation;
each increment state is preserved by its patch and report so it can
be committed and tagged genuinely once GitHub accounts are provided.

### 7.1 Increment 1 — Gradebook calculation and eligibility

GradebookPointsCalculator and EligibilityEvaluator were created with
GradebookConfig and GradebookResult value objects. The final-grade
quarter calculation and the eligibility entry page now delegate
aggregation and the code decision, while queries, letter lookup,
persistence, manual save and rendering stay in the adapters. The two
legacy aggregation copies differed — final grades support assignment
weighting and unweighted sums, eligibility uses category weighting —
so the shared calculator exposes two explicit modes instead of
merging behaviours silently. Behaviour preserved exactly includes
eligibility precedence, null N/A percent, weighted and unweighted
arithmetic, clamping and one-decimal rounding. Result: 14/14
identical before and twice after; gradebook aggregation copies fell
from two to one; functions over 100 lines fell from 13 to 12; core
code lines fell from 9,624 to 9,575; eligibility and report-card
grade counts and checksums matched; teacher login and the touched
Grades/Eligibility pages returned HTTP 200 in smoke checks.

### 7.2 Increment 2 — Attendance and scheduling decisions

AttendanceDailyCalculator and ScheduleConflictChecker were created
with a ScheduleDecision value object. Daily attendance fallback,
minutes-present and state decisions delegate to the calculator;
manual scheduling conflict decisions delegate to the checker, with
warning keys mapped to the existing translated strings in legacy
order and exact-duplicate refusal preserved. The day-overlap rule now
has one home, shared with schedule verification. The DatabaseType
global was removed from the attendance SQL builder in favour of an
explicit argument threaded from the adapter boundary, with a legacy
default so existing callers do not break. Result: 14/14 identical
before and twice after; services reached four; cumulative smell types
reached six; core globals fell from 35 to 34; attendance-day and
schedule counts and checksums matched; Attendance and Scheduling
pages returned HTTP 200. Core code lines barely moved (9,575 to
9,574) because adapter translation offsets extracted code; no
line-reduction claim is made for this increment.

### 7.3 Increment 3 — Final-grade calculation and credit policy

FinalGradeCalculator and CreditPolicy were created with a
SemesterGradeResult value object. Semester/full-year aggregation,
clamp/round policy, full-year precision and the credit-earned
decision delegate to the services. The global warning declaration was
removed from the calculation path; the adapter reproduces the warning
message, configuration link and fail-mode empty return from the
result flag. The database credit() call and upsert are unchanged.
Behaviour preserved exactly includes N/A child skipping, unconfigured
percentages contributing zero rather than N/A, warning checks on N/A
rows, clamping, credit only at or above passing GP, and ungraded
course periods producing no final grades. Eighteen supplementary
direct-service boundary checks also passed. Result: 14/14 identical
before and twice after; six services in total; seven smell types;
core globals fell to 33; report-card grade and transcript counts and
checksums matched; Grades pages returned HTTP 200.

### 7.4 Data reconciliation across increments

No schema change was made in any increment, so reconciliation
across the increments covers derived data rewritten by the touched
paths. (The SCR later added the `audit_log` table; its
reconciliation and rollback are in Appendix D.) At every increment, row counts and
checksums for the relevant derived tables — eligibility,
student_report_card_grades, attendance_day, schedule and the
transcript view — plus source-data controls were identical before
and after full suite runs. Golden outputs provide sampled-value
comparison on top of the checksums: every observed eligibility code,
attendance state, percent, letter, GPA, credit and absence value is
identical after normalization at every state. There was no silent
data loss to report and no difference to classify at any increment.

---

## 8. Verification and Quality (M4, WS6)

### 8.1 Behaviour preservation

The characterization suite was run at baseline, before and after each
increment, and once more as a final verification run on
30 December 2026. Every run gave 14/14 PASS, 100% identical results,
above the brief's 95% requirement (C1). The golden file hash is
unchanged from baseline capture to the final run. No scenario
produced a different result at any increment, so there are no
intended changes, defect fixes or regressions to classify. Each
increment state was also smoke-tested by serving the working copy and
loading the touched-area pages with no fatal or parse errors, keeping
the system runnable after every increment (C2).

### 8.2 Metrics before and after

Measured with the same scripts and method on the same frozen file
list, with new service files reported separately:

| Metric | Baseline | Final | Change |
|---|---:|---:|---:|
| Core code lines | 9,624 | 9,555 | −69 |
| Core global statements | 35 | 33 | −2 |
| Functions over 100 lines | 13 | 12 | −1 |
| Longest routine | 806 | 806 (deferred) | 0 |
| Extracted OO services | 0 | 6 (+4 value objects) | +6 |
| Rule duplications with two homes | 3 | 0 | Removed |
| Textual duplicate occurrences | 2,319 (33.41%) | 2,303 (33.25%) | −16 |
| Characterization scenarios passing | 14/14 | 14/14 at every state | Identical |

The core did not shrink dramatically, and that is expected: strangler
extraction moves decisions into pure services while adapters keep
SQL, session handling and rendering. The quality gain is where the
logic lives — explicit-input, testable services with zero
global/session/request/database reads, grep-verified across all ten
service-layer files — not line count. The textual duplication metric
barely moves because it is dominated by repeated SQL/HTML fragments;
the meaningful duplication removed is rule-level.

### 8.3 Target status and missed-target analysis

Targets T1 (behaviour), T2 (services), T5 (shared gradebook path),
T6 (smell types), T7 (reconciliation and rollback, for the
no-schema-change scope) and T10 (residual list) are met. Two numeric
targets are missed honestly. T3 asked for core globals at most 28;
the result is 33, although the services part of the target — zero
global/session reads inside services — is met. This miss was forecast
before implementation: most remaining globals are display callbacks
in the page shell, not calculation seams, and removing them would
require shell redesign rather than calculation extraction. T4 asked
for at most 10 functions over 100 lines; the result is 12, with the
documented-reason clause applying to report generation. The 806-line
report-card routine was deliberately untouched because its PDF path
is uncharacterized, and two extracted adapters remain over 100 lines
because SQL and translation correctly stay in the adapter. Chasing
either number would have traded real regression risk, or cosmetic
splitting, for a metric. T8 (30-minute clean checkout) is not yet met
because the team repository and demo-laptop test are pending, and T9
(effort actuals) is in progress for the reasons in Section 9.

### 8.4 Rollback test

Rollback was actually executed on 30 December 2026 on a disposable
copy. The three increment patches were reverse-applied in order;
after reversing Increment 1 the tree was byte-identical to the
untouched candidate clone. The patches were then forward-applied and
the result was byte-identical to the final working copy. Data
rollback needs no separate restore in this scope because no
increment changed the schema and the suite rebuilds the disposable
test database from installer schema and seed on every run. The SCR
schema addition (`audit_log`) has its own executed rollback test:
`DROP TABLE audit_log` on the test database, grade entry verified
still working (fail-open), then the migration re-applied and audit
rows verified again (Appendix D). Tag-based rollback will
be the same operation once the team repository exists; that path is
not yet tested because the repository does not exist yet.

### 8.5 Threats to validity

Characterization pins behaviour on a deterministic seeded dataset,
not production data; dirty-data edge cases outside the seed are not
proven identical. All verification used MariaDB; PostgreSQL dialect
branches were preserved textually but not executed. Goldens compare
normalized values and database state, not raw HTML, so a purely
cosmetic rendering change would not be caught. Coupling and
duplication figures are pattern counts with stated methods, comparable
before/after because the method did not change. Verification ran in
the team's Ubuntu environment, not yet on the demo laptop. Effort
actuals are not yet logged, so economics variance cannot yet be
verified.

---

## 9. Economics and Effort (M4, WS7)

### 9.1 Declared budget

The declared capacity is **135 person-hours**, 45 per member for
30 December 2026 to 17 January 2027 alongside other courses. Team
confirmation of the 45-hour figure by Hamza Rafique Awan and Ubaid
Ullah Khan is still pending, so the budget is a declared plan rather
than an agreed commitment. Allocation by workstream is: WS1 Evaluate
10 hours, WS2 Recover 18, WS3 Safety net 22, WS4 Plan the Delta 12,
WS5 Transform 46 (increments estimated at 16, 14 and 16 hours
including implementation, regression, report and review), WS6 Verify
12, and WS7 Justify and hand over 15.

### 9.2 Effort actually spent

Actual person-hours had not been logged when this report was
prepared, and that is stated plainly because effort variance cannot
be computed without actuals. What is evidenced is that work sessions
took place on 29 December 2026 (candidate research, comparison,
approval draft) and 30 December 2026 (approval, core freeze, local
run, evaluation, recovery, safety net, Delta design, all three
increments, verification and economics), carried out by Muhammad Ali
with Muse, with each increment implemented and verified in one
working session and review/tagging outstanding. No contribution is
fabricated for the other members. Consequently the brief's overrun
rule is **not yet evaluable**: neither within-budget nor overrun is
claimed. Remaining work — review and tagging, repository creation,
final report and handover, demo preparation, demo-laptop
verification and any Surprise Change Request slice — must be logged
as it happens, never edited retrospectively to fit the budget. A
variance above 20% (actual above 162 hours) must be explained before
final submission.

### 9.3 Cost model and break-even reasoning

No salary or market-rate data was collected, so no market cost is
claimed. The model is parametric: cost equals effort multiplied by a
blended rate R, where illustrative values of R (500, 1,000 and 2,000
currency units per person-hour) are labelled assumptions for
sensitivity only. At the declared 135 hours, illustrative cost is
67,500, 135,000 or 270,000 units respectively; at the 20% overrun
threshold of 162 hours it is 81,000, 162,000 or 324,000. Licence,
hosting and tooling cost is zero in this scope: RosarioSIS is
GPL-2.0, PHP and MariaDB are free, and the characterization suite
uses plain PHP with no new dependency.

Benefits actually delivered are a one-command safety net where
upstream had zero tests, six pure services replacing duplicated and
embedded calculation logic in four modules, recovered documentation
with 15 traced rules and a decision log, and zero data-migration
risk with tested rollback. Break-even is expressed as a formula
rather than an invented saving: if S is the maintenance effort saved
per future core change and N the number of such changes, the effort
pays back when N multiplied by S reaches the eventual actual effort.
For illustration only, saving 2 hours per change breaks even at
about 68 changes against the 135-hour budget, saving 5 hours at about
27 changes, and saving 10 hours at about 14 changes. These are
arithmetic illustrations, not measured savings. The risk to payback
is also stated: because the two numeric target misses leave
shell-level maintenance cost largely unchanged, savings concentrate in
calculation and policy changes; if future work is mostly report/PDF
changes, payback is slower.

### 9.4 Why reengineering was the economical option

Freezing is cheapest now but leaves every future change risky.
Replacement adds product, migration, retraining and feature-mismatch
cost. Redevelopment must recreate roles, reports, marking-period
hierarchy and edge cases at the highest effort and behaviour-loss
risk. Wrapping alone does not deliver object-oriented migration.
Incremental reengineering preserves behaviour and data, spends effort
only on the measured worst core, stays runnable after each increment
and produces before/after evidence. Its main cost, the
characterization seed and suite, is also its main reusable asset.

---

## 10. Residual Debt and Limitations

Fixed: duplicated gradebook aggregation, eligibility decision embedded
in a page script, attendance and scheduling decisions embedded in
procedural code, semester/credit decisions inline with a global
warning, and zero automated tests. Partly fixed: global coupling
(35 to 33, eliminated inside services), long routines (13 to 12),
textual duplication, and hidden configuration (explicit at service
boundaries, still implicit in the shell).

Untouched residual debt, in priority order for a future maintainer:
the 806-line report-card generation routine and PDF path, which are
uncharacterized and the largest single maintenance risk; the automatic
scheduler's own conflict logic; Students enrolment and rollover logic;
the unexercised PostgreSQL path and dual-schema drift risk; unmeasured
code coverage; a missing unique constraint that could allow duplicate
saved final-grade rows for the same student, course period and marking
period; database-resident logic split between PHP and SQL; SQL string
construction patterns; and modules outside the frozen core. Process
residuals are equally explicit: the repository and tags are live,
but second-member review awaits teammate invite acceptance; the
Surprise Change Request (self-selected audit trail, brief C8), late
policy, selected-files confirmation and submission format were
resolved by the instructor on 31 December 2026; effort actuals and budget
confirmation are outstanding; and demo-laptop setup with a timed
clean-checkout test has not yet been done. None of these is presented
as complete anywhere in this report.

Lessons learned: characterization before transformation turned every
later argument into a measurement; recovering rules from code
corrected a plausible but wrong assumption about eligibility before it
became a test; keeping two non-identical legacy behaviours as explicit
modes was safer than merging them for elegance; and honest target
misses, forecast before implementation, were more defensible than
cosmetic metric chasing. The compressed timetable also showed that
implementation was not the critical path — repository access, member
confirmation and instructor answers were.

---

## 11. Conclusion

RosarioSIS was worth keeping and hard to change: high business value,
low-to-moderate technical quality, zero tests and duplicated,
globally-coupled calculation logic in a 9,624-line procedural core.
The team recovered what the core actually does, pinned its behaviour
with 14 characterization scenarios, designed a strangler Delta, and
extracted six pure object-oriented services in three increments
addressing seven smell types, with no schema change in any
increment; the SCR audit trail then added one new table,
`audit_log`. Behaviour was
preserved exactly — 14/14 identical results after every increment,
identical reconciliation checksums, and a rollback sequence verified
byte-identical in both directions. Five of ten targets are met, one
more is met by the residual list itself, two numeric targets are
missed with analysis, and reproducibility and effort actuals remain
open until the repository, demo laptop and effort log exist. The
result is a measurably safer core to change, an honest account of
what remains wrong, and a handover pack that lets the next maintainer
reproduce, test, roll back and continue the work.

---

## 12. References

1. COMP-473 Software Re-engineering Complex Computing Problem brief,
   Dr. Rashid Naseem, Fall 2026, PAF-IAST. Milestones M0–M5,
   workstreams WS1–WS7, constraints C1–C8, eligibility E1–E8.
2. RosarioSIS project and demonstration site, version 13.1,
   rosariosis.org. GPL-2.0 licence. Upstream commit measured:
   5eb503245dc40c680c079457bdd7dbf2f4639718.
3. Team evidence files listed in Appendix A: system research, M0
   dossier, core scope freeze, local run verification, M1 evaluation
   report, recovery package, characterization plan and baseline run,
   baseline metrics, Delta design and reengineering plan, decision
   log, increment reports 1–3, verification and quality report,
   economics and effort report, and M4 submission pack. All prepared
   29–30 December 2026 with real dates.
4. Characterization suite and golden outputs captured from untouched
   RosarioSIS on 30 December 2026; golden SHA-256 recorded in the
   baseline run and verification reports.

---

## Appendix A. Evidence Index

| Evidence | Supports |
|---|---|
| System research (candidate measurement) | Section 2 selection |
| M0 dossier, team charter, core scope freeze, local run verification | Sections 2 and 9; eligibility, budget, scope, runnability |
| M1 evaluation and decision report | Section 3; value, quality, stakeholders, options, targets |
| Recovery package | Section 4; architecture, data, 15 business rules, gaps |
| Characterization plan, baseline run, baseline metrics | Section 5; safety net and baseline families |
| Delta design and reengineering plan, decision log | Section 6; design, increments, traceability |
| Increment reports 1–3 with patches | Section 7; transformation evidence per increment |
| Verification and quality report | Section 8; regression, metrics, targets, rollback, residuals |
| Economics and effort report | Section 9; budget, actuals status, cost model |
| M4 submission pack and instructor-questions draft | Milestone status and pending confirmations |

## Appendix B. Decision Log Summary

Decisions D-01 to D-14 (29–30 December 2026) trace every major change
to an objective, finding or stakeholder need: measuring candidates
before choosing; choosing RosarioSIS over MyBB; correcting the core
to five modules; freezing the exact 29-file core at 9,624 lines;
incremental reengineering over the other options; safety net before
transformation with a plain PHP runner; no schema change in any
increment (SCR later added `audit_log`); increment
sequence; deferring report-card decomposition; correcting the
eligibility model; real dates with no backdating; no fabricated
teammate contributions; services in the existing autoloader with no
new dependency; and accepting the forecast globals-target miss rather
than distorting increments. The full log is an evidence file in
Appendix A.

## Appendix C. Pending Items Before Submission

1. Confirm roles, workstream ownership and the 45-hour-per-member
   budget with both members; log actual effort without retrospective
   fitting and explain any variance above 20%.
2. Repository and tags (ccp-baseline, ccp-increment-1/2/3) are live;
   obtain genuine second-member review commits once teammates accept
   collaborator invites, then tag the final freeze.
3. Submit separate M0–M4 documents together as instructed; the
   self-selected audit-trail SCR impact analysis and thin slice are
   complete (see SCR reports).
4. Repeat installation, diagnostic, four role logins and the
   characterization suite on the actual demo laptop; run the timed
   clean-checkout test against the 30-minute requirement and record
   versions and setup time in the README.
5. Rehearse the 15-minute presentation and 10-minute live demo from a
   clean checkout, with each member able to explain their workstream.

## Appendix D — Surprise Change Request Update (31 December 2026)

After this report was prepared, the instructor answered the pending
questions (no formal late policy, consolidated submission; 29
selected files acceptable; separate M0–M4 documents together;
self-selected SCR permitted). The team selected a brief C8
security/compliance change: an audit trail for final-grade saves and
eligibility-code changes (`AuditTrailRecorder` + `AuditLogEntry`,
new `audit_log` table with MySQL/PostgreSQL migrations, fail-open
policy). Verification: characterization gate re-run twice, 14/14
identical with golden unchanged; new scenarios CT-15…CT-22 8/8
pass; 38 audit rows verified in the test database. One command now
runs both gates separately (`php run.php`: 14/14 identical to
golden, then SCR CT-15…CT-22 8/8; golden untouched by the SCR
gate).

**Rollback test executed 31 Dec 2026 (test database only):**
`audit_log` held 38 rows from the characterization run.
`DROP TABLE audit_log` was executed and the table verified gone.
A real final-grade change through `FinalGradesSave()` (student
1001, course period 5001, marking period 4, A 96.4% → A 97.0%)
then saved successfully — fail-open confirmed. The first attempt
exposed a defect: the adapters persisted via `DBInsert()`, whose
error path renders a fatal error page, so although the grade saved,
the request died. Both adapters were fixed to use a silent query
(`db_query(..., false)`, throwing into the recorder's fail-open
catch) and the whole sequence re-run: drop table → grade save
returns true with no error page → migration
`installer/audit_log_migration_mysql.sql` re-applied (table back,
0 rows) → grade saved back to A 96.4% → exactly one audit row
verified (`FINAL_GRADE_SAVED`, actor 1, `A 97.0% → A 96.4%`).
The main database was never touched.
Full evidence: `SCR_Impact_Analysis.md` and
`SCR_Implementation_Report.md`.
