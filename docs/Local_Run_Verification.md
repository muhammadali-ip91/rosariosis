# Local Run Verification — RosarioSIS

COMP-473 Software Re-engineering CCP.
Verification date: 30 December 2026.
Upstream commit: `5eb503245dc40c680c079457bdd7dbf2f4639718`.

## Result

RosarioSIS was installed and run locally in Muse's Ubuntu environment.
The database installer completed successfully, the diagnostic page
reported that the installation was properly configured, and the seeded
admin, teacher, student and parent accounts all logged in successfully.

This proves the selected system is runnable with a local MariaDB
database. It does **not** yet prove the setup on the team's demo laptop;
that machine still needs the same check with its own PHP/XAMPP and
MariaDB installation before the live demo.

## Environment

| Component | Verified version |
|---|---|
| Operating system | Ubuntu 24.04.5 LTS |
| PHP | 8.3.6 |
| MariaDB | 10.11.14 |
| RosarioSIS | 13.1 |
| Web server | PHP built-in server on `127.0.0.1:8087` |
| Database | `rosariosis_db`, utf8mb4 / utf8mb4_unicode_520_ci |

PHP extensions verified present included `mysqli`, `pdo_mysql`,
`intl`, `mbstring`, `gd`, `curl`, `xml`, `zip` and `gettext`.

## Installation evidence

- A clean runtime copy was made from the measured upstream clone; the
  candidate clone itself was not modified.
- `config.inc.php` was created for MySQL/MariaDB on port 3307. The file
  is local runtime configuration and must not be committed with real
  credentials.
- `InstallDatabase.php` returned: **“Success: database installed.”**
- Database objects after installation:
  - 99 tables
  - 3 triggers
  - 6 routines
  - 4 views
- `diagnostic.php` returned: **“Your RosarioSIS installation is
  properly configured.”**
- The `config` table recorded RosarioSIS version **13.1** and login
  enabled.

## Seeded data and login checks

Initial seeded records:

| Record type | Count |
|---|---:|
| Schools | 1 (`Default School`, school year 2026) |
| Students | 1 |
| Staff/users | 3 |
| Courses | 0 |
| Course periods | 0 |
| Schedule entries | 0 |
| Attendance period records | 0 |
| Gradebook grade records | 0 |

Login results:

| Account | Result |
|---|---|
| Admin | Logged in; first-login password change completed; dashboard showed Default School, school year 2026-2027 and marking periods |
| Teacher | Logged in successfully; dashboard/logout present |
| Student | Logged in successfully; dashboard/logout present |
| Parent | Logged in successfully; dashboard/logout present |

The admin dashboard exposed the Students, Scheduling, Grades,
Attendance and Eligibility areas required by the frozen core.

## Important seed limitation

The installer seed is only a template: one school, one student and
three staff/parent users, with no courses or academic activity.
Characterization testing therefore needs a scripted, resettable seed
that creates course periods, schedule entries, attendance records,
gradebook assignments/grades, final grades and eligibility records
before golden outputs are captured.

## Troubleshooting note

The first installation attempt used a MariaDB data directory inside the
shared workspace and failed while creating triggers because MariaDB
could not copy file ownership in that setgid directory. Moving the
disposable MariaDB data directory to `/tmp` allowed the same installer
to complete successfully. This was an environment filesystem issue, not
a RosarioSIS code failure. The failed attempt is recorded here so the
successful result is not presented as if setup were effortless.

## Remaining demo-laptop checks

1. Install or confirm PHP and MariaDB/XAMPP on the actual demo laptop.
2. Repeat database creation, `config.inc.php`, installer and diagnostic
   checks there.
3. Confirm all four roles can log in offline.
4. Record the exact versions and setup time for the README clean-checkout
   requirement.
5. Keep a backup laptop or exported database snapshot for demo day.
