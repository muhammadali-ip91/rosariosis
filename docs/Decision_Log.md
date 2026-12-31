# Decision Log — COMP-473 RosarioSIS CCP

Brief constraint C6: every change traces to a stated objective, a
recovered finding or a stakeholder need through this log. Entries are
dated with real dates. Work started 29–30 December 2026, after the
M0–M3 windows had passed; nothing here is backdated to those windows.
Unconfirmed items are marked as such and are not treated as approvals.

Team of 3: Muhammad Ali, Hamza Rafique Awan, Ubaid Ullah Khan.
Instructor: Dr. Rashid Naseem, Fall 2026.

| ID | Date | Decision | Trace: objective / finding / stakeholder need | Status |
|---|---|---|---|---|
| D-01 | 29 Dec 2026 | Shortlist real legacy candidates by cloning and measuring them (Roundup, MyBB, Askbot, osTicket, MantisBT, Trac, RosarioSIS) instead of choosing from descriptions | Objective: meet eligibility E1–E8 with proof. Finding: measured LOC, tests, globals, long routines and licences per candidate | Done; research in `COMP473_CCP_System_Research.md` |
| D-02 | 29 Dec 2026 | Choose RosarioSIS over MyBB (Muhammad Ali narrowed the choice to these two) | Finding: RosarioSIS has richer recoverable business rules and stakeholder conflicts (grades, attendance, eligibility, scheduling) and clean legacy evidence (zero tests, 516 globals, 108 functions over 100 lines); MyBB was stronger on age and demo safety. Stakeholder need: viva-explainable school domain | Done; approved by Dr. Rashid Naseem 30 Dec 2026, 8:00 AM |
| D-03 | 29 Dec 2026 | Correct the in-scope core to five modules: Students, Scheduling, Attendance, Grades, Eligibility | Finding: the earlier Grades + Attendance + Eligibility core had only 3 modules and failed the brief's at-least-5-modules rule (E2) | Done |
| D-04 | 30 Dec 2026 | Freeze the exact 29-file core and quote 9,624 code lines, replacing the earlier ~10,048 estimate | Objective: auditable scope for every later metric. Finding: measured 9,624 code lines, 0 classes, 35 globals, 13 functions over 100 lines at upstream commit `5eb5032` | Done; `Core_Scope_Freeze.md`. Instructor confirmed 31 Dec 2026 that the 29 selected files are acceptable |
| D-05 | 30 Dec 2026 | Reengineer incrementally (strangler extraction behind existing entry points); reject freeze, replace, redevelop and wrap-only | Objective: preserve behaviour/data while improving maintainability. Stakeholder conflicts: continuity vs modernization, behaviour vs design (M1 §5.1) | Done; `M1_Evaluation_Decision_Report.md` |
| D-06 | 30 Dec 2026 | Build the characterization safety net before any transformation; plain PHP one-command runner, no PHPUnit dependency | Objective: C1 behaviour preservation with evidence. Finding: upstream has 0 automated tests. Plain PHP avoids a new dependency on the demo laptop | Done; 14/14 PASS twice from reset, golden captured from untouched code |
| D-07 | 30 Dec 2026 | No database schema change in any increment; derived-data reconciliation and rollback evidence still produced | Stakeholder need: operations/administrators cannot tolerate silent data loss. Finding: dual PostgreSQL/MySQL schemas would both need every change; no stakeholder benefit inside the CCP | Planned; reconciliation per Delta Plan §6 |
| D-08 | 30 Dec 2026 | Increment sequence: (1) shared gradebook calculation + eligibility, (2) attendance daily + scheduling conflict decisions, (3) semester final grade + credit policy | Finding: gradebook aggregation is duplicated across Grades/Eligibility (gap G10) with strong boundary coverage; attendance/scheduling decisions are small and pure; final-grade long methods finish the T4 path. Objective: runnable, rollback-able tags inside M4/M5 windows | Planned; targets 2 Jan, 3 Jan, 6 Jan 2027 |
| D-09 | 30 Dec 2026 | Defer `ReportCardsGenerate()` (806 lines) decomposition beyond the CCP increments | Finding: rendering-heavy, PDF path not characterized, highest regression risk. Objective: protect C1/C2 over cosmetic long-method reduction | Planned; recorded as largest residual problem |
| D-10 | 30 Dec 2026 | Correct the eligibility model: automatic eligibility is gradebook/GPA-driven; attendance affects report-card absences only | Finding from code reading: `EnterEligibility.php` computes codes from gradebook points; no attendance-only eligibility flip exists. Earlier test-plan assumption withdrawn | Done; CT-09/CT-10/CT-12 corrected and characterized |
| D-11 | 30 Dec 2026 | Produce M0–M3 evidence late with real dates; protect M4 (closes 3 Jan) and M5 (4–17 Jan); never backdate | Brief §4.7 honest evidence. Stakeholder need: examiners must be able to trust dates, logs and metrics | Instructor confirmed 31 Dec 2026: no formal late policy, consolidated submission permitted |
| D-12 | 30 Dec 2026 | No fabricated teammate contributions: Hamza's and Ubaid's GitHub accounts are attached when provided, commits are authored by whoever did the work, roles/owners remain proposed until confirmed | Brief §4.7 individual contribution factor 0–1, meaningful commits per member. Muhammad Ali stated he and Muse will do the technical work and attach teammates' GitHub accounts | Ongoing; GitHub usernames and role agreement unconfirmed |
| D-13 | 30 Dec 2026 | Services live in `classes/RosarioSIS/Core/` using the existing Warehouse autoloader; no new framework or Composer dependency | Finding: autoloader already maps `classes/<Namespace/Path>.php`; characterization harness loads Warehouse, so services are reachable in tests and pages alike. Objective: C7 reproducibility within 30 minutes | Planned with Increment 1 |
| D-14 | 30 Dec 2026 | Accept forecast miss on M1 target T3 (core globals 35 → ≤28) rather than distorting increments to chase it | Finding: most core globals are ListOutput display callbacks (`$THIS_RET`, `$current_RET`), not calculation seams. Objective: C5 measurable quality with honest analysis of missed targets | Planned; reported in M4 verification |

