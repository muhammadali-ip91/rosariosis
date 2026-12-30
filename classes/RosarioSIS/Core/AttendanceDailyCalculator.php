<?php
/**
 * Attendance daily calculator
 *
 * Daily-attendance arithmetic extracted from
 * modules/Attendance/includes/UpdateAttendanceDaily.fnc.php: minutes
 * present from absent/half-day minutes, the calendar-versus-config
 * full-day-minutes fallback, and the 1.0 / .5 / 0.0 state decision.
 * The adapter still owns the SQL, the attendance_day insert/update,
 * comment handling and the plugin filter hook.
 *
 * Pure calculation: no database, session, configuration or date access.
 * Every value arrives as an argument.
 *
 * @package RosarioSIS
 */

namespace RosarioSIS\Core;

final class AttendanceDailyCalculator
{
	const FULL_DAY = '1.0';
	const HALF_DAY = '.5';
	const ABSENT = '0.0';

	/**
	 * Minutes present for the day.
	 *
	 * Legacy arithmetic, preserved exactly: scheduled minutes minus
	 * absent-code minutes minus half of the half-day-code minutes.
	 * The caller handles the no-scheduled-minutes case (no daily row).
	 *
	 * @param float $totalMinutes   Scheduled period minutes for the day.
	 * @param float $absentMinutes  Minutes with an absent state code.
	 * @param float $halfDayMinutes Minutes with a half-day state code.
	 *
	 * @return float
	 */
	public function minutesPresent( float $totalMinutes, float $absentMinutes, float $halfDayMinutes ): float
	{
		return $totalMinutes - $absentMinutes - ( $halfDayMinutes * .5 );
	}

	/**
	 * Resolve the minutes that count as a full attendance day.
	 *
	 * Legacy fallback, preserved exactly: a calendar day value of
	 * empty or the string '999' (calendar marks the day as full day,
	 * or minutes are not set) falls back to the configured
	 * ATTENDANCE_FULL_DAY_MINUTES value; any other calendar value wins.
	 *
	 * @param mixed $calendarMinutes   attendance_calendar.MINUTES value, if any.
	 * @param mixed $configuredMinutes Configured full-day minutes.
	 *
	 * @return float
	 */
	public function resolveDayMinutes( $calendarMinutes, $configuredMinutes ): float
	{
		if ( ! $calendarMinutes
			|| $calendarMinutes === '999' )
		{
			return (float) $configuredMinutes;
		}

		return (float) $calendarMinutes;
	}

	/**
	 * Daily attendance state value.
	 *
	 * Legacy thresholds and string values, preserved exactly so
	 * database comparisons and report-card absence sums are unchanged:
	 * at least a full day is '1.0', at least half a day is '.5',
	 * anything less is '0.0'.
	 *
	 * @param float $minutesPresent Minutes present for the day.
	 * @param float $dayMinutes     Minutes that count as a full day.
	 *
	 * @return string One of the state value constants.
	 */
	public function stateValue( float $minutesPresent, float $dayMinutes ): string
	{
		if ( $minutesPresent >= $dayMinutes )
		{
			return self::FULL_DAY;
		}

		if ( $minutesPresent >= ( $dayMinutes / 2 ) )
		{
			return self::HALF_DAY;
		}

		return self::ABSENT;
	}
}
