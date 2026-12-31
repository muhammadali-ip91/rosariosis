# Handover Pack — RosarioSIS Academic Performance Core

COMP-473 Software Re-engineering CCP, WS7. Prepared 30 December 2026.
For the next maintainer and for the M5 clean-checkout demo
(4–17 January 2027, exact date to be confirmed).

## 1. What you are receiving

- RosarioSIS 13.1 (GPL-2.0), upstream baseline commit
  `5eb503245dc40c680c079457bdd7dbf2f4639718`, with three
  reengineering increments applied in the working copy.
- Six pure OO services in `classes/RosarioSIS/Core/`:
  `GradebookPointsCalculator`, `EligibilityEvaluator`,
  `AttendanceDailyCalculator`, `ScheduleConflictChecker`,
  `FinalGradeCalculator`, `CreditPolicy`, plus four value objects
  (`GradebookConfig`, `GradebookResult`, `ScheduleDecision`,
  `SemesterGradeResult`).
- A 14-scenario golden-master characterization suite with a scripted,
  resettable academic seed (one command: `php run.php`).
- Evidence documents: evaluation, recovery (15 traced business
  rules), baseline metrics, Delta design, decision log D-01..D-14,
  increment reports, verification/quality report, economics report,
  final report.
- No database schema change was made in the three transformation
  increments; the SCR audit trail added one new table, `audit_log`
  (migration files in `installer/`, rollback = `DROP TABLE
  audit_log`, executed and verified on the test database).
  Behaviour is preserved:
  14/14 characterization scenarios identical at baseline, after every
  increment and at final verification.

Pending at handover: team repository and tags (blocked on members'
GitHub accounts), second-member review, Surprise Change Request
confirmation, effort actuals, demo-laptop verification. See
Section 8.

## 2. Clean-checkout setup (target: running + tests within 30 minutes)

Verified environment: Ubuntu 24.04.5 LTS, **PHP 8.3.6**,
**MariaDB 10.11.14**, RosarioSIS 13.1. PHP extensions required:
`mysqli`, `pdo_mysql`, `intl`, `mbstring`, `gd`, `curl`, `xml`,
`zip`, `gettext`. PostgreSQL is supported upstream but was not
exercised by this project; use MariaDB/MySQL for the demo path.
Report-card PDF additionally needs `wkhtmltopdf` (not installed in
the verification environment; PDF rendering is uncharacterized).

Steps:

1. Clone the team repository (once created) or copy the working tree.
   Check out the required tag: `baseline`, `increment-1`,
   `increment-2`, `increment-3` or `final-freeze`.
2. Create a MariaDB database and user for the application, for
   example database `rosariosis_db` with utf8mb4 /
   utf8mb4_unicode_520_ci. Use your own local password.
3. Create `config.inc.php` in the application root from the sample
   below. **Never commit the real file or any real credential.**
4. Serve the application root, for example with the PHP built-in
   server on `127.0.0.1:8087`, and open `InstallDatabase.php` once.
   Expected result: “Success: database installed.” (99 tables,
   3 triggers, 6 routines, 4 views on MariaDB.)
5. Open `diagnostic.php` as administrator. Expected result: “Your
   RosarioSIS installation is properly configured.”
6. Log in with the installer-seeded accounts and complete the admin
   first-login password change. Installer seed: 1 school
   (Default School), 1 student, admin/teacher/parent users, and no
   courses, schedule, attendance or grades. For a meaningful demo,
   either enter data through the UI or use the characterization seed
   (Section 3), which builds a full academic chain in a separate
   test database.
7. Run the characterization suite (Section 3). Expected result:
   14/14 PASS in about 4 seconds after database setup.

Sample configuration (placeholders only — replace locally, do not
commit):

```php
<?php
// config.inc.php — local only, never commit real credentials.
$DatabaseServer = '127.0.0.1';
$DatabasePort = '3306';
$DatabaseUsername = '<local-db-user>';
$DatabasePassword = '<local-db-password>';
$DatabaseName = 'rosariosis_db';
$DatabaseType = 'mysql';
```

