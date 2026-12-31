# Risk Register — COMP-473 RosarioSIS CCP

Prepared 30 Dec 2026. Owners are **proposed**, not confirmed by the
teammates. Likelihood/impact: Low / Medium / High.

| ID | Risk | Likelihood | Impact | Mitigation | Owner (proposed) | Status |
|---|---|---|---|---|---|---|
| R-01 | M0–M3 milestone windows passed before work started (29 Dec) | High | High | Evidence produced with real dates, nothing backdated. Instructor replied 31 Dec 2026: no formal late policy, consolidated submission permitted, separate M0–M4 documents together | Muhammad Ali | Closed 31 Dec 2026 — submission format confirmed, final instructions to follow |
| R-02 | Surprise Change Request (due Week 12, 7 Dec) never assigned to this team | High | Medium | Instructor permitted self-selection 31 Dec 2026. Selected brief C8 audit trail; impact analysis and thin slice implemented and verified (CT-15…CT-22 8/8, gate 14/14) | Muhammad Ali | Closed 31 Dec 2026 |
| R-03 | Teammates have no meaningful commits yet; brief allows individual contribution factor 0–1 | High | High | GitHub usernames requested (Hamza's received: hamzarafiqueawan9); collaborator invites, genuine review commits and viva preparation planned; no fabricated commits | Hamza Rafique Awan, Ubaid Ullah Khan | Open |
| R-04 | Demo laptop setup unverified; local run verified only in Muse's Ubuntu environment (PHP 8.3.6, MariaDB 10.11.14) | Medium | High | README clean-checkout steps; timed setup test on demo laptop plus backup laptop before M5 demo | Ubaid Ullah Khan | Open |
| R-05 | PostgreSQL path unexercised; all verification on MariaDB/MySQL | Medium | Medium | Limitation disclosed in reports; demo uses MariaDB; no schema change in any increment; SCR `audit_log` migration exercised on MariaDB only, PostgreSQL migration provided unexercised | Ubaid Ullah Khan | Accepted, disclosed |
| R-06 | `ReportCardsGenerate()` (806 lines) not extracted; longest routine remains | High | Medium | Deliberately deferred as residual debt with reasons; characterization suite covers report-card grade data | Hamza Rafique Awan | Accepted, documented |
| R-07 | Automatic scheduler (`Scheduler.php`) keeps its own conflict logic, duplicating `ScheduleConflictChecker` rules | Medium | Medium | Residual listed in Increment 2 report and handover backlog; manual scheduling path unified first | Hamza Rafique Awan | Accepted, documented |
| R-08 | Numeric targets missed: globals 33 vs ≤28, functions over 100 lines 12 vs ≤10 | High | Low | Reported honestly with analysis; most remaining globals are display callbacks; no cosmetic splits to game metrics | Muhammad Ali | Closed — disclosed |
| R-09 | Windows Defender flags the repository zip as Trojan/Backdoor (heuristics on upstream PHP upload/eval patterns); laptop push route blocked | High | Medium | Zip quarantined, threats not allowed; repository published via GitHub fork instead, no local download needed | Muhammad Ali | Mitigated |
| R-10 | Increment stages are branches, not tags; brief asks for tagged increments | High | Medium | Branches baseline/increment-1/2/3 preserve each stage; tags to be created via GitHub Releases (pending); README states this honestly | Muhammad Ali | Open |
| R-11 | Effort actuals not logged; 135 person-hour budget variance not evaluable | High | Medium | Effort log template in repo (`EFFORT_LOG.md`); actuals to be filled honestly before M5, no invented hours | Whole team | Open |
| R-12 | Selected-files core definition (29 files, 9,624 lines) not explicitly confirmed by instructor | Medium | High | Core freeze documented with measurement method; confirmation requested in instructor email | Muhammad Ali | Open — awaiting instructor |
| R-13 | Report-card PDF rendering unverified (wkhtmltopdf not installed) | Medium | Low | Limitation disclosed; demo shows on-screen report data instead of PDF | Ubaid Ullah Khan | Accepted, disclosed |
| R-14 | No measured code coverage (Xdebug/PCOV unavailable) | Medium | Low | Coverage-equivalent statement in baseline metrics; 14-scenario golden suite is the behaviour gate | Ubaid Ullah Khan | Accepted, disclosed |
