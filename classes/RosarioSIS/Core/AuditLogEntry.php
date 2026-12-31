<?php
/**
 * Audit log entry (Surprise Change Request, 31 Dec 2026)
 *
 * Immutable value object describing one auditable change: who made
 * it, what changed (student, course period, marking period, old and
 * new value), when, and the action type. Brief clause C8 lists a new
 * security/compliance obligation, with an audit trail as the example.
 *
 * @package RosarioSIS
 */

namespace RosarioSIS\Core;

final class AuditLogEntry
{
	const ACTION_FINAL_GRADE_SAVED = 'FINAL_GRADE_SAVED';
	const ACTION_ELIGIBILITY_CHANGED = 'ELIGIBILITY_CHANGED';

	/** @var string One of the ACTION_* constants. */
	public $action;

	/** @var int|null Staff/user id who made the change, if known. */
	public $actorId;

	/** @var int Student the change applies to. */
	public $studentId;

	/** @var int|null Course period context. */
	public $coursePeriodId;

	/** @var int|null Marking period context. */
	public $markingPeriodId;

	/** @var string|null Previous value, null on first insert. */
	public $oldValue;

	/** @var string|null New value. */
	public $newValue;

	/** @var string Timestamp 'Y-m-d H:i:s', supplied by the caller. */
	public $createdAt;

	public function __construct(
		string $action,
		?int $actorId,
		int $studentId,
		?int $coursePeriodId,
		?int $markingPeriodId,
		?string $oldValue,
		?string $newValue,
		string $createdAt
	) {
		$this->action = $action;
		$this->actorId = $actorId;
		$this->studentId = $studentId;
		$this->coursePeriodId = $coursePeriodId;
		$this->markingPeriodId = $markingPeriodId;
		$this->oldValue = $oldValue;
		$this->newValue = $newValue;
		$this->createdAt = $createdAt;
	}

	/**
	 * Whether this entry records an actual change. Re-saving the same
	 * value is not audited, so the log stays a change history rather
	 * than a save history.
	 */
	public function isChange(): bool
	{
		return $this->oldValue !== $this->newValue;
	}

	/** Column map for the audit_log table, used by the adapter. */
	public function toColumns(): array
	{
		return [
			'ACTION' => $this->action,
			'ACTOR_ID' => $this->actorId,
			'STUDENT_ID' => $this->studentId,
			'COURSE_PERIOD_ID' => $this->coursePeriodId,
			'MARKING_PERIOD_ID' => $this->markingPeriodId,
			'OLD_VALUE' => $this->oldValue,
			'NEW_VALUE' => $this->newValue,
			'CREATED_AT' => $this->createdAt,
		];
	}
}
