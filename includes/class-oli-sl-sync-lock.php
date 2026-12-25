<?php
/**
 * Overlap lock for Google Sheets sync.
 *
 * @package Oli_Store_Locator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Overlap lock for Google Sheets sync.
 */
class Oli_SL_Sync_Lock {

	const TRANSIENT = 'oli_sl_sheets_sync_lock';

	/**
	 * Option used as an atomic mutex while one batch is being processed.
	 *
	 * Uses add_option(), which fails when the row already exists (unique option_name),
	 * unlike a check-then-set transient, so two overlapping workers cannot
	 * both process the same batch and create duplicate stores.
	 *
	 * @var string
	 */
	const BATCH_OPTION = 'oli_sl_sheets_batch_lock';

	/**
	 * Default lock lifetime in seconds.
	 *
	 * @var int
	 */
	const TTL = 300;

	/**
	 * Attempt to acquire the lock.
	 *
	 * @param int $ttl Seconds.
	 * @return bool
	 */
	public static function acquire( $ttl = 0 ) {
		$ttl = $ttl > 0 ? (int) $ttl : (int) apply_filters( 'oli_sl_sheets_lock_ttl', self::TTL );
		if ( get_transient( self::TRANSIENT ) ) {
			return false;
		}

		set_transient( self::TRANSIENT, time(), $ttl );
		return true;
	}

	/**
	 * Release the lock.
	 */
	public static function release() {
		delete_transient( self::TRANSIENT );
	}

	/**
	 * Atomically claim the right to process the next batch.
	 *
	 * @param int $ttl Seconds after which an abandoned batch lock is stale.
	 * @return bool True when this worker owns the batch.
	 */
	public static function acquire_batch( $ttl = 0 ) {
		$ttl = $ttl > 0 ? (int) $ttl : (int) apply_filters( 'oli_sl_sheets_lock_ttl', self::TTL );
		$now = time();
		if ( add_option( self::BATCH_OPTION, $now, '', false ) ) {
			return true;
		}
		$started = (int) get_option( self::BATCH_OPTION, 0 );
		if ( $started > 0 && ( $now - $started ) < $ttl ) {
			return false;
		}
		// Stale lock left by an interrupted request: take it over.
		update_option( self::BATCH_OPTION, $now, false );
		return true;
	}

	/**
	 * Release the batch mutex.
	 */
	public static function release_batch() {
		delete_option( self::BATCH_OPTION );
	}

	/**
	 * Whether a sync is currently locked.
	 *
	 * @return bool
	 */
	public static function is_locked() {
		return (bool) get_transient( self::TRANSIENT );
	}
}