**D-07 amendment (31 Dec 2026):** D-07 above stands for the three
transformation increments — none of them changed the database
schema. The single exception in the project is the Surprise Change
Request: with the instructor's permission to self-select an
appropriate change request, the team implemented the brief C8
audit trail, which added one new table, `audit_log`, to both
installer schemas plus standalone migration files
(`installer/audit_log_migration_mysql.sql`,
`installer/audit_log_migration_postgresql.sql`). No existing table,
column or row was modified. Reconciliation and rollback for this
addition were executed on the test database on 31 Dec 2026:
`DROP TABLE audit_log`, final-grade entry verified still working
(fail-open), migration re-applied, audit rows verified again. See
`SCR_Implementation_Report.md`.

## Unconfirmed items carried forward

- (Resolved 31 Dec 2026: no formal late policy, consolidated
  submission permitted; separate M0–M4 documents submitted together
  electronically or in print, final instructions to follow; 29
  selected files acceptable.)
  definition (system approval itself is confirmed).
- (Resolved 31 Dec 2026: team may independently select and implement
  an appropriate SCR. Selected brief C8 security/compliance type:
  audit trail. See D-15.)
  (brief C8; was due Week 12, 7 Dec 2026). Not invented anywhere.
- Hamza Rafique Awan's and Ubaid Ullah Khan's
  roles/workstream ownership, GitHub usernames, repository owner and
  person-hour agreement.
- Demo laptop owner and its PHP/MariaDB setup; clean-checkout
  30-minute test still to run there.
- Exact M5 presentation/demo date inside 4–17 Jan 2027.

| D-15 | 31 Dec 2026 | Select audit trail as the self-selected SCR (brief C8 security/compliance obligation) and implement thin slice: AuditTrailRecorder + AuditLogEntry, audit_log table with MySQL/PostgreSQL migrations, adapters in FinalGradesSave and EnterEligibility, fail-open failure policy | Instructor reply 31 Dec 2026 permitting self-selection; recovery finding that grades/eligibility are overwritten with no history. Objective: compliance/dispute evidence without changing calculation behaviour | Done; `SCR_Impact_Analysis.md`, `SCR_Implementation_Report.md`. CT-01…CT-14 14/14 identical, golden unchanged; CT-15…CT-22 8/8 pass; 38 audit rows verified in test database |
