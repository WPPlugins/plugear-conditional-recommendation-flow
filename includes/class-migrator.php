<?php
/**
 * Migrator
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Converts the data saved by 1.0.x (free) / 1.1.x (Pro) to the new names, once.
 *
 * - The conversion runs on the first request after the update (activation hooks do not run on
 *   updates). It takes an exclusive lock, renames the post meta of the old posts first (the posts
 *   still have the old post types, so the new code cannot see them yet) and switches the three post
 *   types in one statement at the end. The new code sees either all old or all new data.
 * - Every statement is correct on its own and gives the same result when it runs again. Nothing
 *   records how far the conversion went: the state is the rows in the database, and the next request
 *   continues where a stopped one left off. User data rows are never deleted; the only row deleted is
 *   the old option, after its value is confirmed under the new name.
 * - Block delimiters of the old block in post content are renamed once, on admin page loads, in time
 *   boxed steps (the old block keeps rendering through Legacy_Compat meanwhile).
 * - While the conversion has not finished, posts of the new post types cannot be edited or deleted
 *   (so a half converted state is never saved over), and posts of the old post types can never be
 *   edited (their meta rows are not converted yet).
 *
 * When another plugin registers one of the old post types, nothing is converted or rewritten.
 */
class Migrator {

	/**
	 * Completion mark (integer, autoloaded). Written only when the conversion has finished.
	 */
	const OPTION_SCHEMA_VERSION = 'plg_mqs_schema_version';

	/**
	 * Conversion status (autoloaded, exists only while something is pending or worth keeping):
	 * body_next_id (block delimiter rewrite cursor), failure (count / time / reason / detail),
	 * kept_rows and body_skipped (counts for support).
	 */
	const OPTION_STATUS = 'plg_mqs_migration_status';

	/**
	 * Exclusive lock (token|time, not autoloaded, read and written only with SQL).
	 */
	const OPTION_LOCK = 'plg_mqs_migration_lock';

	/**
	 * Value of the completion mark that this version writes.
	 */
	const SCHEMA_VERSION = 1;

	/**
	 * A lock older than this (seconds) is taken over.
	 */
	const LOCK_TTL = 300;

	/**
	 * After a failure, front end requests wait this long (seconds) before trying again.
	 */
	const RETRY_INTERVAL = 300;

	/**
	 * Time budget of one request for the block delimiter rewrite (seconds, from the start of the request's run).
	 */
	const TIME_BUDGET = 5.0;

	/**
	 * Post ID range scanned by one query of the block delimiter rewrite.
	 */
	const BODY_RANGE = 1000;

	/**
	 * Posts per meta rename statement.
	 */
	const META_BATCH = 500;

	/**
	 * Added in front of the old meta keys (Legacy_Names::META_PREFIX), which gives the new _plg_mqs_ keys.
	 */
	const META_KEY_PREFIX = '_plg_';

	/**
	 * New block name (the old one is Legacy_Names::BLOCK).
	 */
	const NEW_BLOCK = 'plg-mqs/simulator';

	/**
	 * New name of the "always load assets" option.
	 */
	const OPTION_FORCE_ENQUEUE = 'plg_mqs_force_enqueue_assets';

	/**
	 * When this request's run started (microtime).
	 *
	 * @var float
	 */
	private $started = 0.0;

	/**
	 * Token of the lock this object holds ('' when none).
	 *
	 * @var string
	 */
	private $lock_token = '';

	/**
	 * Whether the shutdown handler that releases the lock is registered.
	 *
	 * @var bool
	 */
	private $shutdown_registered = false;

	/**
	 * Register the hooks.
	 */
	public function init() {
		add_action( 'wp_loaded', [ $this, 'maybe_run' ], 1 );
		add_filter( 'map_meta_cap', [ __CLASS__, 'filter_map_meta_cap' ], 10, 4 );
		add_action( 'load-post.php', [ __CLASS__, 'flush_edit_screen_cache' ] );
		add_action( 'load-post-new.php', [ __CLASS__, 'flush_edit_screen_cache' ] );
		add_action( 'admin_notices', [ __CLASS__, 'render_admin_notices' ] );
	}

