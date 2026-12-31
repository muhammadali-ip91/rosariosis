# Architecture Diagrams — RosarioSIS Academic Performance Core

Mermaid diagrams (rendered by GitHub). Facts are taken from
`docs/Recovery_Package.md` and `docs/Delta_Design_and_Reengineering_Plan.md`.

## 1. Before architecture (baseline, upstream 5eb5032)

Page-controller scripts mix request handling, session/global state, SQL,
business rules and HTML output. The frozen core has 0 classes, 35 global
statements and no automated tests.

```mermaid
flowchart TD
    Browser --> Index["index.php<br/>login"]
    Browser --> Modules["Modules.php?modname=...<br/>page controllers"]
    Modules --> Warehouse["Warehouse.php<br/>bootstrap"]
    Modules --> PageScripts["Module page scripts<br/>Grades / Attendance / Eligibility<br/>Scheduling / Students"]
    PageScripts --> Globals["Globals + $_SESSION + $_REQUEST<br/>school, syear, marking period,<br/>student, course period, config, date"]
    PageScripts --> Rules["Business rules embedded<br/>in procedural functions<br/>duplicated gradebook aggregation"]
    PageScripts --> SQL["Hand-built SQL<br/>281 DB helper calls in core"]
    SQL --> DB[("MariaDB / PostgreSQL<br/>95 tables, triggers,<br/>routines, views")]
    PageScripts --> HTML["echo HTML output"]
```

## 2. After architecture (Increment 3 state)

Strangler migration: page scripts stay as thin adapters owning session,
config, SQL, persistence and rendering. Calculation and policy decisions
live in pure OO services under `classes/RosarioSIS/Core/`
(namespace `RosarioSIS\Core`) with explicit inputs — no SQL, no session,
no globals, no current-date reads inside services.

```mermaid
flowchart TD
    Browser --> Adapters["Thin adapters<br/>FinalGrades.inc.php, EnterEligibility.php,<br/>UpdateAttendanceDaily.fnc.php, Schedule.php"]
    Adapters -->|"explicit inputs<br/>config/date/context as arguments"| Services
    subgraph Services["OO services — classes/RosarioSIS/Core"]
        GPC["GradebookPointsCalculator"]
        EE["EligibilityEvaluator"]
        ADC["AttendanceDailyCalculator"]
        SCC["ScheduleConflictChecker"]
        FGC["FinalGradeCalculator"]
        CP["CreditPolicy"]
        VO["Value objects<br/>GradebookConfig, GradebookResult,<br/>ScheduleDecision, SemesterGradeResult"]
    end
    Services -->|"result / decision objects"| Adapters
    Adapters --> SQL["SQL + persistence<br/>schema unchanged in increments;<br/>SCR added audit_log"]
    SQL --> DB[("MariaDB / PostgreSQL<br/>credit() and class-rank<br/>logic stay in database")]
    Adapters --> HTML["HTML rendering"]
```

## 3. Core module interaction

Chain: Student → Enrolment → Schedule → Attendance/Grades →
Report Card / Eligibility. Automatic eligibility is gradebook/GPA-driven;
attendance affects report-card absences, not eligibility directly.

```mermaid
flowchart LR
    Students["Students<br/>students +<br/>student_enrollment"] --> Scheduling["Scheduling<br/>courses, course_periods,<br/>schedule"]
    Scheduling --> Attendance["Attendance<br/>attendance_period →<br/>attendance_day"]
    Scheduling --> Grades["Grades<br/>gradebook assignments/grades →<br/>student_report_card_grades"]
    Grades --> Eligibility["Eligibility<br/>gradebook-driven codes<br/>PASSING / BORDERLINE /<br/>FAILING / INCOMPLETE"]
    Grades --> ReportCard["Report Card<br/>percent, letter, GPA,<br/>credits, class rank"]
    Attendance --> ReportCard
```

## 4. Characterization safety-net flow

Golden outputs were captured from untouched code before any change.
Every increment had to reproduce them exactly: 14/14 identical
(brief minimum 95%; with 14 scenarios, 13/14 = 92.9% would fail).

```mermaid
flowchart TD
    Seed["Deterministic academic seed<br/>dedicated rosariosis_test database"] --> Capture["Capture golden.json<br/>from untouched baseline<br/>CT-01 to CT-14"]
    Capture --> Inc["Apply one increment<br/>Increment 1 / 2 / 3"]
    Inc --> Run["php run.php<br/>reset + seed + run<br/>one command"]
    Run --> Compare{"Compare with<br/>golden.json"}
    Compare -->|"14/14 identical"| Accept["Accept increment<br/>branch increment-1/2/3"]
    Compare -->|"any difference"| Classify["Classify: intended change /<br/>defect fixed / regression<br/>never edit golden to pass"]
    Classify --> Rollback["Fix or roll back<br/>to previous branch"]
    Rollback --> Inc
```

## 5. Core data model (ER-style)

Highest-risk shared dependency is `course_periods`; it connects
schedule, attendance, grades and eligibility. No schema change was
made in any of the three transformation increments; the SCR audit
trail later added one new table, `audit_log` (not shown above,
written by `AuditTrailRecorder` from the grade/eligibility
adapters).

```mermaid
erDiagram
    students ||--o{ student_enrollment : "enrolled as"
    students ||--o{ schedule : "scheduled in"
    course_periods ||--o{ schedule : "has seats in"
    students ||--o{ attendance_period : "marked in"
    course_periods ||--o{ attendance_period : "taken for"
    students ||--o{ attendance_day : "daily state"
    course_periods ||--o{ gradebook_assignments : "has"
    gradebook_assignments ||--o{ gradebook_grades : "scored in"
    students ||--o{ gradebook_grades : "earns points"
    students ||--o{ student_report_card_grades : "final grade"
    course_periods ||--o{ student_report_card_grades : "graded in"
    students ||--o{ eligibility : "code per period"
    course_periods ||--o{ eligibility : "evaluated in"
```