Confirm exact variable names against `config.inc.sample.php` /
installer directions in the checked-out tree before use; if they
differ, follow the tree, not this sample.

Troubleshooting from verification: if trigger creation fails with a
file-ownership error, the MariaDB data directory is probably inside a
setgid/shared folder — move the disposable data directory to a normal
local path (for example under `/tmp` on Linux) and reinstall. This
was an environment filesystem issue, not a RosarioSIS code failure.

Demo accounts note: use only installer-seeded or team-created demo
accounts with demo data. Change default passwords on any machine
that leaves the demo room, and never put real student data or real
credentials in the repository (brief E6 and Section 4.7).

## 3. Characterization suite

Location in the team repository: `tests/characterization/`
(`seed.php`, `run.php`, `golden.json`, `README.md`). Until the
repository exists, the suite lives in the project workspace
characterization folder and resolves the application root from the
`ROSARIOSIS_ROOT` environment variable.

```bash
cd tests/characterization
php run.php
```

The runner drops and recreates a dedicated test database (the name
must contain `test` unless explicitly overridden), imports the
installer schema, applies the deterministic academic seed (13
students, 7 courses, 8 course periods, schedule, attendance,
gradebook, final grades, eligibility boundary cases), runs scenarios
CT-01..CT-14 against the real code and compares normalized outputs
with `golden.json`. Database settings come from
`ROSARIOSIS_TEST_DB_HOST`, `ROSARIOSIS_TEST_DB_PORT`,
`ROSARIOSIS_TEST_DB_USER`, `ROSARIOSIS_TEST_DB_PASSWORD` and
`ROSARIOSIS_TEST_DB_NAME` environment variables, or from the
application `config.inc.php`. No password is stored in the suite.

Rules for maintainers:

- Normal mode never writes the golden file. `--capture-golden` was
  used once on untouched code; do not recapture to make a failing
  run pass.
- Gate: at least 95% identical results; with 14 scenarios that means
  14/14 in practice. Classify every difference as intended change,
  defect fixed or regression. A regression blocks merge/tag.
- Add new scenarios for new behaviour (for example an SCR slice)
  separately from the original baseline set so percentages compare
  like with like.
- No coverage percentage is claimed (no Xdebug/PCOV was available).
  If coverage tooling becomes available, measure and record it;
  until then, do not invent a figure.

## 4. Repository layout and tags plan

```text
<team-repo>/                      RosarioSIS tree at upstream baseline
  classes/RosarioSIS/Core/         Delta services (per increment)
  modules/                         existing code; adapters edited in place
  tests/characterization/          seed.php, run.php, golden.json, README.md
  docs/                            milestone and increment reports
  README.md                        clone -> install -> run -> test in 30 min
  DECISIONS.md                     decision log (traceability)
  EFFORT_LOG.md                    person-hours vs 135-hour budget
  AI_USE_LOG.md                    AI assistance record
  config.inc.sample.php            sample only; real config gitignored
```

Workflow: `main` always runnable; work branches named
`ws<n>/<short-name>`; merge only with the suite green and a second
member's review; small meaningful commits authored by the member who
did the work, with messages tracing to decision-log entries. Tags:
`baseline` (untouched system, suite green), `increment-1`,
`increment-2`, `increment-3`, `final-freeze`. Each increment state is
currently preserved by its patch and report; apply and commit them
genuinely per author once GitHub accounts are available. No
credentials, no real `config.inc.php`, no confidential data; seeded
demo data only; GPL-2.0 notices preserved.

## 5. Architecture and maintenance guidance

Entry points are unchanged: `index.php`, then
`Modules.php?modname=...`, then the `Warehouse.php` bootstrap, then
the module page script. After the Delta, touched page scripts are
thin adapters: they read session/request context, run existing SQL,
build explicit inputs, call one service, persist with existing
helpers and render existing HTML/warnings. Services in
`classes/RosarioSIS/Core/` are pure PHP: no SQL, no session/request
reads, no globals, no echo, no current-date reads. Same inputs give
same outputs, which is what makes them testable.

