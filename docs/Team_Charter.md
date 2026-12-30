# Team Charter — COMP-473 CCP (RosarioSIS)

Team of 3, Dr. Rashid Naseem, Fall 2026. Charter date: 30 December 2026
(M0 window was 26 Oct–1 Nov 2026; submitted late with real dates).
System approved 30 Dec 2026. Work period covered: 30 Dec 2026 –
17 Jan 2027 (M5 window end).

| Member | Registration | Role |
|---|---|---|
| Muhammad Ali | B23F0001SE004 | Team lead / architecture |
| Hamza Rafique Awan | B23F0001SE024 | Recovery & transformation engineer — **confirm karna hai** |
| Ubaid Ullah Khan | B23F0241SE042 | Platform, data & verification engineer — **confirm karna hai** |

Registration numbers for Hamza and Ubaid are carried from the approval
email and must be confirmed with them (see end of file). Roles for Hamza
and Ubaid are proposed from their FYP strengths (Hamza: deep
learning/grading logic; Ubaid: full-stack web/backend) and are marked
"confirm karna hai" until the team agrees them in person.

## Workstream owners (brief §4.3 — every member contributes to every
workstream; one owner coordinates and documents each)

In a team of 3 the brief expects one member to own two workstreams; here
the split is 3/2/2 so no one is a single point of failure in viva.

| WS | Workstream | Owner | Why this owner |
|---|---|---|---|
| WS1 | Evaluate and decide | Muhammad Ali | Led candidate research and approval justification |
| WS2 | Recover (architecture/design/data, business rules) | Hamza Rafique Awan — confirm karna hai | Grading/eligibility rule logic is calculation-heavy, closest to his FYP grading work |
| WS3 | Build the safety net (characterization tests, baseline) | Ubaid Ullah Khan — confirm karna hai | Backend/full-stack: test harness, DB seeding, one-command runner |
| WS4 | Plan the Delta (target OO design, increments, rollback) | Muhammad Ali | Architecture role; Delta design is the lead's core decision |
| WS5 | Transform (3 increments, smells, data migration) | Hamza Rafique Awan — confirm karna hai | Service extraction is logic work; pairs with WS2 knowledge |
| WS6 | Verify and assess (regression, metrics, classification) | Ubaid Ullah Khan — confirm karna hai | Owns the safety net, so owns proving behaviour preservation |
| WS7 | Justify and hand over (economics, handover pack) | Muhammad Ali | Lead owns budget, report argument and handover |

Cross-check rule: the owner of an increment never sole-reviews it. A
second member reviews the diff and the regression results before the tag
is created; reviewer name goes in the increment report.

## Person-hour budget (C4)

Declared capacity for 30 Dec 2026 – 17 Jan 2027 (19 days, alongside other
courses including the COMP-443 CCP demo on 5 Jan):

| Member | Budget (person-hours) | Basis |
|---|---|---|
| Muhammad Ali | 45 | ~2.5 h/day average, heavier 11–14 Jan report days |
| Hamza Rafique Awan | 45 | Same basis — confirm karna hai |
| Ubaid Ullah Khan | 45 | Same basis — confirm karna hai |
| **Team total** | **135** | Declared in M0 as required; variance reported in M4 |

Effort log: one shared log in the repository (`EFFORT_LOG.md`), each
member logs own hours weekly (date, hours, workstream, output). Log is
never edited retrospectively to fit the budget (§4.7 honest evidence);
an overrun over 20% is explained in the economics section, per C4.
These figures are a declared plan, not measured actuals.

## Git workflow (§4.7 — version control mandatory, every member commits)

- One team repository. Baseline commit = RosarioSIS upstream at a
  recorded commit hash, unmodified. All CCP work on top of it.
- Branches: `main` always runnable (C2). Work branches
  `ws<n>/<short-name>` (e.g. `ws5/eligibility-service`); merge to `main`
  only with characterization suite green and a second member's review.
- Commits: small, meaningful, authored by the member who did the work —
  no committing on someone else's behalf; contribution factor (§4.7) is
  read from this history. Message format:
  `[WS5] Extract EligibilityEvaluator service` + body tracing to
  objective/finding/decision-log entry (C6).
- Tags (3+ increments, brief §3): `baseline` (untouched system + safety
  net green), `increment-1`, `increment-2`, `increment-3`, `final-freeze`
  (M5). A tag is created only when: suite green, regression results
  recorded, increment report written, system runnable from clean checkout.
- Repository hygiene: no credentials, no `config.inc.php` with real
  secrets (sample config only), no confidential data (E6/§4.7); seeded
  demo data only. README must take a reviewer from clone to running
  system + tests within 30 minutes (C7) and is tested from a clean
  checkout before M4 submission and again before the demo.
- Decision log (`DECISIONS.md`) and AI-use log (`AI_USE_LOG.md`) live in
  the repo from day one; every transformation commit references one.

## Tagged increments plan (WS4/WS5 — detail in Reengineering Plan, M2)

Strangler approach: extract calculation/policy logic from the procedural
core into OO services behind the existing entry points, one service per
increment, behaviour proven identical by the characterization suite
before the next increment starts. Order is by risk (smallest,
best-covered rule set first); exact service per increment is fixed after
the M2 recovery package, not guessed here.

| Tag | Content (proposed) | Exit criteria |
|---|---|---|
| `baseline` | Untouched RosarioSIS + characterization suite (10+ scenarios) green + baseline metrics | One-command suite passes on unmodified code |
| `increment-1` | First service extraction (candidate: eligibility evaluation) | Suite green, differences classified (C1), increment report, runnable |
| `increment-2` | Second extraction (candidate: attendance aggregation or GPA calculation) | Same as above |
| `increment-3` | Third extraction / long-routine decomposition in core; 5+ smell types addressed across increments | Same as above + data reconciliation report (C3) |
| `final-freeze` | M5 freeze: report, handover pack, README verified clean-checkout | Demo rehearsed from this tag |

Rollback per increment: revert to previous tag; data changes ship with a
tested rollback script and reconciliation counts (C3). No big-bang
cutover (C2).

## Working agreements

- Daily 15-minute sync (in person or call) 30 Dec–17 Jan; blockers raised
  same day, especially local DB setup and suite failures.
- Honest evidence only: real dates, real authors, failures and missed
  targets reported with analysis (§4.7). Nothing backdated to M0–M3
  windows.
- Each member writes the report sections for their own workstreams and
  must be able to explain them in viva; lead edits for one coherent
  argument.
- AI use is logged per use (tool, purpose, what was accepted/changed) in
  `AI_USE_LOG.md` as the brief requires.

## Unconfirmed / Muhammad Ali se confirm karna hai

- Hamza's and Ubaid's roles and workstream ownership above — proposed,
  marked "confirm karna hai"; agree with them in person and update this
  charter with the agreed split before M0 submission.
- Hamza's and Ubaid's registration numbers (B23F0001SE024,
  B23F0241SE042).
- Person-hour budget (45 h each / 135 h total): each member confirms it
  is realistic against their other courses and exams in this window.
- Repository location/host (GitHub private vs university Git) and who
  creates it; all three need commit access from day one.
- Demo laptop owner and whether MariaDB/XAMPP is installed on it.
- Daily sync time that suits all three.
