# Economics and Effort Report — RosarioSIS CCP

COMP-473 Software Re-engineering CCP, WS7 economics section for M4
(brief C4: declare capacity in person-hours, log effort weekly,
report variance in M4, explain any overrun over 20%). Report date:
**30 December 2026**. Dates are real: candidate research 29 Dec,
approval/core freeze/local run/M1/recovery/safety net/Delta/all three
increments/verification 30 Dec. Nothing is backdated to the M0–M3
windows, which had already passed when work started.

## 1. Declared budget

Declared capacity (Team Charter, M0 evidence): **135 person-hours**,
45 per member for 30 Dec 2026 – 17 Jan 2027, alongside other courses.
Team confirmation of the 45-hour figure by Hamza Rafique Awan and
Ubaid Ullah Khan is still pending, so the budget is a declared plan,
not yet an agreed commitment.

Allocation by workstream (Delta Plan §7):

| Workstream | Estimate (person-hours) | State at 30 Dec 2026 |
|---|---:|---|
| WS1 Evaluate and decide | 10 | Done (M1 report) |
| WS2 Recover | 18 | Done (Recovery Package, 15 business rules) |
| WS3 Safety net | 22 | Done (seed, 14 scenarios, baseline metrics) |
| WS4 Plan the Delta | 12 | Done (Delta design, decision log) |
| WS5 Transform | 46 | Implementation/verification done; review + tagging outstanding |
| WS6 Verify and assess | 12 | Done (Verification and Quality Report) |
| WS7 Justify and hand over | 15 | Economics done; final report/handover/demo pending |
| **Total** | **135** | |

Increment estimates inside WS5: Increment 1 = 16h, Increment 2 = 14h,
Increment 3 = 16h, each including implementation, regression runs,
increment report and review.

## 2. Effort actually spent — honest status

**Actual person-hours have not been logged yet.** This is stated
plainly because C4 variance cannot be computed without actuals, and
inventing them would violate the brief's honest-evidence rule.

What is known and evidenced:

- Work sessions took place on 29 Dec 2026 (candidate research,
  RosarioSIS/MyBB comparison, approval email draft) and 30 Dec 2026
  (approval, core freeze, local run, M1, recovery, safety net, Delta
  design, Increments 1–3, verification/economics/M4 pack), carried
  out by Muhammad Ali with Muse. Each increment report records that
  implementation and verification completed in one working session on
  30 Dec; review and tagging are outstanding.
- No contribution is fabricated for Hamza Rafique Awan or Ubaid Ullah
  Khan: their GitHub accounts, roles and
  person-hour agreement are unconfirmed, and no commits exist yet in
  their names (Decision Log D-12).
- AI assistance (Muse) was used for research measurement, drafting,
  implementation and verification under Muhammad Ali's direction;
  this is disclosed here and belongs in the repository `AI_USE_LOG.md`
  when the repository is created.

Consequence for C4: variance = (actual − 135) / 135 cannot yet be
reported. The overrun rule is therefore **not yet evaluable** — neither
"within budget" nor "overrun" is claimed. The remaining WS5 review/
tagging, WS7 final report/handover/demo preparation, repository
creation, SCR thin slice (if assigned) and demo-laptop verification
still have to be logged as they happen. The effort log template in
§6 is ready for the team to fill; entries must be made when work
happens and never edited retrospectively to fit the budget.

Schedule observation (not an effort claim): technical work is ahead
of the execution-plan dates (all increments done 30 Dec against
targets of 2/3/6 Jan), because sessions were concentrated. That says
nothing about person-hours until actuals are logged, and the
remaining risk is not implementation but repository/review/SCR/
demo-laptop items that depend on other people.

## 3. Cost model (explicit assumptions)

No salary or market-rate data was collected for this CCP, so no
market cost is claimed. The model below is parametric: insert a rate
only as a labelled assumption.

- **Assumption A1 (to confirm):** blended team rate `R` currency
  units per person-hour. Illustrative values only: R = 500, 1,000,
  2,000. These are placeholders for sensitivity, not researched
  Pakistani market rates.
- **Assumption A2:** effort = declared budget 135 person-hours until
  actuals replace it.
- **Assumption A3:** no licence, hosting or tooling cost: RosarioSIS
  is GPL-2.0, PHP/MariaDB are free, characterization uses plain PHP
  with no new dependency. Demo-laptop hardware already exists.
