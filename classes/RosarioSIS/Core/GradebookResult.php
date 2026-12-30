<?php
/**
 * Gradebook aggregation result value object
 *
 * @package RosarioSIS
 */

namespace RosarioSIS\Core;

final class GradebookResult
{
	/** @var float|null Gradebook ratio, null when N/A (all excused or extra credit only). */
	public $ratio;

	/** @var float Denominator actually used by the aggregation; 0 is the N/A case. */
	public $totalPercent;

	public function __construct( ?float $ratio, float $totalPercent )
	{
		$this->ratio = $ratio;
		$this->totalPercent = $totalPercent;
	}
}
