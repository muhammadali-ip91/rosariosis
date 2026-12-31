<?php
/**
 * Audit trail recorder (Surprise Change Request, 31 Dec 2026)
 *
 * Records audit entries through a persister callable supplied by the
 * adapter, so the service itself stays pure: no database, session,
 * configuration or date access.
 *
 * Failure policy (thin slice): fail-open. If the audit write fails
 * (for example the audit_log migration has not been applied yet on an
 * existing installation), the main operation — saving a grade or an
 * eligibility code — still succeeds, and record() returns false so
 * the adapter can log the failure. Rationale: RosarioSIS schools
 * upgrade in place; blocking grade entry because an optional new
 * table is missing would be a worse operational failure than a
 * missing audit row during rollout. The documented production
 * follow-up is fail-closed once the migration is mandatory. See
 * docs/SCR_Impact_Analysis.md.
 *
 * @package RosarioSIS
 */

namespace RosarioSIS\Core;

final class AuditTrailRecorder
{
	/** @var callable(AuditLogEntry): mixed */
	private $persister;

	public function __construct( callable $persister )
	{
		$this->persister = $persister;
	}

	/**
	 * Record one entry if it is an actual change.
	 *
	 * @return bool True when persisted, false when skipped (no change)
	 *              or when the persister failed (fail-open).
	 */
	public function record( AuditLogEntry $entry ): bool
	{
		if ( ! $entry->isChange() )
		{
			return false;
		}

		try
		{
			call_user_func( $this->persister, $entry );

			return true;
		}
		catch ( \Throwable $e )
		{
			return false;
		}
	}
}