	/**
	 * Convert the data when needed (wp_loaded, priority 1).
	 *
	 * @return void
	 */
	public function maybe_run() {
		if ( wp_installing() || ( is_multisite() && ms_is_switched() ) ) {
			return;
		}

		$this->started = microtime( true );

		// Another plugin owns the old post types: convert nothing, only stop asking.
		if ( self::legacy_types_registered() ) {
			if ( (int) get_option( self::OPTION_SCHEMA_VERSION, 0 ) < self::SCHEMA_VERSION ) {
				update_option( self::OPTION_SCHEMA_VERSION, self::SCHEMA_VERSION, true );
			}
			return;
		}

		$admin   = self::is_admin_load();
		$version = (int) get_option( self::OPTION_SCHEMA_VERSION, 0 );

		if ( $version >= self::SCHEMA_VERSION ) {
			if ( ! $admin ) {
				return;
			}
			$status = self::get_status();
			if ( ! isset( $status['body_next_id'] ) || ! $this->acquire_lock() ) {
				return;
			}
			$this->rewrite_bodies();
			$this->release_lock();
			return;
		}

		if ( ! $admin ) {
			$status = self::get_status();
			if ( isset( $status['failure']['time'] ) && time() - (int) $status['failure']['time'] < self::RETRY_INTERVAL ) {
				return;
			}
		}

		if ( ! $this->acquire_lock() ) {
			return;
		}

		if ( $this->convert() && $admin ) {
			$status = $this->read_status();
			if ( isset( $status['body_next_id'] ) ) {
				$this->rewrite_bodies();
			}
		}

		$this->release_lock();
	}

	/**
	 * Whether the conversion has not finished yet (and the old post types are not someone else's).
	 *
	 * @return bool
	 */
	public static function is_pending() {
		return (int) get_option( self::OPTION_SCHEMA_VERSION, 0 ) < self::SCHEMA_VERSION && ! self::legacy_types_registered();
	}

