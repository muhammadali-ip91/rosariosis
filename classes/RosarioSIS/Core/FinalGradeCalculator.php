<?php
/**
 * Final grade calculator
 *
 * Semester/full-year final-grade aggregation extracted from
 * FinalGradesSemOrFYCalculate() in
 * modules/Grades/includes/FinalGrades.inc.php, plus the percent
 * clamping/rounding policy that the quarter and semester calculations
 * used to duplicate inline. The adapter still owns the SQL, the
 * teacher gradebook configuration read, the letter-grade lookup and
 * the page warning surface.
 *
 * Pure calculation: no database, session, configuration or date
 * access. Every value arrives as an argument.
 *
 * @package RosarioSIS
 */

namespace RosarioSIS\Core;

final class FinalGradeCalculator
{
	/**
	 * Semester/full-year ratio from saved child marking-period percents.
	 *
	 * Legacy arithmetic, preserved exactly: null/N/A child percents are
	 * skipped, not treated as zero; each remaining percent is weighted
	 * by its configured final grading percentage; the weighted sum is
	 * divided by the total configured percentage and by 100. A child
	 * marking period with no configured percentage contributes nothing
	 * to either sum (the legacy code multiplied by an unset config
	 * value) and flips the percentagesConfigured flag so the adapter
	 * can reproduce the legacy warning and fail-mode behaviour. The
	 * flag is checked for every child period, including N/A ones,
	 * exactly as the legacy loop warned before skipping N/A rows.
	 *
	 * @param array $childPercents Marking period ID => saved grade
	 *                             percent, or null when N/A.
	 * @param array $finalPercents Marking period ID => configured
	 *                             final grading percentage. Only
	 *                             configured entries are present.
	 *
	 * @return SemesterGradeResult Ratio (null when N/A) + configured flag.
	 */
	public function semesterRatio( array $childPercents, array $finalPercents ): SemesterGradeResult
	{
		$totalPercent = 0;

		// Null total: N/A for all children marking periods case.
		$total = null;

		$percentagesConfigured = true;

		foreach ( $childPercents as $mpId => $percent )
		{
			if ( ! array_key_exists( $mpId, $finalPercents ) )
			{
				$percentagesConfigured = false;
			}

			if ( is_null( $percent ) )
			{
				// N/A final grade.
				continue;
			}

			$weight = isset( $finalPercents[ $mpId ] ) ? $finalPercents[ $mpId ] : null;

			$total += $percent * $weight;

			$totalPercent += $weight;
		}

		if ( $totalPercent != 0 )
		{
			$total /= $totalPercent;

			$total /= 100;
		}

		return new SemesterGradeResult(
			is_null( $total ) ? null : (float) $total,
			$percentagesConfigured
		);
	}

	/**
	 * Clamp a grade ratio to the legacy storage range.
	 *
	 * Preserved exactly: above 9.999 becomes 9.999 (percent grade over
	 * 999.9 would error in SQL), below 0 becomes 0, null (N/A) stays
	 * null. Shared by the quarter and semester calculations, which
	 * used to duplicate this block inline.
	 *
	 * @param float|null $ratio Grade ratio, or null when N/A.
	 *
	 * @return float|null Clamped ratio, or null when N/A.
	 */
	public function clampRatio( ?float $ratio ): ?float
	{
		if ( is_null( $ratio ) )
		{
			return null;
		}

		if ( $ratio > 9.999 )
		{
			return 9.999;
		}

		if ( $ratio < 0 )
		{
			return 0.0;
		}

		return $ratio;
	}

	/**
	 * Legacy display/storage percent for a grade ratio.
	 *
	 * @param float|null $ratio Grade ratio, or null when N/A.
	 *
	 * @return float|null Percent rounded to one decimal, or null when N/A.
	 */
	public function toPercent( ?float $ratio ): ?float
	{
		return is_null( $ratio ) ? null : round( $ratio * 100, 1 );
	}
}
