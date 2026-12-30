<?php
/**
 * Schedule conflict checker
 *
 * Manual-scheduling decision extracted from
 * modules/Scheduling/Schedule.php (choose_course): given the candidate
 * section and facts the page already fetched, decide which warnings
 * apply and whether the request must be refused outright. Queries,
 * seat counting, the confirmation prompt, the schedule insert and the
 * plugin hook stay in Schedule.php. The automatic scheduler keeps its
 * own conflict logic for now (recorded residual).
 *
 * Pure decision: no database, session, configuration or date access.
 *
 * @package RosarioSIS
 */

namespace RosarioSIS\Core;

final class ScheduleConflictChecker
{
	const WARNING_FULL = 'full';
	const WARNING_DUPLICATE_COURSE = 'duplicate_course';
	const WARNING_PERIOD_CONFLICT = 'period_conflict';

	/**
	 * Evaluate a manual scheduling request.
	 *
	 * Legacy behaviour, preserved exactly: warnings are reported in
	 * full, duplicate-course, period-conflict order; a full section
	 * only warns when a seat limit is set and filled seats reach it;
	 * enrolling twice in the exact same course period is refused and
	 * takes precedence over warn-and-confirm. The exact-duplicate
	 * check compares the candidate with the first existing same-course
	 * row, as the legacy page script did.
	 *
	 * @param int    $candidateCoursePeriodId Course period being added.
	 * @param mixed  $totalSeats              Seat limit; empty means no seat check.
	 * @param int    $filledSeats             Filled seats from calcSeats0().
	 * @param array  $sameCoursePeriodIds     Course period IDs of existing
	 *                                        schedule rows for this course in
	 *                                        overlapping marking periods.
	 * @param string $candidateDays           Days the candidate section meets, e.g. 'MWF'.
	 * @param array  $existingPeriodDays      DAYS strings of sections already
	 *                                        scheduled in the same period.
	 *
	 * @return ScheduleDecision
	 */
	public function evaluate(
		int $candidateCoursePeriodId,
		$totalSeats,
		int $filledSeats,
		array $sameCoursePeriodIds,
		string $candidateDays,
		array $existingPeriodDays
	): ScheduleDecision
	{
		$warnings = [];

		if ( ! empty( $totalSeats )
			&& $filledSeats >= $totalSeats )
		{
			$warnings[] = self::WARNING_FULL;
		}

		if ( ! empty( $sameCoursePeriodIds ) )
		{
			$warnings[] = self::WARNING_DUPLICATE_COURSE;
		}

		foreach ( $existingPeriodDays as $existingDays )
		{
			if ( $this->daysConflict( $candidateDays, (string) $existingDays ) )
			{
				$warnings[] = self::WARNING_PERIOD_CONFLICT;
				break;
			}
		}

		$refuseExactDuplicate = ! empty( $sameCoursePeriodIds )
			&& (string) reset( $sameCoursePeriodIds ) === (string) $candidateCoursePeriodId;

		return new ScheduleDecision( $warnings, $refuseExactDuplicate );
	}

	/**
	 * Whether two sections meeting on the given days conflict.
	 *
	 * Legacy day-overlap rule, preserved exactly, including the
	 * length-sum shortcut: combined day-string length over 7 means
	 * conflict; otherwise any shared day letter means conflict.
	 * Also used by VerifySchedule() so the rule has one home.
	 *
	 * @param string $daysA Days string, e.g. 'MWF'.
	 * @param string $daysB Days string, e.g. 'TH'.
	 *
	 * @return bool
	 */
	public function daysConflict( string $daysA, string $daysB ): bool
	{
		if ( mb_strlen( $daysA ) + mb_strlen( $daysB ) > 7 )
		{
			return true;
		}

		$length = mb_strlen( $daysA );

		for ( $i = 0; $i < $length; $i++ )
		{
			if ( mb_strpos( $daysB, mb_substr( $daysA, $i, 1 ) ) !== false )
			{
				return true;
			}
		}

		return false;
	}
}