- **Assumption A4:** maintenance saving is not measured; §4 uses
  break-even reasoning instead of inventing a saving figure.

| Scenario | Effort (h) | Cost at R=500 | Cost at R=1,000 | Cost at R=2,000 |
|---|---:|---:|---:|---:|
| Declared budget | 135 | 67,500 | 135,000 | 270,000 |
| Budget +20% (C4 explanation threshold) | 162 | 81,000 | 162,000 | 324,000 |
| Transformation only (WS5 estimate) | 46 | 23,000 | 46,000 | 92,000 |

Currency units are whatever unit R is expressed in. If the team later
adopts a real rate, only R changes; the structure stands.

## 4. Benefit and break-even reasoning

Benefits actually delivered and evidenced (not projected):

- A one-command characterization safety net (14 scenarios, ~4s)
  where upstream had zero automated tests. Every future change to
  the core can now be regression-checked in seconds instead of by
  manual page testing.
- Six pure OO services with explicit inputs replacing duplicated/
  embedded calculation logic in four modules; three business rules
  that had two homes now have one.
- Recovered documentation: architecture, data model, 15 traced
  business rules, decision log — comprehension cost for the next
  maintainer is paid once, here, instead of per change.
- No schema change and no behaviour change in the three
  transformation increments: zero data-migration risk was taken
  there, and rollback was tested end to end. The SCR audit trail
  later added one new table (`audit_log`) by a pure
  `CREATE TABLE IF NOT EXISTS` migration; its rollback
  (`DROP TABLE audit_log`, grade entry still working, migration
  re-applied) was also executed on the test database, so the
  migration risk actually taken stayed minimal and measured.

Break-even form: let `S` be the maintenance effort saved per future
core change (hours) from having tests + service seams + recovered
rules, and `N` the number of such changes. The reengineering effort
pays back when `N × S ≥ 135` hours (or the eventual actual). The team
has not measured `S`, so no payback period is claimed. Sensitivity
illustration only: if a future change saves 2h of manual regression
and comprehension, break-even is ~68 changes; at 5h saved, ~27
changes; at 10h saved (a rule change touching grades + eligibility,
previously two copies plus manual verification), ~14 changes. These
are arithmetic illustrations of the formula, not measured savings.

## 5. Why reengineering was the economical option (from M1)

- **Freeze:** cheapest now, but zero tests/globals/duplicated rules
  remain and every future change stays risky; also fails the CCP
  transformation purpose.
- **Replace:** new product cost plus data migration from a 99-table
  model, retraining and feature mismatch; accumulated school rules
  may not map. Highest stakeholder disruption.
- **Redevelop:** clean design but must recreate roles, reports,
  marking-period hierarchy and edge cases; highest effort and
  behaviour-loss risk, unrealistic in the timetable.
- **Wrap only:** modernizes access without touching untested
  procedural calculation logic; does not deliver OO migration.
- **Reengineer incrementally (selected):** preserves behaviour and
  data, spends effort only on the measured worst core, stays runnable
  after each increment, and produces before/after evidence. Its main
  cost is the characterization seed/suite (WS3, 22h estimate), which
  is also its main reusable asset.

Risk to the economics: the two numeric target misses (globals,
long functions) mean shell-level maintenance cost is largely
unchanged; savings concentrate in calculation/policy changes. If
future work is mostly report/PDF changes, payback is slower — the
806-line report-card routine is the named residual.

## 6. Effort log template (to be kept in the team repository)

One row per work session, logged by the member who did the work, in
the week it happens. AI-assisted sessions are marked as such.

| Date | Member | Workstream | Hours | Output / evidence | AI-assisted? |
|---|---|---|---:|---|---|
| 2026-12-29 | Muhammad Ali | WS1 | _to log_ | Candidate research, RosarioSIS choice, approval draft | Yes (Muse) |
| 2026-12-30 | Muhammad Ali | WS1–WS6 | _to log_ | Approval, freeze, local run, M1, recovery, safety net, Delta, Inc 1–3, verification | Yes (Muse) |
| _date_ | _member_ | _WS_ | _hours_ | _output_ | _yes/no_ |

Weekly roll-up against the 135-hour budget goes in the same file;
variance over 20% (actual > 162h) must be explained in the final
report per C4. Until actuals exist, the M4 economics position is:
budget declared, allocation stated, actuals pending, cost model
parametric, break-even formula given, no saving invented.
