<?php

declare(strict_types=1);

namespace ThunayAuditTrailMonitor\Infrastructure\WordPress;

use InvalidArgumentException;

/**
 * Access to the retention policy option.
 *
 * The stored value is a number of days; 0 means "keep forever".
 */
final class RetentionSettings {

	public const OPTION = 'thunay_audit_trail_retention_days';

	public const DEFAULT_DAYS = 90;

	public const ALLOWED_DAYS = array( 0, 7, 30, 90, 180, 365 );

	public function days(): int {
		$days = (int) get_option( self::OPTION, self::DEFAULT_DAYS );

		// Ignore tampered or legacy values instead of deleting an arbitrary window.
		return in_array( $days, self::ALLOWED_DAYS, true ) ? $days : self::DEFAULT_DAYS;
	}

	public function update( int $days ): void {
		if ( ! in_array( $days, self::ALLOWED_DAYS, true ) ) {
			throw new InvalidArgumentException( 'Invalid retention period.' );
		}

		// Settings are only needed in admin and during the retention job.
		update_option( self::OPTION, $days, false );
	}
}
