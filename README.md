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
- Hamza Rafique Awan — B23F0001SE024
- Ubaid Ullah Khan — B23F0241SE042

Hamza's review commit is merged (`docs/reviews/Hamza_Review.md`);
Ubaid's review commit is pending. No contribution is fabricated in
their names.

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

Stages are marked by branches and by GitHub Release tags
`ccp-baseline`, `ccp-increment-1`, `ccp-increment-2`,
`ccp-increment-3`. After the increments, the self-selected
Surprise Change Request (brief C8, security/compliance) added an
audit trail: `AuditTrailRecorder` + `AuditLogEntry` and one new
`audit_log` table (see `docs/SCR_Implementation_Report.md`).

History honesty note: this team started from scratch on 29–30 Dec 2026,
after the M0–M3 milestone windows had passed, so the work was done on a
compressed schedule and the evidence package (including increment and
final reports) landed in the first team commit, before the increment
code commits that follow it in history. Nothing was backdated; commit
dates are the real dates the work was pushed. On 31 Dec 2026 an
upstream fork-sync merge (`d9b3f8e`) was made by mistake; its five
upstream files were restored to the frozen baseline state in a
follow-up revert commit, so the baseline freeze stands.

Final state: 6 increment services + 4 value objects (7 services
including the SCR `AuditTrailRecorder`), 7 smell types addressed,
core code lines 9,624 → 9,555, core globals 35 → 33, functions over
100 lines 13 → 12. **No database schema change was made in any of
the three transformation increments; the SCR audit trail added one
new table, `audit_log`** (both installer schemas plus
`installer/audit_log_migration_*.sql`). Two numeric targets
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
the real application code and compares with `golden.json`
(`Summary: 14/14 scenarios identical to golden (100%)`), then runs
the SCR audit-trail scenarios CT-15…CT-22 as a separate gate
(`SCR scenarios: 8/8 PASS`). The SCR gate never touches
`golden.json`; `php scr_scenarios.php` runs it alone.
Database settings come from environment variables
(`ROSARIOSIS_TEST_DB_HOST/PORT/USER/PASSWORD/NAME`) or fall back to
`config.inc.php` with the database name replaced. See
`tests/characterization/README.md`.

## Rollback

Each increment is a git branch. To roll back, check out the previous branch
(`git checkout increment-2`, etc.) and restore the database snapshot
taken before the increment; no increment changed the schema, so
derived data reconciles by counts/checksums (see increment reports
in `docs/`). The SCR schema addition rolls back separately:
`DROP TABLE audit_log;` — grade/eligibility entry keeps working
without it (fail-open, executed and verified on the test database
31 Dec 2026, including re-applying
`installer/audit_log_migration_mysql.sql` and verifying audit rows
resume).

## Documentation

Evidence reports are in `docs/` (system selection, evaluation,
recovery, core freeze, characterization, baseline metrics, Delta
design, increment reports, verification, economics, final report,
handover). Architecture diagrams: `docs/Diagrams.md`. Risks:
`docs/Risk_Register.md`. Decisions: `DECISIONS.md`. Effort:
`EFFORT_LOG.md`. AI assistance disclosure: `AI_USE_LOG.md`.

## Windows Defender alert

Downloading or cloning this repository on Windows can trigger Windows
Defender alerts named `Trojan:Script/Wacatac.B!ml` and
`Backdoor:PHP/Masqshell.E!dha` (observed 30–31 Dec 2026 on the demo
laptop). Investigation on 31 Dec 2026 verified the likely cause:
RosarioSIS bundles **scr34m**, an open-source PHP malware scanner
(`classes/scr34m/`, used by the add-on installer in
`modules/School_Setup/includes/Addon.fnc.php` to scan uploaded
add-ons). Its definition files
(`classes/scr34m/definitions/patterns_raw.txt`,
`patterns_re.txt`, `patterns_iraw.txt`) deliberately contain literal
backdoor and web-shell signature strings — for example
`@eval($_POST['`, `system($_GET[`, `SHELL_PASSWORD` — because that
is how the scanner recognises infected files. Heuristic antivirus
scanning can mistake those signature strings for the malware itself.

Both flagged files are confirmed from Defender's "Affected items"
on 31 Dec 2026 for the downloaded `rosariosis-mobile.zip` (from
`codeload.github.com/muhammadali-ip91/rosariosis/zip/refs/heads/mobile`):

- `Trojan:Script/Wacatac.B!ml` →
  `rosariosis-mobile/classes/scr34m/definitions/patterns_re.txt`
  (167 lines, 4,946 bytes): scr34m's regular-expression signature
  list — patterns for obfuscated `eval`/`base64_decode` calls,
  `chr()`-built strings and `$GLOBALS` injection tricks found in real
  PHP web shells.
- `Backdoor:PHP/Masqshell.E!dha` →
  `rosariosis-mobile/classes/scr34m/definitions/patterns_raw.txt`
  (471 lines, 9,295 bytes): scr34m's raw-string signature list —
  literal backdoor and web-shell strings such as `@eval($_POST['`,
  `system($_GET[`, `SHELL_PASSWORD`, `ConnectBackShell`.

Both are plain-text detection-pattern lists, not executable code.

A full pattern audit of the codebase (dangerous functions, obfuscation,
team layer) is in [docs/Code_Safety_Audit.md](docs/Code_Safety_Audit.md):
no harmful code was found; the alerts are heuristic matches on the
scanner's own signature strings.

Verified by SHA-256 comparison on 31 Dec 2026 against upstream
RosarioSIS commit `5eb503245dc40c680c079457bdd7dbf2f4639718`, the
team's working copy and this repository — byte-identical in all
three, unmodified by the team:

- `patterns_re.txt`:
  `a8ebf63c68f56cf1a718009d36b2655d56874c5b2df4aaeaedf9d40e06649b2a`
- `patterns_raw.txt`:
  `8467419abd497a36cc2d4c2be858ae0d72ca2721045e7898e0e6152f139293a8`

The remaining scr34m definition file (`patterns_iraw.txt`) and
heuristic-sensitive upstream files
(`ProgramFunctions/FileUpload.fnc.php`, `classes/Security.php`,
`classes/Services_JSON.php`) are likewise byte-identical to upstream.
No upstream file was deleted or changed to silence the alerts.

Do **not** disable antivirus protection. If you need to run the demo
on your own Windows laptop, add an exclusion for **only this project
folder**, on that laptop only:

1. Windows Security → Virus & threat protection → Manage settings
2. Exclusions → Add or remove exclusions → Add an exclusion → Folder
3. Select only the cloned project folder (for example
   `C:\Users\<you>\rosariosis`)

Remove the exclusion after the demo if the folder is deleted. Never
exclude a whole drive or a downloads folder, and never use "Allow"
on a threat you have not identified.

## Attribution and licence

RosarioSIS is © its upstream authors
(https://github.com/francoisjacquet/rosariosis) and is licensed under
the GNU General Public License v2.0; see `LICENSE` and `COPYRIGHT`.
The upstream README is preserved as `README.upstream.md`. This
repository is a student re-engineering exercise based on upstream
commit `5eb503245dc40c680c079457bdd7dbf2f4639718`; it contains no
real student data and no credentials.
