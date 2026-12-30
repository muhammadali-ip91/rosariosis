# M0 — Eligibility Dossier: RosarioSIS

COMP-473 Software Re-engineering CCP, Dr. Rashid Naseem, Fall 2026.
Team of 3: Muhammad Ali (B23F0001SE004), Hamza Rafique Awan
(B23F0001SE024), Ubaid Ullah Khan (B23F0241SE042).
Date prepared: 30 December 2026 (M0 window was Week 6, 26 Oct–1 Nov 2026;
this dossier is submitted late with real dates — see Execution Plan).

**Approval status:** Dr. Rashid Naseem approved RosarioSIS by email on
30 Dec 2026 at 8:00 AM, stating the justification was sufficient to
proceed. This dossier records that justification in full, against brief
criteria E1–E8 (§4.2). All numbers below were measured from a local clone
on 29 Dec 2026 (research file `COMP473_CCP_System_Research.md`) or
re-measured 30 Dec where stated. No number here is estimated.

## The system

RosarioSIS is an open-source Student Information System (SIS) for school
management: student records, scheduling, attendance, grades, eligibility,
discipline, accounting, student billing, food service and resources —
12 modules in the hosted demo (version 13.1, verified read-only
29 Dec 2026: admin dashboard, data scoped by school, school year and
marking period). It began as a fork of Centre/SIS in 2013 (originally for
Colombia's Nuestra Señora del Rosario school) and is now used by schools
internationally. Stack: PHP with PostgreSQL or MySQL/MariaDB; PDF reports
additionally use wkhtmltopdf. Licence: GPL-2.0.

## Eligibility checklist (E1–E8)

| ID | Criterion (brief §4.2) | Evidence (measured) | Status |
|---|---|---|---|
| E1 | Real and runnable, realistically populated data store | Hosted demo v13.1 verified running 29 Dec. Local run verified 30 Dec in Muse's Ubuntu environment with PHP 8.3.6 + MariaDB 10.11.14: installer success, diagnostic properly configured, admin/teacher/student/parent logins verified. Installer seed is minimal, so characterization needs a scripted academic seed. Demo laptop remains unverified. | Met in Muse environment; demo-laptop check pending |
| E2 | ≥20 KLOC overall; core ≥8 KLOC (team 3) across ≥5 interacting modules | 96,977 PHP LOC total including vendored libraries in `classes/` (PHPMailer, Parsedown, PhpMyAdmin, Markdownify ≈7.4K LOC); `modules/` alone 56,736 LOC. In-scope core: Grades + Attendance + Eligibility + Scheduling + Students, exact 29-file frozen core of 9,624 code lines, 5 modules in one chain Student → Schedule → Attendance/Grades → Eligibility. Whole-module non-empty PHP lines re-measured 30 Dec: Grades 14,608 (32 files), Students 7,678 (30), Scheduling 7,145 (27), Attendance 4,217 (16), Eligibility 1,195 (9) — the core is a selected-files subset of these, frozen in `Core_Scope_Freeze.md` with size output in `core_size_evidence.txt` / `.csv`. | Met |
| E3 | ≥4 legacy symptoms, each with proof | Six evidenced below. | Met |
| E4 | OO path: procedural core migrated to OO design | Core modules are procedural (0 classes in in-scope modules per 29 Dec cross-check); transformation extracts calculation/policy logic into OO services behind characterization tests (strangler approach) — directly the CLO3 maintenance-problem analysis. | Met |
| E5 | History: change accumulated over several years | Forked from Centre/SIS in 2013; 13+ years of maintenance; actively maintained (recent commits Dec 2026) — legacy case rests on symptoms, not abandonment, and is stated that way honestly. | Met |
| E6 | Rights: licence allows modification | GPL-2.0. No confidential data; demo/seed data only in the repository. | Met |
| E7 | Not a toy; not written in last 12 months | Production SIS used by real schools; codebase originates 2013. | Met |
| E8 | Uniqueness: first approved, first served | Approved for this team by Dr. Rashid Naseem, 30 Dec 2026, 8:00 AM email. | Met |

## Legacy symptoms with proof (E3 — six of eight)

1. **No automated tests.** Zero automated tests found in the clone
   (29 Dec measurement). Every change is currently unverifiable — the
   exact condition WS3's characterization safety net exists for.
2. **High coupling / global state.** 516 `global` statements across the
   codebase; behaviour depends on shared mutable state rather than
   parameters and objects.
3. **Very large routines.** 108 functions over 100 lines; worst measured:
   `ListOutput()` 861 lines, `ReportCardsGenerate()` 805, `Rollover()`
   800, `Search()` 678.
4. **Duplicated logic.** Two parallel 95-table SQL schemas
   (`rosariosis.sql` for PostgreSQL, `rosariosis_mysql.sql` for MySQL)
   maintained by hand — every schema change must be made twice and can
   silently drift.
5. **Hard-coded configuration / business rules.** Configuration via
   `config.inc.php` constants and rules embedded in procedural module
   code (grading, eligibility thresholds) rather than in testable policy
   objects — to be catalogued rule-by-rule in the M2 recovery package.
6. **Vendored third-party code in-tree.** `classes/` carries PHPMailer,
   Parsedown, PhpMyAdmin, Markdownify (≈7.4K LOC) inside the repository
   instead of a managed dependency boundary.

Not claimed, honestly: passwords already use bcrypt, so no weak-password
symptom is claimed; the system is actively maintained, so "unsupported /
abandoned technology" is not claimed either. Four symptoms are required;
six are evidenced.

## Why RosarioSIS (selection justification, as approved)

Six candidates were cloned and measured on 29 Dec 2026 (Roundup, MyBB,
Askbot, osTicket, MantisBT, Trac), then RosarioSIS was measured the same
way and compared head-to-head with MyBB, the strongest alternative.
RosarioSIS was selected because:

- **Domain and stakeholders:** a school SIS has real, conflicting
  stakeholder groups (administrators, teachers, parents/students,
  maintainers/operations, security/compliance) — exactly what WS1 and
  WP1/WP6 require. A forum (MyBB) has weaker business rules and
  stakeholder conflict.
- **Business rules:** grades, GPA, attendance codes, eligibility
  thresholds, scheduling conflicts and marking periods give a rich,
  recoverable rule catalogue (WS2, 10+ rules) buried in procedural code.
- **Clean symptom evidence:** zero tests, 516 globals, 861-line routines,
  duplicated hand-maintained schemas — measurable before/after (C5).
- **Module structure maps to increments:** the five core modules form one
  interacting chain, so three increments can each extract a service
  (eligibility, attendance aggregation, grade/GPA calculation) while the
  system stays runnable (C2).
- **Viva explainability:** the team can explain a school system, its
  users and its rules from direct domain understanding.

Known cost, accepted with eyes open: local demo needs MariaDB/PostgreSQL
plus config and database install (MyBB would have been lighter, with an
SQLite option and installer already verified). Mitigation: local run was
verified 30 Dec in Muse's Ubuntu environment; the same setup must still
be repeated on the demo laptop and documented in the repo README for the
30-minute clean-checkout requirement (C7).

## In-scope core definition

Academic Performance Core — Grades, Attendance, Eligibility, Scheduling,
Students; exact 29-file frozen core of 9,624 code lines (above the 8 KLOC
team-of-3 minimum). The selected-files list was frozen on 30 Dec with
size-tool output saved as evidence; every later metric (baseline,
before/after, behaviour preservation) is measured against that frozen
list. Whole-module sizes (30 Dec re-measurement, non-empty PHP lines)
are recorded in the E2 row above so the subset relationship is auditable.

## Unconfirmed / Muhammad Ali se confirm karna hai

- Demo-laptop run proof: MariaDB/XAMPP + config + seeded login on the
  actual demo laptop — not yet verified. Muse-environment local run is
  verified and recorded in `Local_Run_Verification.md`.
- Whether sir's approval also confirmed the selected-files core
  definition explicitly, or only the system choice — his email said the
  justification was sufficient to proceed; the core question was in the
  request, but read his exact reply again before claiming more.
- Hamza's and Ubaid's registration numbers (B23F0001SE024,
  B23F0241SE042) — confirm with them.
- How M0 late submission is to be handed in (with M4 bundle or separate)
  and the department late policy.
