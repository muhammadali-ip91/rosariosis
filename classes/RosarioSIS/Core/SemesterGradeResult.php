<?php
/**
 * Semester final-grade result value object
 *
 * Result of FinalGradeCalculator::semesterRatio(): the weighted
 * semester/full-year ratio and whether every child marking period had
 * a configured final grading percentage. The adapter turns a false
 * flag into the legacy "Final Grading Percentages are not configured."
 * warning (and the fail-mode empty return), so the calculator itself
 * never writes the page warning.
 *
 * @package RosarioSIS
 */

namespace RosarioSIS\Core;

final class SemesterGradeResult
{
	/** @var float|null Weighted ratio, null when N/A (all child periods N/A). */
	public $ratio;

	/** @var bool False when a child marking period has no configured percentage. */
	public $percentagesConfigured;

	public function __construct( ?float $ratio, bool $percentagesConfigured )
	{
		$this->ratio = $ratio;
		$this->percentagesConfigured = $percentagesConfigured;
	}
}
