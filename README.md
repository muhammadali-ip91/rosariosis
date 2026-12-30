# COMP-473 RosarioSIS Re-engineering

Incremental re-engineering of the **Academic Performance Core** of
[RosarioSIS](https://www.rosariosis.org/), an open-source school Student
Information System, for COMP-473 Software Re-engineering (Fall 2026),
PAF-IAST.

In-scope core (29 files, 9,624 code lines at baseline): Students,
Scheduling, Attendance, Grades and Eligibility — the chain
Student → Enrolment → Schedule → Attendance/Grades → Report Card /
Eligibility. See `docs/Core_Scope_Freeze.md`.

## Team

- Muhammad Ali — B23F0001SE004
- Hamza Rafique Awan — registration number [confirm]
- Ubaid Ullah Khan — registration number [confirm]

All commits so far are Muhammad Ali's. Hamza's and Ubaid's review
commits are pending; no contribution is fabricated in their names.

## What was done

A strangler migration extracted pure object-oriented services under
`classes/RosarioSIS/Core/` (namespace `RosarioSIS\Core`) behind thin
procedural adapters, in three branched increments, guarded by a
14-scenario golden-master characterization suite that stayed
**14/14 identical** at every stage:

| Stage | Change |
|---|---|
| `baseline` branch | Untouched upstream RosarioSIS only (commit `5eb503245dc40c680c079457bdd7dbf2f4639718`). It deliberately contains **no team code, docs or tests** — it is the pre-change reference point. |
| commit `97a3617` on `mobile` | Team layer: evidence docs (`docs/`), characterization suite (`tests/characterization/`), decision/effort/AI-use logs. This is the safety-net stage **before** any code transformation; the golden outputs in the suite were captured from the untouched baseline code. |
| `increment-1` branch | `GradebookPointsCalculator` + `EligibilityEvaluator` |
| `increment-2` branch | `AttendanceDailyCalculator` + `ScheduleConflictChecker` |
| `increment-3` branch | `FinalGradeCalculator` + `CreditPolicy` |

Stages are currently **branches, not tags**. Tags will be created via
GitHub Releases (pending); until then each branch marks its stage.

History honesty note: this team started from scratch on 29–30 Dec 2026,
after the M0–M3 milestone windows had passed, so the work was done on a
compressed schedule and the evidence package (including increment and
final reports) landed in the first team commit, before the increment
code commits that follow it in history. Nothing was backdated; commit
dates are the real dates the work was pushed.

Final state: 6 services + 4 value objects, 7 smell types addressed,
core code lines 9,624 → 9,555, core globals 35 → 33, functions over
100 lines 13 → 12, no database schema change. Two numeric targets
(globals ≤ 28, long functions ≤ 10) were honestly missed; see
`docs/Verification_and_Quality_Report.md`.

## Setup (clean checkout, under 30 minutes)

Requirements: PHP 8.3 (extensions: mysqli, pdo_mysql, intl, mbstring,
gd, curl, xml, zip, gettext) and MariaDB 10.11 / MySQL. PostgreSQL is
supported upstream but was not exercised in this project.

1. Create a database and user, e.g. `rosariosis_db` (utf8mb4).
2. Copy `config.inc.sample.php` to `config.inc.php` and fill in your
   local database settings. `config.inc.php` is git-ignored; never
   commit real credentials.
3. Serve the folder, e.g. `php -S 127.0.0.1:8080 -t .`
4. Open `InstallDatabase.php` in the browser and run the installer.
5. Open `diagnostic.php` — it should report the installation is
   properly configured — then log in at `index.php`.

## Characterization tests (one command)

```bash
cd tests/characterization
php run.php
```

This resets a dedicated `rosariosis_test` database, seeds a
deterministic academic data set, runs scenarios CT-01…CT-14 against
the real application code and compares with `golden.json`.
Database settings come from environment variables
(`ROSARIOSIS_TEST_DB_HOST/PORT/USER/PASSWORD/NAME`) or fall back to
`config.inc.php` with the database name replaced. See
`tests/characterization/README.md`.

## Rollback

Each increment is a git branch. To roll back, check out the previous branch
(`git checkout increment-2`, etc.) and restore the database snapshot
taken before the increment; no schema change was made, so derived
data reconciles by counts/checksums (see increment reports in
`docs/`).

## Documentation

Evidence reports are in `docs/` (system selection, evaluation,
recovery, core freeze, characterization, baseline metrics, Delta
design, increment reports, verification, economics, final report,
handover). Architecture diagrams: `docs/Diagrams.md`. Risks:
`docs/Risk_Register.md`. Decisions: `DECISIONS.md`. Effort:
`EFFORT_LOG.md`. AI assistance disclosure: `AI_USE_LOG.md`.

## Attribution and licence

RosarioSIS is © its upstream authors
(https://github.com/francoisjacquet/rosariosis) and is licensed under
the GNU General Public License v2.0; see `LICENSE` and `COPYRIGHT`.
The upstream README is preserved as `README.upstream.md`. This
repository is a student re-engineering exercise based on upstream
commit `5eb503245dc40c680c079457bdd7dbf2f4639718`; it contains no
real student data and no credentials.
