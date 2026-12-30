<?php
/**
 * Schedule decision value object
 *
 * Result of ScheduleConflictChecker::evaluate(): which manual-scheduling
 * warnings apply, in legacy order, and whether the request must be
 * refused outright. The page script translates warning keys to the
 * existing translated strings and owns the confirmation prompt.
 *
 * @package RosarioSIS
 */

namespace RosarioSIS\Core;

final class ScheduleDecision
{
	/** @var string[] Warning keys in legacy order: 'full', 'duplicate_course', 'period_conflict'. */
	public $warnings;

	/** @var bool True when the exact same course period is already scheduled. */
	public $refuseExactDuplicate;

	/**
	 * @param string[] $warnings             Warning keys in legacy order.
	 * @param bool     $refuseExactDuplicate Refuse instead of warn-and-confirm.
	 */
	public function __construct( array $warnings, bool $refuseExactDuplicate )
	{
		$this->warnings = $warnings;
		$this->refuseExactDuplicate = $refuseExactDuplicate;
	}

	/**
	 * Whether the user must confirm before the section is added.
	 *
	 * @return bool
	 */
	public function requiresConfirmation(): bool
	{
		return ! empty( $this->warnings ) && ! $this->refuseExactDuplicate;
	}
}
