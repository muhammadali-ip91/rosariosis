-- Surprise Change Request (31 Dec 2026): audit trail table.
-- Apply once on existing PostgreSQL installations.
-- Rollback: DROP TABLE audit_log;
CREATE TABLE IF NOT EXISTS audit_log (
    id serial PRIMARY KEY,
    action varchar(40) NOT NULL,
    actor_id integer,
    student_id integer NOT NULL,
    course_period_id integer,
    marking_period_id integer,
    old_value varchar(100),
    new_value varchar(100),
    created_at timestamp DEFAULT current_timestamp
);
