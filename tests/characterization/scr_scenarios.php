<?php
/**
 * Surprise Change Request scenarios CT-15 to CT-22 (31 Dec 2026).
 *
 * Brief clause C8: new security/compliance obligation — audit trail.
 * These scenarios cover the NEW audit behaviour only, using an
 * in-memory persister. They are deliberately separate from the
 * CT-01..CT-14 golden-master gate: run.php and golden.json are
 * untouched, so the behaviour-preservation result stays comparable
 * with every earlier increment. Audit rows written into the test
 * database during a normal run are verified separately in the SCR
 * implementation report; no golden count captures audit_log.
 *
 * Usage: php scr_scenarios.php [path-to-rosariosis-root]
 * Exit code 0 when every scenario passes.
 */

$root = isset( $argv[1] ) ? $argv[1] : getenv( 'ROSARIOSIS_ROOT' );

if ( ! $root )
{
	$candidates = [
		dirname( __DIR__, 2 ),
		dirname( __DIR__ ) . '/working/rosariosis-team',
	];

	foreach ( $candidates as $candidate )
	{
		if ( file_exists( $candidate . '/classes/RosarioSIS/Core/AuditTrailRecorder.php' ) )
		{
			$root = $candidate;
			break;
		}
	}
}

require $root . '/classes/RosarioSIS/Core/AuditLogEntry.php';
require $root . '/classes/RosarioSIS/Core/AuditTrailRecorder.php';

use RosarioSIS\Core\AuditLogEntry;
use RosarioSIS\Core\AuditTrailRecorder;

$rows = [];
$recorder = new AuditTrailRecorder(
	function ( $entry ) use ( &$rows ) {
		$rows[] = $entry->toColumns();
	}
);

$failures = 0;
$check = function ( $id, $title, $condition ) use ( &$failures ) {
	if ( ! $condition )
	{
		$failures++;
	}
	printf( "%s %s - %s\n", $condition ? 'PASS' : 'FAIL', $id, $title );
};

// CT-15: final grade change writes one audit row with old/new values.
$recorded = $recorder->record( new AuditLogEntry(
	AuditLogEntry::ACTION_FINAL_GRADE_SAVED, 2, 1001, 5001, 4,
	'B 85%', 'A 96.4%', '2026-12-31 18:00:00'
) );
$check( 'CT-15', 'grade change writes audit row', $recorded && count( $rows ) === 1
	&& $rows[0]['OLD_VALUE'] === 'B 85%' && $rows[0]['NEW_VALUE'] === 'A 96.4%' );

// CT-16: user attribution and context are recorded.
$check( 'CT-16', 'actor/student/course-period/marking-period recorded',
	$rows[0]['ACTOR_ID'] === 2 && $rows[0]['STUDENT_ID'] === 1001
	&& $rows[0]['COURSE_PERIOD_ID'] === 5001 && $rows[0]['MARKING_PERIOD_ID'] === 4
	&& $rows[0]['ACTION'] === 'FINAL_GRADE_SAVED'
	&& $rows[0]['CREATED_AT'] === '2026-12-31 18:00:00' );

// CT-17: re-saving the same grade writes no row (change history only).
$recorded = $recorder->record( new AuditLogEntry(
	AuditLogEntry::ACTION_FINAL_GRADE_SAVED, 2, 1001, 5001, 4,
	'A 96.4%', 'A 96.4%', '2026-12-31 18:05:00'
) );
$check( 'CT-17', 'no-change re-save writes no audit row',
	! $recorded && count( $rows ) === 1 );

// CT-18: first insert (old value null) is audited.
$recorded = $recorder->record( new AuditLogEntry(
	AuditLogEntry::ACTION_FINAL_GRADE_SAVED, 2, 1002, 5001, 4,
	null, 'D- 61.8%', '2026-12-31 18:10:00'
) );
$check( 'CT-18', 'first grade insert audited with null old value',
	$recorded && count( $rows ) === 2 && is_null( $rows[1]['OLD_VALUE'] ) );

// CT-19: eligibility code change is audited.
$recorded = $recorder->record( new AuditLogEntry(
	AuditLogEntry::ACTION_ELIGIBILITY_CHANGED, 2, 1003, 5001, 4,
	'FAILING', 'PASSING', '2026-12-31 18:15:00'
) );
$check( 'CT-19', 'eligibility change writes audit row', $recorded
	&& count( $rows ) === 3 && $rows[2]['ACTION'] === 'ELIGIBILITY_CHANGED'
	&& $rows[2]['OLD_VALUE'] === 'FAILING' && $rows[2]['NEW_VALUE'] === 'PASSING' );

// CT-20: unchanged eligibility code writes no row.
$recorded = $recorder->record( new AuditLogEntry(
	AuditLogEntry::ACTION_ELIGIBILITY_CHANGED, 2, 1003, 5001, 4,
	'PASSING', 'PASSING', '2026-12-31 18:20:00'
) );
$check( 'CT-20', 'unchanged eligibility writes no audit row',
	! $recorded && count( $rows ) === 3 );

// CT-21: unknown actor is recorded as null, entry still written.
$recorded = $recorder->record( new AuditLogEntry(
	AuditLogEntry::ACTION_ELIGIBILITY_CHANGED, null, 1004, 5001, 4,
	null, 'INCOMPLETE', '2026-12-31 18:25:00'
) );
$check( 'CT-21', 'unknown actor recorded as null',
	$recorded && count( $rows ) === 4 && is_null( $rows[3]['ACTOR_ID'] ) );

// CT-22: persister failure is fail-open (returns false, no exception).
$failing = new AuditTrailRecorder(
	function ( $entry ) {
		throw new RuntimeException( 'audit_log table missing' );
	}
);
$recorded = $failing->record( new AuditLogEntry(
	AuditLogEntry::ACTION_FINAL_GRADE_SAVED, 2, 1001, 5001, 4,
	'A 96.4%', 'A 97%', '2026-12-31 18:30:00'
) );
$check( 'CT-22', 'audit failure does not fail main operation', ! $recorded );

printf( "SCR scenarios: %d/8 PASS\n", 8 - $failures );
exit( $failures ? 1 : 0 );
