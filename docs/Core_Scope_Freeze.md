# Core Scope Freeze — RosarioSIS Academic Performance Core

COMP-473 Software Re-engineering CCP, Dr. Rashid Naseem, Fall 2026.
Team of 3: Muhammad Ali, Hamza Rafique Awan, Ubaid Ullah Khan.
Freeze date: 30 December 2026.

## Decision

The in-scope core is frozen as the 29 PHP files listed in
`core_files.txt`, drawn from five interacting modules: Students,
Scheduling, Attendance, Grades and Eligibility.

Upstream baseline measured:

- Repository: RosarioSIS
- Commit: `5eb503245dc40c680c079457bdd7dbf2f4639718`
- Measurement output: `core_size_evidence.txt`
- Per-file measurement: `core_size_evidence.csv`

This replaces the earlier approximate figure of about 10,048 selected
lines. The frozen measurement below is the figure to quote from now on.

## Measured size

Code lines are non-empty lines containing content outside comments.
Blank lines and comment-only lines are excluded from the code-line count.
Physical and non-empty totals are also recorded so the method can be
audited rather than trusted.

| Module | Files | Physical lines | Non-empty lines | Code lines | Comment-only lines | Globals | Functions | Functions over 100 lines |
|---|---:|---:|---:|---:|---:|---:|---:|---:|
| Students | 5 | 1,760 | 1,496 | 1,320 | 176 | 1 | 3 | 2 |
| Scheduling | 4 | 2,457 | 2,081 | 1,711 | 370 | 11 | 24 | 3 |
| Attendance | 7 | 2,603 | 2,183 | 1,912 | 271 | 9 | 18 | 0 |
| Grades | 7 | 5,684 | 4,722 | 3,872 | 850 | 9 | 38 | 8 |
| Eligibility | 6 | 1,106 | 898 | 809 | 89 | 5 | 7 | 0 |
| **Frozen core** | **29** | **13,610** | **11,380** | **9,624** | **1,756** | **35** | **90** | **13** |

Eligibility against the brief:

- Team-of-3 minimum: 8,000 in-scope code lines.
- Frozen core: **9,624 code lines**.
- Margin: **1,624 code lines**, or about **20.3% above** the minimum.
- Modules represented: **5**.
- Classes in the frozen core: **0**. The core is procedural, so the
  transformation path is procedural-to-object-oriented migration.
- Longest routine: `ReportCardsGenerate()` in
  `modules/Grades/includes/ReportCards.fnc.php`, spanning 806 physical
  lines from line 323 to line 1128 at the measured commit.

## Why these files form one core

The selected files follow one academic workflow rather than collecting
unrelated large files:

1. **Students** creates and enrols the student record.
2. **Scheduling** places that student into course periods, checks
   conflicts and calculates filled seats.
3. **Attendance** records period attendance for the scheduled student
   and derives daily totals, summaries and percentages.
4. **Grades** calculates final grades, GPA-related rows, class rank and
   report-card output for the scheduled courses.
5. **Eligibility** uses the student's scheduled course-period gradebook
   performance to record passing, borderline, failing or incomplete
   eligibility, and manages eligibility activities and entry times.

The interaction is visible in the code and data model: scheduling links
students to course periods; attendance and gradebook records are scoped
by student and course period; report-card generation combines grades,
GPA and absence information; eligibility entry joins students, schedule,
gradebook assignments and gradebook grades before writing eligibility
codes.

One correction from reading the code: eligibility is driven directly by
gradebook performance in `EnterEligibility.php`. Attendance is part of
the same academic-performance workflow and report-card evidence, but an
attendance-only eligibility flip must not be assumed until recovery
proves such a rule in configuration or another code path.

## Frozen file list and role

### Students — identity and enrolment

| File | Code lines | Role in core |
|---|---:|---|
| `modules/Students/Student.php` | 700 | Main student record entry point |
| `modules/Students/includes/General_Info.inc.php` | 209 | General student information form/data |
| `modules/Students/includes/Enrollment.inc.php` | 150 | Enrolment display and editing |
| `modules/Students/includes/Enrollment.fnc.php` | 142 | Next-year enrolment eligibility and rollover logic |
| `modules/Students/includes/SaveEnrollment.fnc.php` | 119 | Saves student enrolment records |