	/**
	 * Whether any of the old post types is registered (by another plugin: this plugin never registers them).
	 *
	 * @return bool
	 */
	public static function legacy_types_registered() {
		foreach ( array_keys( Legacy_Names::POST_TYPES ) as $type ) {
			if ( post_type_exists( $type ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether this request is an admin page load (a screen or a form post to it, not AJAX, REST or cron).
	 *
	 * @return bool
	 */
	public static function is_admin_load() {
		return is_admin() && ! wp_doing_ajax() && ! wp_doing_cron() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST );
	}

	/**
	 * Conversion status (from the option cache).
	 *
	 * @return array
	 */
	public static function get_status() {
		$status = get_option( self::OPTION_STATUS, [] );
		return is_array( $status ) ? $status : [];
	}

	// ---------------------------------------------------------------------------------------------
	// Conversion
	// ---------------------------------------------------------------------------------------------

	/**
	 * Run the conversion. Tries once more when rows are left over (a statement that stopped
	 * half way, or an old version that wrote rows meanwhile), then records a failure.
	 *
	 * @return bool True when the conversion finished (the completion mark is written).
	 */
	private function convert() {
		for ( $attempt = 0; $attempt < 2; $attempt++ ) {
			$result = $this->convert_once();
			if ( true === $result ) {
				return true;
			}
			if ( false === $result ) {
				return false;
			}
		}
		return $this->fail( 'rows_left' );
	}

	/**
	 * One pass of the conversion.
	 *
	 * @return bool|string True when finished, false on a recorded failure, 'retry' when rows are left.
	 */
	private function convert_once() {
		global $wpdb;

		$old_types = array_keys( Legacy_Names::POST_TYPES );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The conversion reads the rows themselves; the old post types are not registered, so no API can list them.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN (%s, %s, %s) ORDER BY ID", $old_types[0], $old_types[1], $old_types[2] ) );
		if ( '' !== $wpdb->last_error ) {
			return $this->fail_db();
		}
		$ids = array_map( 'intval', (array) $ids );

		$has_option = $this->legacy_option_exists();
		if ( null === $has_option ) {
			return $this->fail_db();
		}

		// Reserve the block delimiter rewrite before anything changes, so that it is never lost
		// whatever point a stopped request reached.
		if ( ( $ids || $has_option ) && ! $this->reserve_body_rewrite() ) {
			return $this->fail_db();
		}

		if ( $ids ) {
			$renamed = $this->rename_meta( $ids );
			if ( true !== $renamed ) {
				return $renamed;
			}
			if ( ! $this->switch_post_types( $ids ) ) {
				return false;
			}
		}

		if ( ! $this->move_option() ) {
			return false;
		}

		// Nothing old may be left before the mark is written.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checks the rows themselves before writing the completion mark.
		$left = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN (%s, %s, %s) LIMIT 1", $old_types[0], $old_types[1], $old_types[2] ) );
		if ( '' !== $wpdb->last_error ) {
			return $this->fail_db();
		}
		$option_left = $this->legacy_option_exists();
		if ( null === $option_left ) {
			return $this->fail_db();
		}
		if ( null !== $left || $option_left ) {
			return 'retry';
		}

		return $this->write_mark();
	}

	/**
	 * Rename the old meta keys of the given posts to the new _plg_mqs_ keys, keeping meta_id and value.
	 *
	 * A row is left as it is when the same post already has the new key in an earlier row
	 * (lower meta_id): an old version wrote it after a stopped conversion. Rows are never deleted.
	 * Looking at the order keeps the first row of a key (which decides, for example, the question
	 * set a result content belongs to) when a rename stopped half way.
	 *
	 * @param int[] $ids Post IDs of the old post types.
	 * @return bool|string True when done, false on a recorded failure, 'retry' is not used here.
	 */
	private function rename_meta( array $ids ) {
		for ( $pass = 0; $pass < 2; $pass++ ) {
			$kept_total = 0;
			foreach ( array_chunk( $ids, self::META_BATCH ) as $chunk ) {
				$kept = $this->kept_meta_ids( $chunk );
				if ( null === $kept ) {
					return $this->fail_db();
				}
				$kept_total += count( $kept );
				if ( ! $this->rename_meta_chunk( $chunk, $kept ) ) {
					return $this->fail_db();
				}
			}

			$left = false;
			foreach ( array_chunk( $ids, self::META_BATCH ) as $chunk ) {
				$kept = $this->kept_meta_ids( $chunk );
				if ( null === $kept ) {
					return $this->fail_db();
				}
				$found = $this->has_unrenamed_meta( $chunk, $kept );
				if ( null === $found ) {
					return $this->fail_db();
				}
				if ( $found ) {
					$left = true;
					break;
				}
			}

			if ( ! $left ) {
				if ( $kept_total > 0 ) {
					$status              = $this->read_status();
					$status['kept_rows'] = $kept_total;
					$this->save_status( $status );
				}
				return true;
			}
		}

		return $this->fail( 'rows_left' );
	}

	/**
	 * Old meta rows of the given posts that must stay as they are (see rename_meta()).
	 *
	 * @param int[] $chunk Post IDs.
	 * @return int[]|null meta_id list, or null on a database error.
	 */
	private function kept_meta_ids( array $chunk ) {
		global $wpdb;

		$like = $wpdb->esc_like( Legacy_Names::META_PREFIX ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Compares rows of the same post in one statement; there is no API for it.
		$rows = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT a.meta_id FROM {$wpdb->postmeta} a INNER JOIN {$wpdb->postmeta} b ON b.post_id = a.post_id AND b.meta_key = CONCAT(%s, a.meta_key) AND b.meta_id < a.meta_id WHERE a.post_id IN (" . implode( ', ', array_fill( 0, count( $chunk ), '%d' ) ) . ') AND a.meta_key LIKE %s',
				array_merge( [ self::META_KEY_PREFIX ], $chunk, [ $like ] )
			)
		);
		if ( '' !== $wpdb->last_error ) {
			return null;
		}
		return array_values( array_unique( array_map( 'intval', (array) $rows ) ) );
	}

	/**
	 * Rename the old meta keys of one chunk of posts.
	 *
	 * @param int[] $chunk Post IDs.
	 * @param int[] $kept  meta_id of the rows to keep.
	 * @return bool False on a database error.
	 */
	private function rename_meta_chunk( array $chunk, array $kept ) {
		global $wpdb;

		$like = $wpdb->esc_like( Legacy_Names::META_PREFIX ) . '%';
		if ( $kept ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Renames the keys in place (meta_id and value stay); the posts are not visible to any API meanwhile.
			$result = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->postmeta} SET meta_key = CONCAT(%s, meta_key) WHERE post_id IN (" . implode( ', ', array_fill( 0, count( $chunk ), '%d' ) ) . ') AND meta_key LIKE %s AND meta_id NOT IN (' . implode( ', ', array_fill( 0, count( $kept ), '%d' ) ) . ')',
					array_merge( [ self::META_KEY_PREFIX ], $chunk, [ $like ], $kept )
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Renames the keys in place (meta_id and value stay); the posts are not visible to any API meanwhile.
			$result = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->postmeta} SET meta_key = CONCAT(%s, meta_key) WHERE post_id IN (" . implode( ', ', array_fill( 0, count( $chunk ), '%d' ) ) . ') AND meta_key LIKE %s',
					array_merge( [ self::META_KEY_PREFIX ], $chunk, [ $like ] )
				)
			);
		}
		return false !== $result && '' === $wpdb->last_error;
	}

	/**
	 * Whether old meta rows (other than the kept ones) are left on one chunk of posts.
	 *
	 * @param int[] $chunk Post IDs.
	 * @param int[] $kept  meta_id of the kept rows.
	 * @return bool|null Null on a database error.
	 */
	private function has_unrenamed_meta( array $chunk, array $kept ) {
		global $wpdb;

		$like = $wpdb->esc_like( Legacy_Names::META_PREFIX ) . '%';
		if ( $kept ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checks the rows themselves before switching the post types.
			$found = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT meta_id FROM {$wpdb->postmeta} WHERE post_id IN (" . implode( ', ', array_fill( 0, count( $chunk ), '%d' ) ) . ') AND meta_key LIKE %s AND meta_id NOT IN (' . implode( ', ', array_fill( 0, count( $kept ), '%d' ) ) . ') LIMIT 1',
					array_merge( $chunk, [ $like ], $kept )
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checks the rows themselves before switching the post types.
			$found = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT meta_id FROM {$wpdb->postmeta} WHERE post_id IN (" . implode( ', ', array_fill( 0, count( $chunk ), '%d' ) ) . ') AND meta_key LIKE %s LIMIT 1',
					array_merge( $chunk, [ $like ] )
				)
			);
		}
		if ( '' !== $wpdb->last_error ) {
			return null;
		}
		return null !== $found;
	}

	/**
	 * Switch the three post types of the collected posts in one statement, then drop the caches.
	 *
	 * Posts that an old version created after the IDs were collected (their meta is not renamed)
	 * are not switched; the next run converts them.
	 *
	 * @param int[] $ids Post IDs collected before the meta was renamed.
	 * @return bool False on a recorded failure.
	 */
	private function switch_post_types( array $ids ) {
		global $wpdb;

		$old = array_keys( Legacy_Names::POST_TYPES );
		$new = array_values( Legacy_Names::POST_TYPES );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One statement, so that the new code never sees a part of the data with the new post types.
		$result = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->posts} SET post_type = CASE post_type WHEN %s THEN %s WHEN %s THEN %s WHEN %s THEN %s END WHERE ID IN (" . implode( ', ', array_fill( 0, count( $ids ), '%d' ) ) . ') AND post_type IN (%s, %s, %s)',
				array_merge( [ $old[0], $new[0], $old[1], $new[1], $old[2], $new[2] ], $ids, $old )
			)
		);