To change a calculation rule safely:

1. Find the rule in the recovery catalogue (BR-01..BR-15) and its
   service. Check the decision log for why it behaves that way.
2. Add or extend a characterization scenario that pins current
   behaviour, including boundary cases (null/N/A, zero, weighted and
   unweighted, half-day, exact duplicate).
3. Change the service only; keep adapter SQL, persistence, warning
   strings and order unchanged unless the change requires otherwise.
4. Run `php run.php`; classify any difference. Re-measure metrics
   with the same scripts if the change touches the frozen core.
5. Record the decision, effort and AI use; get a second-member
   review before merging.

Behaviour quirks that must not be “fixed” silently: eligibility
precedence INCOMPLETE before FAILING before BORDERLINE; final-grade
null N/A for excused/extra-credit-only work; percent clamping and
one-decimal rounding; attendance state strings `1.0`, `.5`, `0.0`;
scheduling warn-and-confirm versus exact-duplicate refusal; semester
unconfigured percentages contributing zero; credit only at or above
passing GP. A suspected fault is recorded and changed only as a
classified defect fix.

Database logic stays in the database: the `credit()` function,
class-rank procedure and report-card triggers were not moved into
PHP. If you change a rule that lives partly in SQL, change and test
both halves, and remember both installer schemas (PostgreSQL and
MySQL) must be updated together for any schema change.

## 6. Rollback procedure

Code rollback is checkout/revert to the previous increment tag
(`increment-3` to `increment-2` to `increment-1` to `baseline`).
This was tested on a disposable copy on 30 December 2026 by
reverse-applying the three increment patches: the tree returned
byte-identical to the untouched baseline, and forward-applying
returned it byte-identical to the final state. Data rollback needs
no schema restore in this scope because no increment changed the
schema (the SCR `audit_log` table rolls back with
`DROP TABLE audit_log`; grade entry keeps working without it —
fail-open, verified). Restore the application database from your
pre-change
snapshot if derived rows were written, and rebuild the test database
by running the suite. Never test rollback on production data.

## 7. Known limitations and residual backlog

Priority order for future work:

1. **Report-card generation** (`ReportCardsGenerate()`, 806 lines)
   and the PDF path: uncharacterized, largest maintenance risk.
   Characterize rows, absences and PDF output before splitting.
2. **Automatic scheduler** conflict logic and **Students enrolment/
   rollover**: still procedural; extract behind characterization.
3. **PostgreSQL verification**: all project verification used
   MariaDB. Run installer, diagnostic, logins and suite on
   PostgreSQL before claiming dual-engine support for the Delta.
4. **Coverage measurement** with Xdebug/PCOV when available.
5. **Duplicate saved-grade protection**: no unique constraint stops
   duplicate `student_report_card_grades` rows for the same student,
   course period and marking period. Any schema fix must update both
   installer schemas with reconciliation and rollback.
6. **Shell coupling**: remaining core globals (33) are mostly display
   callbacks; long adapters remain where SQL/translation belongs.
   Address only with characterization of the affected screens.
7. **SQL construction patterns** and dual-schema drift: review
   casting/escaping consistency; consider generating one schema from
   the other only with full reconciliation evidence.
8. Modules outside the frozen core are untouched.

## 8. Pending items and owners

- Team repository, tags, second-member review, README/EFFORT_LOG/
  AI_USE_LOG in repo — blocked on Hamza Rafique Awan's and Ubaid
  Ullah Khan's GitHub usernames and repository owner.
- Instructor answers: M0–M3 late policy, Surprise Change Request,
  selected-files core acceptance, submission format. Draft questions
  are prepared; Muhammad Ali to send from his university email.
- Roles and 45-hour budget confirmation for
  Hamza and Ubaid; actual effort logging by every member.
- Demo-laptop setup and timed clean-checkout test; record versions
  and setup time; keep a backup laptop or database snapshot.
- Exact M5 presentation/demo date inside 4–17 January 2027.
