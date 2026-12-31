# M4 Submission Pack — COMP-473 RosarioSIS CCP

M4 window: **28 Dec 2026 – 3 Jan 2027** (brief §4.6). Pack prepared
**30 Dec 2026** with real dates. Team of 3: Muhammad Ali, Hamza
Rafique Awan, Ubaid Ullah Khan. System approved by Dr. Rashid Naseem
on 30 Dec 2026. Work started from scratch 29–30 Dec, after the
M0–M3 windows had passed and nothing is backdated. Update
31 Dec 2026: Dr. Rashid Naseem replied — no formal late policy,
consolidated submission permitted; the team may independently select
and implement an appropriate SCR; the 29 selected files are
acceptable; separate M0–M4 documents are to be submitted together
electronically or in print, final instructions to follow.

## 1. M4 checklist mapped to the brief

Brief M4 submission content: "The third increment; the SCR thin
slice; Verification and Quality Report (regression results, metrics
before and after, residual problems); Economics section (effort
against budget, cost-benefit)."

| M4 item | Status | Evidence |
|---|---|---|
| Third increment | **Ready** (working copy; tag pending repository) | `Increment_3_Report.md`; patch `hidden_files/working/increment-3.patch`; 14/14 identical before/after, twice |
| Increments 1–2 (M3 evidence, for completeness) | **Ready** (working copy; tags pending) | `Increment_1_Report.md`, `Increment_2_Report.md`, patches in `hidden_files/working/` |
| Verification and Quality Report | **Ready** | `Verification_and_Quality_Report.md` — regression per increment, final run 30 Dec 14/14 (100%), metrics before/after, T1–T10 status, residuals, rollback test executed |
| Economics section | **Ready with honest gap** | `Economics_and_Effort_Report.md` — 135h declared budget, allocation, parametric cost model, break-even reasoning; actual person-hours not yet logged, so C4 variance is not yet evaluable |
| SCR thin slice (C8) | **Ready** | Self-selected with instructor permission 31 Dec 2026: audit trail (security/compliance). `SCR_Impact_Analysis.md` + `SCR_Implementation_Report.md`; CT-15…CT-22 8/8 pass, gate 14/14 identical, 38 audit rows verified |
| Data reconciliation + rollback (C3) | **Ready** | Per-increment counts/checksums identical; rollback reverse/forward sequence executed on disposable copy 30 Dec (Verification Report §4) |
| Repository with tagged increments (§4.7) | **Ready** | github.com/muhammadali-ip91/rosariosis; branches + tags ccp-baseline/increment-1/2/3. Hamza/Ubaid collaborator invites pending acceptance; no commits fabricated |
| Submission format/route | **Confirmed** | Separate M0–M4 documents submitted together electronically or in print; final instructions to follow (instructor reply 31 Dec 2026). Documents in `files/submission/` |

## 2. Evidence index and reading order for sir

Read in this order; each file is self-contained evidence for one
milestone/workstream.

1. `M0_System_Selection_Dossier.md` — RosarioSIS eligibility E1–E8,
   legacy symptoms with proof (M0).
2. `Team_Charter.md` — roles (proposed), 135 person-hour budget,
   Git/effort-log plan (M0).
3. `Core_Scope_Freeze.md` — exact 29-file core, 9,624 code lines,
   measurement method (M0/M2 scope evidence).
4. `Local_Run_Verification.md` — MariaDB install, diagnostic, four
   role logins (build/run evidence).
5. `M1_Evaluation_Decision_Report.md` — value/quality, stakeholder
   conflicts, options, decision, targets T1–T10 (M1).
6. `Recovery_Package.md` — architecture/design/data, 15 traced
   business rules, gap list (M2, WS2).
7. `Characterization_Test_Plan.md` + `Characterization_Baseline_Run.md`
   + `Baseline_Metrics.md` — 14-scenario safety net, golden capture,
   baseline metric families (M2, WS3).
8. `Delta_Design_and_Reengineering_Plan.md` + `Decision_Log.md` —
   Delta design, 3 increments, rollback, effort plan, decisions
   D-01..D-14 (M2, WS4; C6 traceability).
9. `Increment_1_Report.md`, `Increment_2_Report.md`,
   `Increment_3_Report.md` — what/why/evidence per increment, smells,
   reconciliation, metrics, rollback (M3/M4, WS5).
10. `Verification_and_Quality_Report.md` — regression summary,
    final metrics, target status, residuals, threats (M4, WS6).
11. `Economics_and_Effort_Report.md` — budget, actuals status, cost
    model, break-even (M4, WS7/C4).
12. `SCR_Impact_Analysis.md` + `SCR_Implementation_Report.md` —
    self-selected audit-trail SCR (brief C8), evidence and tests.

Supporting artefacts: `COMP473_CCP_System_Research.md` (candidate
measurement), `COMP473_CCP_Execution_Plan.md` (schedule/status),
`core_files.txt` + `core_size_evidence.*` (size-tool output),
characterization suite in `hidden_files/characterization/`
(one command: `php run.php`), increment patches in
`hidden_files/working/`.

## 3. SCR — audit trail (brief C8, implemented 31 Dec 2026)

Instructor permitted self-selection on 31 Dec 2026. Selected type:
security/compliance obligation, audit-trail example. Impact analysis
in `SCR_Impact_Analysis.md`; implementation and test evidence in
`SCR_Implementation_Report.md` (CT-15…CT-22 8/8, characterization
gate 14/14 identical, golden unchanged, 38 audit rows verified in
the test database, migration + rollback documented).

## 4. Ready vs pending

**Ready now:** M0 dossier + charter, core freeze, local run, M1
report, recovery package, safety net + baseline metrics, Delta plan
+ decision log, all three increments with reports/patches,
verification/quality report, economics report, rollback test,
instructor-questions draft.

**Pending (with owner/blocker):**

- Hamza/Ubaid accept collaborator invites and make genuine review
  commits; viva preparation.
- Effort actuals logging and budget confirmation by all members.
- Demo-laptop PHP/MariaDB setup + timed clean-checkout test (T8).
- Presentation/demo preparation for M5 (4–17 Jan); final report and
  handover pack are ready.

## 5. Exact next actions before 3 Jan 2027

1. Submit separate M0–M4 documents together per instructor reply;
   await final instructions.
2. Hamza and Ubaid accept invites, confirm roles and 45-hour budget,
   make genuine review commits.
3. Each member logs actual effort to date in `EFFORT_LOG.md` without
   retrospective fitting; record AI use.
4. Submit genuinely ready M4 evidence in the format sir confirms
   (or, if no reply by 3 Jan, submit this pack as-is with pending
   items stated).
5. Rehearse presentation and live demo; SCR thin slice is complete.