### Scheduling — course-period placement

| File | Code lines | Role in core |
|---|---:|---|
| `modules/Scheduling/Schedule.php` | 591 | Student schedule viewing and editing |
| `modules/Scheduling/Scheduler.php` | 509 | Automatic scheduling and conflict handling |
| `modules/Scheduling/includes/Courses.fnc.php` | 582 | Course-period conflict, option and update logic |
| `modules/Scheduling/includes/calcSeats0.fnc.php` | 29 | Filled-seat calculation |

### Attendance — capture and aggregation

| File | Code lines | Role in core |
|---|---:|---|
| `modules/Attendance/TakeAttendance.php` | 490 | Teacher attendance capture |
| `modules/Attendance/AddAbsences.php` | 289 | Bulk absence entry |
| `modules/Attendance/Percent.php` | 300 | Attendance percentage reporting |
| `modules/Attendance/includes/DailySummary.php` | 352 | Daily attendance summary |
| `modules/Attendance/includes/StudentSummary.php` | 228 | Student attendance summary |
| `modules/Attendance/includes/UpdateAttendanceDaily.fnc.php` | 175 | Daily totals and minutes-present calculation |
| `modules/Attendance/includes/AttendanceCodes.fnc.php` | 78 | Attendance-code presentation and meaning |

### Grades — calculation and reporting

| File | Code lines | Role in core |
|---|---:|---|
| `modules/Grades/InputFinalGrades.php` | 1,337 | Final-grade input and grade display logic |
| `modules/Grades/FinalGrades.php` | 413 | Final-grade/report view entry point |
| `modules/Grades/includes/FinalGrades.inc.php` | 478 | Final-grade calculation and saving |
| `modules/Grades/includes/Grades.fnc.php` | 231 | GPA, total, class-average and rank helpers |
| `modules/Grades/includes/ClassRank.inc.php` | 47 | Class-rank calculation trigger/logic |
| `modules/Grades/ReportCards.php` | 85 | Report-card entry point |
| `modules/Grades/includes/ReportCards.fnc.php` | 1,281 | Report-card generation, GPA and absence reporting |

### Eligibility — academic standing

| File | Code lines | Role in core |
|---|---:|---|
| `modules/Eligibility/EnterEligibility.php` | 287 | Gradebook-driven eligibility calculation and entry |
| `modules/Eligibility/Student.php` | 147 | Individual student eligibility view |
| `modules/Eligibility/StudentList.php` | 94 | Eligibility student list |
| `modules/Eligibility/Activities.php` | 107 | Eligibility activities |
| `modules/Eligibility/AddActivity.php` | 87 | Add eligibility activity |
| `modules/Eligibility/EntryTimes.php` | 87 | Eligibility entry-time configuration |

## Exclusions

Menus, dashboard widgets, labels, letters, transcripts, honor-roll
reporting, assignment-file handling and general administration screens
are outside the frozen core. They may still be used to run or demonstrate
the complete system, but their lines are not counted toward the 8 KLOC
core requirement and their behaviour is not claimed as transformed
unless a later, recorded scope change adds them.

Shared `ProgramFunctions/` helpers and vendored libraries are also
outside the frozen core count. If an increment extracts logic into a new
service file, that new file is reported separately; it does not inflate
the baseline core size.

## Change control

- Baseline metrics use this exact list at the measured upstream commit.
- A file may be added or removed only through a dated decision-log entry
  explaining the workflow reason and re-measuring the core.
- Characterization scenarios must cover all five modules and the
  interactions between them before transformation begins.
- The instructor approved proceeding with RosarioSIS on 30 December
  2026. His reply did not separately answer the selected-files-core,
  late-milestone or Surprise Change Request questions, so those remain
  explicit confirmation items rather than assumed approvals.
