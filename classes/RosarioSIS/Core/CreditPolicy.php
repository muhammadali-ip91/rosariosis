<?php
/**
 * Credit policy
 *
 * Credit-earned and weighted-GP precision decisions extracted from
 * FinalGradesSave() in modules/Grades/includes/FinalGrades.inc.php.
 * The adapter still owns the grade-scale lookup, the database
 * credit() function call that supplies credit attempted, and the
 * student_report_card_grades upsert. The database credit() function
 * is not reimplemented here.
 *
 * Pure decision: no database, session, configuration or date access.
 * Every value arrives as an argument.
 *
 * @package RosarioSIS
 */

namespace RosarioSIS\Core;

final class CreditPolicy
{
	/**
	 * Credit earned for a saved final grade.
	 *
	 * Legacy rule, preserved exactly: credit is earned only when the
	 * weighted GP is non-zero and at least the grade scale passing GP
	 * value; otherwise the stored value is the string '0'. When credit
	 * is earned, the credit-attempted value from the database credit()
	 * function is stored unchanged (including null, if the course
	 * period has no credits set).
	 *
	 * @param mixed $weightedGp      Weighted GP of the matched grade.
	 * @param mixed $passingGp       Grade scale passing GP value.
	 * @param mixed $creditAttempted Credit attempted from credit().
	 *
	 * @return string|null Credit earned column value.
	 */
	public function creditEarned( $weightedGp, $passingGp, $creditAttempted ): ?string
	{
		if ( (float) $weightedGp
			&& $weightedGp >= $passingGp )
		{
			return is_null( $creditAttempted ) ? null : (string) $creditAttempted;
		}

		return '0';
	}

	/**
	 * Full-year weighted GP precision adjustment.
	 *
	 * Legacy rule, preserved exactly: when saving a full-year grade
	 * for a course period that is not itself a full-year course
	 * period, the weighted GP is recomputed from the grade percent
	 * and GP scale for extra precision, unless the weighted GP is
	 * null. In every other case the weighted GP is returned
	 * unchanged. An N/A (null) grade percent therefore produces a
	 * weighted GP of 0, as the legacy arithmetic did.
	 *
	 * @param mixed      $weightedGp            Weighted GP of the matched grade.
	 * @param float|null $gradePercent          Saved grade percent, null when N/A.
	 * @param float      $gpScale               Grade scale GP scale.
	 * @param bool       $isFullYearMp          Marking period is full year.
	 * @param bool       $coursePeriodIsFullYear Course period is full year.
	 *
	 * @return mixed Adjusted or unchanged weighted GP.
	 */
	public function adjustedWeightedGp(
		$weightedGp,
		?float $gradePercent,
		float $gpScale,
		bool $isFullYearMp,
		bool $coursePeriodIsFullYear
	) {
		if ( $isFullYearMp
			&& ! $coursePeriodIsFullYear
			&& ! is_null( $weightedGp ) )
		{
			// Add precision to year weighted GPA if not year course period.
			return $gradePercent / 100 * $gpScale;
		}

		return $weightedGp;
	}
}
