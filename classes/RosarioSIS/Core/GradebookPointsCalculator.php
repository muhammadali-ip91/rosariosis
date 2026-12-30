<?php
/**
 * Gradebook points calculator
 *
 * Aggregates per-assignment-type partial points into one gradebook ratio.
 * This rule used to be implemented twice: once for final grades in
 * FinalGradesQtrOrProCalculate() and once inline for eligibility in
 * EnterEligibility.php. The two copies are not identical, so this class
 * exposes two explicit modes over one shared aggregation core instead of
 * pretending the behaviours are the same:
 *
 * - Final-grade mode supports category weighting, assignment weighting
 *   and unweighted point sums.
 * - Eligibility mode supports category weighting or a plain ratio, with
 *   no assignment weighting.
 *
 * Pure calculation: no database, session, configuration or date access.
 * Callers fetch the partial rows with their existing SQL (which already
 * normalises excused/negative points to 0) and pass them in.
 *
 * @package RosarioSIS
 */

namespace RosarioSIS\Core;

final class GradebookPointsCalculator
{
	/**
	 * Final-grade mode aggregation.
	 *
	 * @param array           $partialRows Rows with PARTIAL_POINTS, PARTIAL_TOTAL,
	 *                                     FINAL_GRADE_PERCENT and, when assignment
	 *                                     weighting is on, PARTIAL_WEIGHT and
	 *                                     PARTIAL_WEIGHTED_GRADE.
	 * @param GradebookConfig $config      Teacher gradebook configuration flags.
	 *
	 * @return GradebookResult Ratio (null when N/A) and denominator used.
	 */
	public function forFinalGrade( array $partialRows, GradebookConfig $config ): GradebookResult
	{
		$total = $totalPercent = $totalWeighted = $totalWeights = 0;

		foreach ( $partialRows as $partialPoints )
		{
			/**
			 * Do not include Extra Credit assignments
			 * when Total Points is 0 for the Type
			 * if the Gradebook is configured to Weight Grades:
			 * Division by zero is impossible.
			 */
			if ( $partialPoints['PARTIAL_TOTAL'] != 0
				|| ! $config->weightCategories )
			{
				$total += $partialPoints['PARTIAL_POINTS'] * ( $config->weightCategories ?
					$partialPoints['FINAL_GRADE_PERCENT'] / $partialPoints['PARTIAL_TOTAL'] :
					1
				);

				$totalPercent += ( $config->weightCategories ?
					$partialPoints['FINAL_GRADE_PERCENT'] :
					$partialPoints['PARTIAL_TOTAL']
				);

				if ( $config->weightAssignments )
				{
					$totalWeighted += ( $config->weightCategories && $partialPoints['PARTIAL_WEIGHT'] ?
						$partialPoints['FINAL_GRADE_PERCENT'] *
							( $partialPoints['PARTIAL_WEIGHTED_GRADE'] / $partialPoints['PARTIAL_WEIGHT'] ) :
						$partialPoints['PARTIAL_WEIGHTED_GRADE'] );

					$totalWeights += $partialPoints['PARTIAL_WEIGHT'];
				}
			}
		}

		if ( $totalPercent != 0 )
		{
			$total /= $totalPercent;
		}
		else
		{
			/**
			 * Excused (*) for all assignments case
			 * or only Extra Credit assignments case:
			 * N/A final grade.
			 */
			$total = null;
		}

		if ( $config->weightAssignments
			&& $totalWeights > 0
			&& $totalPercent != 0 )
		{
			$total = $totalWeighted / $totalWeights;

			if ( $config->weightCategories )
			{
				$total = $totalWeighted / $totalPercent;
			}
		}

		return new GradebookResult(
			is_null( $total ) ? null : (float) $total,
			(float) $totalPercent
		);
	}

	/**
	 * Eligibility mode aggregation.
	 *
	 * Rows with a zero partial total are always skipped in this mode,
	 * exactly as the eligibility page did. When the denominator is 0
	 * the ratio is null and the caller reports the INCOMPLETE case.
	 *
	 * @param array $partialRows      Rows with PARTIAL_POINTS, PARTIAL_TOTAL
	 *                                and FINAL_GRADE_PERCENT.
	 * @param bool  $weightCategories Whether category weighting is on. The
	 *                                rows already carry the matching
	 *                                FINAL_GRADE_PERCENT values from SQL, so
	 *                                the arithmetic is the same either way;
	 *                                the flag documents which query produced
	 *                                the rows.
	 *
	 * @return GradebookResult Ratio (null when denominator is 0) and denominator used.
	 */
	public function forEligibility( array $partialRows, bool $weightCategories ): GradebookResult
	{
		$total = $totalPercent = 0;

		foreach ( $partialRows as $partialPoints )
		{
			if ( $partialPoints['PARTIAL_TOTAL'] != 0 )
			{
				$total += $partialPoints['PARTIAL_POINTS'] * $partialPoints['FINAL_GRADE_PERCENT'] / $partialPoints['PARTIAL_TOTAL'];
				$totalPercent += $partialPoints['FINAL_GRADE_PERCENT'];
			}
		}

		if ( $totalPercent != 0 )
		{
			$total /= $totalPercent;
		}
		else
		{
			// Excused for all assignments, or only Extra Credit: N/A.
			$total = null;
		}

		return new GradebookResult(
			is_null( $total ) ? null : (float) $total,
			(float) $totalPercent
		);
	}
}
