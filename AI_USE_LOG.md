# AI Use Log

AI assistance (Muse, Meta AI) was used under Muhammad Ali's direction
for candidate research and measurement, document drafting,
implementation of the three transformation increments, and
verification runs, on 29–30 December 2026. All outputs were reviewed
against the course brief and the characterization suite
(14/14 identical at every increment). Dates in this repository are
real; nothing is backdated to the M0–M3 milestone windows.

On 31 December 2026, after the instructor confirmed the team may
independently select an appropriate Surprise Change Request, AI
assistance was also used to implement the SCR thin slice — an audit
trail for final-grade and eligibility changes (brief C8
security/compliance type) — and to fix a fail-open defect found by
executing the rollback test (dropping `audit_log` on the test
database exposed a fatal error path in the audit insert; the adapters
were changed to a silent query so grade entry keeps working without
the table, then the migration was re-applied and audit rows verified
to resume). The characterization gate stayed 14/14 identical and the
SCR scenarios passed 8/8.

No commits, reviews or contributions are fabricated for Hamza Rafique
Awan or Ubaid Ullah Khan; their genuine review commits and viva
preparation are pending.
