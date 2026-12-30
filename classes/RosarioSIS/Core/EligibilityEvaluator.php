<?php
/**
 * Eligibility evaluator
 *
 * Maps a student's gradebook result and matched letter-grade row to one
 * of the four eligibility codes. This decision used to live inline in
 * EnterEligibility.php; the page still owns the letter-grade lookup,
 * the entry time window and all persistence.
 *
 * Pure decision: no database, session, configuration or date access.
 *
 * @package RosarioSIS
 */

namespace RosarioSIS\Core;

final class EligibilityEvaluator
{
	const PASSING = 'PASSING';
	const BORDERLINE = 'BORDERLINE';
	const FAILING = 'FAILING';
	const INCOMPLETE = 'INCOMPLETE';

	/**
	 * Evaluate the eligibility code.
	 *
	 * Legacy precedence, preserved exactly: a zero denominator (excused
	 * for all assignments, or only Extra Credit) is INCOMPLETE; a
	 * missing grade or empty/zero GPA value is FAILING; a GPA value
	 * below half the reporting GP scale is BORDERLINE; anything else
	 * is PASSING.
	 *
	 * @param array|null $grade            Matched report_card_grades row
	 *                                     (with GPA_VALUE), or null.
	 * @param float      $totalPercent     Gradebook denominator actually used.
	 * @param float      $reportingGpScale School reporting GP scale.
	 *
	 * @return string One of the four eligibility code constants.
	 */
	public function evaluate( ?array $grade, float $totalPercent, float $reportingGpScale ): string
	{
		if ( $totalPercent == 0 )
		{
			return self::INCOMPLETE;
		}

		if ( ! $grade // Grade not found.
			|| $grade['GPA_VALUE'] == '0'
			|| ! $grade['GPA_VALUE'] )
		{
			return self::FAILING;
		}

		if ( $grade['GPA_VALUE'] < ( $reportingGpScale / 2 ) )
		{
			return self::BORDERLINE;
		}

		return self::PASSING;
	}
}
