<?php
/**
 * Gradebook configuration value object
 *
 * Carries the teacher Gradebook program configuration flags that the
 * gradebook aggregation rule needs, so the calculator itself never reads
 * session or program configuration.
 *
 * @package RosarioSIS
 */

namespace RosarioSIS\Core;

final class GradebookConfig
{
	/** @var bool Weight assignment categories (Gradebook WEIGHT). */
	public $weightCategories;

	/** @var bool Weight individual assignments (Gradebook WEIGHT_ASSIGNMENTS, final grades only). */
	public $weightAssignments;

	public function __construct( bool $weightCategories, bool $weightAssignments )
	{
		$this->weightCategories = $weightCategories;
		$this->weightAssignments = $weightAssignments;
	}
}