		$error = $wpdb->last_error;

		// Always, also after a failure: some rows may have changed (MyISAM).
		self::flush_post_caches( true );

		if ( false === $result || '' !== $error ) {
			return $this->fail_db( $error );
		}
		return true;
	}

	/**
	 * Move the value of the old "always load assets" option to the new name.
	 *
	 * When both exist, either being on turns the new one on. The old row is deleted only after
	 * the new value is read back from the database.
	 *
	 * @return bool False on a recorded failure.
	 */
	private function move_option() {
		global $wpdb;

		// update_option() skips the write when the cached value is the same.
		self::forget_option_cache( self::OPTION_FORCE_ENQUEUE );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads both rows as stored, with their autoload flags.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value, autoload FROM {$wpdb->options} WHERE option_name IN (%s, %s)", Legacy_Names::OPTION_FORCE_ENQUEUE, self::OPTION_FORCE_ENQUEUE ), OBJECT_K );
		if ( '' !== $wpdb->last_error ) {
			return $this->fail_db();
		}
		if ( ! isset( $rows[ Legacy_Names::OPTION_FORCE_ENQUEUE ] ) ) {
			return true;
		}

		$old   = $rows[ Legacy_Names::OPTION_FORCE_ENQUEUE ];
		$value = (bool) maybe_unserialize( $old->option_value );
		if ( isset( $rows[ self::OPTION_FORCE_ENQUEUE ] ) ) {
			$value = $value || (bool) maybe_unserialize( $rows[ self::OPTION_FORCE_ENQUEUE ]->option_value );
		}
		$value = $value ? 1 : 0;

		$autoload = null;
		if ( in_array( $old->autoload, [ 'yes', 'on', 'auto-on' ], true ) ) {
			$autoload = true;
		} elseif ( in_array( $old->autoload, [ 'no', 'off', 'auto-off' ], true ) ) {
			$autoload = false;
		}
		update_option( self::OPTION_FORCE_ENQUEUE, $value, $autoload );

		// The return value of update_option() cannot tell "same value" from "failed": read it back.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Confirms the stored value before deleting the old row.
		$stored = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::OPTION_FORCE_ENQUEUE ) );
		if ( (string) $value !== (string) $stored ) {
			return $this->fail( 'option' );
		}

		delete_option( Legacy_Names::OPTION_FORCE_ENQUEUE );
		return true;
	}

	/**
	 * Whether the old option row exists.
	 *
	 * @return bool|null Null on a database error.
	 */
	private function legacy_option_exists() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Looks at the row itself, not at a possibly stale option cache.
		$found = $wpdb->get_var( $wpdb->prepare( "SELECT option_id FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", Legacy_Names::OPTION_FORCE_ENQUEUE ) );
		if ( '' !== $wpdb->last_error ) {
			return null;
		}
		return null !== $found;
	}

	/**
	 * Write the completion mark after dropping the caches of all posts of the new post types.
	 *
	 * The mark is decided from the database: when it is already there (this process read a stale
	 * option cache), only the option cache is dropped.
	 *
	 * @return bool False on a recorded failure.
	 */
	private function write_mark() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The mark as stored, not as cached.
		$db_mark = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::OPTION_SCHEMA_VERSION ) );

		// Whatever this request moved: caches filled before the conversion must not survive the mark.
		self::flush_post_caches( true );

		self::forget_option_cache( self::OPTION_SCHEMA_VERSION );
		if ( (int) $db_mark < self::SCHEMA_VERSION ) {
			update_option( self::OPTION_SCHEMA_VERSION, self::SCHEMA_VERSION, true );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Confirms the stored mark.
			$check = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::OPTION_SCHEMA_VERSION ) );
			if ( self::SCHEMA_VERSION !== (int) $check ) {
				return $this->fail( 'mark' );
			}
		}

		$status = $this->read_status();
		unset( $status['failure'] );
		$this->save_status( $status );
		return true;
	}

	/**
	 * Drop the post and meta caches of every post of the new post types.
	 *
	 * Direct SQL does not touch the caches, and get_post() / update_metadata() trust them.
	 * The posts are dropped in bulk (no clean_post_cache(): it runs other plugins' actions per post).
	 *
	 * @param bool $queries Also invalidate the cached post queries and post counts.
	 * @return void
	 */
	public static function flush_post_caches( $queries ) {
		global $wpdb;

		$new = array_values( Legacy_Names::POST_TYPES );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Lists the posts whose caches must go; a cached query could itself be stale.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN (%s, %s, %s)", $new[0], $new[1], $new[2] ) );
		$ids = array_map( 'intval', (array) $ids );
		if ( $ids ) {
			wp_cache_delete_multiple( $ids, 'posts' );
			wp_cache_delete_multiple( $ids, 'post_meta' );
		}

		if ( ! $queries ) {
			return;
		}

		wp_cache_set_posts_last_changed();
		foreach ( array_merge( array_keys( Legacy_Names::POST_TYPES ), $new ) as $type ) {
			wp_cache_delete( _count_posts_cache_key( $type ), 'counts' );
		}
	}

	// ---------------------------------------------------------------------------------------------
	// Block delimiters in post content
	// ---------------------------------------------------------------------------------------------

	/**
	 * Reserve the block delimiter rewrite (body_next_id = 0) unless it is already reserved.
	 *
	 * @return bool False when the status could not be saved.
	 */
	private function reserve_body_rewrite() {
		$status = $this->read_status();
		if ( isset( $status['body_next_id'] ) ) {
			return true;
		}
		$status['body_next_id'] = 0;
		return $this->save_status( $status );
	}

	/**
	 * Rename the old block delimiters in post content and in block widgets, within the time budget.
	 *
	 * Rows are read and written one by one with SQL: serialized values are skipped, and a row is
	 * written only when its content still has the MD5 that was read (a user's save in between wins).
	 * No revision is created and post_modified does not change.
	 *
	 * @return void
	 */
	private function rewrite_bodies() {
		global $wpdb;

		$status = $this->read_status();
		if ( ! isset( $status['body_next_id'] ) ) {
			return;
		}

		// Another plugin owns the old block: leave its content alone.
		if ( \WP_Block_Type_Registry::get_instance()->is_registered( Legacy_Names::BLOCK ) ) {
			unset( $status['body_next_id'] );
			$this->save_status( $status );
			return;
		}

		$cursor  = max( 0, (int) $status['body_next_id'] );
		$skipped = isset( $status['body_skipped'] ) ? (int) $status['body_skipped'] : 0;
		$like    = '%' . $wpdb->esc_like( 'wp:' . Legacy_Names::BLOCK ) . '%';
		$changed = [];

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Upper bound of the ID range scan.
		$max = (int) $wpdb->get_var( "SELECT MAX(ID) FROM {$wpdb->posts}" );

		while ( $cursor <= $max && microtime( true ) - $this->started < self::TIME_BUDGET ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Scans one ID range of all post types for the old block.
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID BETWEEN %d AND %d AND post_type NOT IN (%s, %s) AND post_content LIKE %s", $cursor, $cursor + self::BODY_RANGE - 1, 'revision', 'customize_changeset', $like ) );
			foreach ( (array) $ids as $id ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The stored content, not a cached post.
				$content = $wpdb->get_var( $wpdb->prepare( "SELECT post_content FROM {$wpdb->posts} WHERE ID = %d", $id ) );
				if ( ! is_string( $content ) || is_serialized( $content ) ) {
					continue;
				}
				$new = self::rewrite_block_delimiters( $content );
				if ( null === $new || $new === $content ) {
					continue;
				}
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Compare-and-set on the content that was read; no revision, no post_modified change.
				$done = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->posts} SET post_content = %s WHERE ID = %d AND MD5(post_content) = %s", $new, $id, md5( $content ) ) );
				if ( false === $done ) {
					++$skipped;
					continue;
				}
				if ( 1 === (int) $done ) {
					$changed[] = (int) $id;
				}
			}
			$cursor += self::BODY_RANGE;
		}

		if ( $changed ) {
			wp_cache_delete_multiple( $changed, 'posts' );
			wp_cache_set_posts_last_changed();
		}

		$status = $this->read_status();
		if ( $skipped > 0 ) {
			$status['body_skipped'] = $skipped;
		}
		if ( $cursor > $max ) {
			$this->rewrite_widget_blocks();
			unset( $status['body_next_id'] );
		} else {
			$status['body_next_id'] = $cursor;
		}
		$this->save_status( $status );
	}

	/**
	 * Rename the old block delimiters in the block widgets (option widget_block), once.
	 *
	 * @return void
	 */
	private function rewrite_widget_blocks() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The stored value, compared by MD5 when written back.
		$raw = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", 'widget_block' ) );
		if ( ! is_string( $raw ) ) {
			return;
		}
		$widgets = maybe_unserialize( $raw );
		if ( ! is_array( $widgets ) ) {
			return;
		}

		$dirty = false;
		foreach ( $widgets as $key => $widget ) {
			if ( ! is_array( $widget ) || ! isset( $widget['content'] ) || ! is_string( $widget['content'] ) ) {
				continue;
			}
			$new = self::rewrite_block_delimiters( $widget['content'] );
			if ( null !== $new && $new !== $widget['content'] ) {
				$widgets[ $key ]['content'] = $new;
				$dirty                      = true;
			}
		}
		if ( ! $dirty ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Compare-and-set on the value that was read.
		$done = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND MD5(option_value) = %s", maybe_serialize( $widgets ), 'widget_block', md5( $raw ) ) );
		if ( 1 === (int) $done ) {
			wp_cache_delete( 'alloptions', 'options' );
			wp_cache_delete( 'widget_block', 'options' );
		}
	}

	/**
	 * Rename the opening, closing and self-closing delimiters of the old block.
	 *
	 * The delimiter grammar is "<!--", whitespace, an optional "/" and "wp:<name>", followed by whitespace.
	 * Block names are lower case, so the match is case sensitive.
	 *
	 * @param string $content Block markup.
	 * @return string|null Null on a regular expression error.
	 */
	public static function rewrite_block_delimiters( $content ) {
		return preg_replace(
			'#<!--([ \t\f\r\n]+)(/?)wp:' . preg_quote( Legacy_Names::BLOCK, '#' ) . '(?=[ \t\f\r\n])#',
			'<!--$1$2wp:' . self::NEW_BLOCK,
			$content
		);
	}

	// ---------------------------------------------------------------------------------------------
	// Lock, status, failure
	// ---------------------------------------------------------------------------------------------

	/**
	 * Take the lock: insert it, or take over one older than LOCK_TTL. Each step is one compare-and-set statement.
	 *
	 * @return bool
	 */
	private function acquire_lock() {
		global $wpdb;

		$token = wp_generate_uuid4() . '|' . time();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Insert-if-absent in one statement; the option API has no compare-and-set.
		$inserted = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'off')", self::OPTION_LOCK, $token ) );

		if ( 1 !== (int) $inserted ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The lock as stored.
			$held = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::OPTION_LOCK ) );
			if ( ! is_string( $held ) ) {
				return false;
			}
			$parts = explode( '|', $held );
			$since = (int) end( $parts );
			if ( time() - $since <= self::LOCK_TTL ) {
				return false;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Takes over the stale lock only if nobody else did first.
			$taken = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", $token, self::OPTION_LOCK, $held ) );
			if ( 1 !== (int) $taken ) {
				return false;
			}
		}

		$this->lock_token = $token;
		if ( ! $this->shutdown_registered ) {
			$this->shutdown_registered = true;
			register_shutdown_function( [ $this, 'release_lock' ] );
		}
		return true;
	}

	/**
	 * Release the lock when this object holds it (also called on shutdown, after a fatal error too).
	 *
	 * @return void
	 */
	public function release_lock() {
		global $wpdb;

		if ( '' === $this->lock_token ) {
			return;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Deletes the lock only when it is still ours.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", self::OPTION_LOCK, $this->lock_token ) );
		$this->lock_token = '';
	}

	/**
	 * Status as stored (under the lock; the option cache may be stale in another process).
	 *
	 * @return array
	 */
	private function read_status() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The status as stored.
		$raw    = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::OPTION_STATUS ) );
		$status = is_string( $raw ) ? maybe_unserialize( $raw ) : [];
		return is_array( $status ) ? $status : [];
	}

	/**
	 * Save the status (delete the option when nothing is left in it).
	 *
	 * @param array $status Status.
	 * @return bool False when it could not be written.
	 */
	private function save_status( array $status ) {
		global $wpdb;

		self::forget_option_cache( self::OPTION_STATUS );
		if ( ! $status ) {
			delete_option( self::OPTION_STATUS );
			return true;
		}
		update_option( self::OPTION_STATUS, $status, true );
		return '' === $wpdb->last_error;
	}

	/**
	 * Drop the option caches so that get_option() / update_option() see the stored value.
	 *
	 * @param string $name Option name.
	 * @return void
	 */
	private static function forget_option_cache( $name ) {
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		wp_cache_delete( $name, 'options' );
	}

	/**
	 * Record a failure (the mark is not written) and release the lock.
	 *
	 * @param string $reason One of db_error, not_run, rows_left, option, mark.
	 * @param string $detail Database error message, if any.
	 * @return false
	 */
	private function fail( $reason, $detail = '' ) {
		$status            = $this->read_status();
		$count             = isset( $status['failure']['count'] ) ? (int) $status['failure']['count'] : 0;
		$status['failure'] = [
			'count'  => $count + 1,
			'time'   => time(),
			'reason' => $reason,
			'detail' => substr( (string) $detail, 0, 200 ),
		];
		$this->save_status( $status );
		$this->release_lock();
		return false;
	}

	/**
	 * Record a failed statement.
	 *
	 * A false result with no error message means the statement did not run at all
	 * (a "query" filter emptied it).
	 *
	 * @param string|null $error Error message (default: the last one of wpdb).
	 * @return false
	 */
	private function fail_db( $error = null ) {
		global $wpdb;

		$error = null === $error ? (string) $wpdb->last_error : (string) $error;
		return $this->fail( '' === $error ? 'not_run' : 'db_error', $error );
	}

	// ---------------------------------------------------------------------------------------------
	// Editing while the conversion is pending
	// ---------------------------------------------------------------------------------------------

	/**
	 * Stop editing and deleting posts of the old post types (always), and of the new post types
	 * while the conversion is pending. Adding, editing and deleting meta map to edit_post too.
	 *
	 * Nothing changes when another plugin registers the old post types (they are its posts).
	 *
	 * @param string[] $caps    Required capabilities.
	 * @param string   $cap     Capability being checked.
	 * @param int      $user_id User ID.
	 * @param array    $args    Arguments; $args[0] is the post (ID or object).
	 * @return string[]
	 */
	public static function filter_map_meta_cap( $caps, $cap, $user_id, $args ) {
		if ( ! in_array( $cap, [ 'edit_post', 'delete_post' ], true ) || empty( $args[0] ) ) {
			return $caps;
		}
		if ( self::legacy_types_registered() ) {
			return $caps;
		}

		$type = get_post_type( $args[0] );
		if ( ! is_string( $type ) ) {
			return $caps;
		}
		if ( isset( Legacy_Names::POST_TYPES[ $type ] ) ) {
			$caps[] = 'do_not_allow';
		} elseif ( in_array( $type, Legacy_Names::POST_TYPES, true ) && self::is_pending() ) {
			$caps[] = 'do_not_allow';
		}
		return $caps;
	}

	/**
	 * On the edit screens of this plugin's post types (display and save), drop the post and meta
	 * caches of all posts of the new post types, so that the screen and the save read the database.
	 *
	 * A request that read the old rows before the conversion can put them into a persistent object
	 * cache after the conversion dropped the caches; saving a question over such a cache would replace
	 * the question order of its set with that one question. Post queries are not invalidated, so other
	 * screens and the front end keep their caches.
	 *
	 * @return void
	 */
	public static function flush_edit_screen_cache() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$type   = $screen ? (string) $screen->post_type : '';
		if ( '' === $type ) {
			global $typenow;
			$type = is_string( $typenow ) ? $typenow : '';
		}
		if ( isset( Legacy_Names::POST_TYPES[ $type ] ) || in_array( $type, Legacy_Names::POST_TYPES, true ) ) {
			self::flush_post_caches( false );
		}
	}

	// ---------------------------------------------------------------------------------------------
	// Notices
	// ---------------------------------------------------------------------------------------------

	/**
	 * Notices for administrators, on the plugins screen and this plugin's screens: another plugin owns
	 * the old post types, or the conversion stopped.
	 *
	 * @return void
	 */
	public static function render_admin_notices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		$ours = 'plugins' === $screen->id
			|| in_array( $screen->post_type, Legacy_Names::POST_TYPES, true )
			|| false !== strpos( (string) $screen->id, 'plg_mqs_' );
		if ( ! $ours ) {
			return;
		}

		if ( self::legacy_types_registered() ) {
			printf(
				'<div class="notice notice-warning"><p>%s</p></div>',
				wp_kses(
					sprintf(
						/* translators: %s: Post type name. */
						esc_html__( 'Another plugin registers the post type %s (or a related one). Data stored under the old names was not converted. Contact support if this is unexpected.', 'plugear-conditional-recommendation-flow' ),
						'<code>' . esc_html( (string) array_key_first( Legacy_Names::POST_TYPES ) ) . '</code>'
					),
					[ 'code' => [] ]
				)
			);
			return;
		}

		$status = self::get_status();
		if ( empty( $status['failure'] ) || ! self::is_pending() ) {
			return;
		}

		$reason = self::failure_reason_text( $status['failure'] );
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %s: Short reason why the data conversion stopped. */
					__( 'Data conversion for Recommendation Flow has not finished: %s. It retries each time you open an admin page. Until it finishes, question sets, questions and result contents cannot be created or edited. If this message stays, contact the plugin\'s support. Do not switch to an older version until it finishes.', 'plugear-conditional-recommendation-flow' ),
					$reason
				)
			)
		);
	}

	/**
	 * Short text for a recorded failure.
	 *
	 * @param array $failure Failure record.
	 * @return string
	 */
	private static function failure_reason_text( $failure ) {
		$reason = isset( $failure['reason'] ) ? (string) $failure['reason'] : '';
		$detail = isset( $failure['detail'] ) ? (string) $failure['detail'] : '';

		switch ( $reason ) {
			case 'not_run':
				return __( 'a database query did not run', 'plugear-conditional-recommendation-flow' );
			case 'rows_left':
				return __( 'some rows could not be converted', 'plugear-conditional-recommendation-flow' );
			case 'option':
				return __( 'a setting could not be copied', 'plugear-conditional-recommendation-flow' );
			case 'mark':
				return __( 'the completion mark could not be saved', 'plugear-conditional-recommendation-flow' );
		}

		$text = __( 'a database query failed', 'plugear-conditional-recommendation-flow' );
		return '' === $detail ? $text : $text . ' (' . $detail . ')';
	}
}
