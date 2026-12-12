<?php
/**
 * Migration to the link buttons (1.3.0).
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium\Migration;

use Ryadel\Projectarium\Content;
use Ryadel\Projectarium\Fields;

defined( 'ABSPATH' ) || exit;

/**
 * Before 1.3.0 a project had a main button and a second button (`cta_primary`, `cta_secondary`) and a list of official
 * links (`links`); a theme showed the buttons, or its own buttons when there were none, then the links. From 1.3.0
 * the link buttons are one list, in order, kept in `links`: when it has entries, they are the buttons.
 *
 * The migration writes, for each project, the buttons it had (main, second), then its official links (in a new tab
 * when they lead to another site), without repeating an address. A project with official links and no button of its
 * own showed the theme's buttons before them: the usual ones are written first (product: "Source code" for the
 * repository, "Website"; solution: "<name> website"), so the page shows the same buttons. The old keys are left in
 * place: going back to 1.2 shows the same page.
 *
 * A project is marked once its new list is written and read back, and a project already in the new form is marked
 * too: one created with 1.3 or later, or one whose list was changed outside the migration (editor, WP-CLI, import);
 * a save that leaves the list alone marks nothing. Every write of the record is read back: without its record a
 * project is not touched. The record keeps the list each project had and the list written, for the revert. The
 * migration runs by itself on the first web request after the update (init), and again on a later request when that
 * run was cut short or could not write a project (10 minutes later), unless a revert started since; from WP-CLI with
 * `wp projectarium migrate-link-buttons`.
 */
final class Link_Buttons {

	/** Option holding the record: { time, posts: { ID: links before (null: none) }, after: { ID: links written },
	 * running (a run started and not finished), reverted (time a revert started; 0 once a project is migrated again),
	 * reverting: { ID: 1 } (projects a revert started on) }. Autoloaded: read on every request by maybe_run(). */
	const RECORD = 'projectarium_link_buttons_migration';

	/** Option set while a migration or a revert writes ("time:token"): one at a time, automatic run and WP-CLI alike.
	 * A lock older than LOCK_TTL is abandoned and can be taken; a run that lost its lock stops before its next write. */
	const LOCK = 'projectarium_link_buttons_lock';

	/** Seconds after which a lock is abandoned. */
	const LOCK_TTL = 600;

	/** Option holding the time of the next automatic try after a failed run (10 minutes later). */
	const RETRY = 'projectarium_link_buttons_retry';

	/** Post meta marking a project already migrated, or made in the new form. */
	const MARKER = '_projectarium_link_buttons';

	/** Fields of the buttons before 1.3.0, in their order. */
	const OLD = array( 'cta_primary', 'cta_secondary' );

	/** Tries of a step whose connection dropped or whose COMMIT failed (see guarded()). */
	const STEP_TRIES = 3;

	/** Result of a step that could not be written for sure (see guarded()). */
	const BROKEN = "\0broken";

	/** Message of a step that could not be written for sure. */
	const UNSURE = 'The database connection kept dropping during a write: stopped; run it again.';

	/** Message of a run that lost the lock. */
	const LOST = 'Stopped: another migration or revert took over the lock (this run had been still for too long); nothing more was written.';

	/**
	 * True while the migration or the revert writes a list: those writes do not mark the project by themselves.
	 *
	 * @var bool
	 */
	private static $writing = false;

	/**
	 * Token of the lock this process holds ('' for none); renewed by each step (guarded()).
	 *
	 * @var string
	 */
	private static $token = '';

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'init', array( __CLASS__, 'maybe_run' ), 30 );
		add_action( 'save_post_' . Content::POST_TYPE, array( __CLASS__, 'mark_created' ), 10, 3 );
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'mark_list_changed' ), 10, 3 );
		}
	}

	/**
	 * Marks a project when it is created: made with 1.3 or later, its list is already in the new form, before or
	 * after a migration or a revert. Saving an existing project marks nothing (see mark_list_changed()).
	 *
	 * @param int      $post_id Project ID.
	 * @param \WP_Post $post    Project.
	 * @param bool     $update  Whether an existing project was saved.
	 * @return void
	 */
	public static function mark_created( $post_id, $post = null, $update = true ) {
		if ( ! $update ) {
			update_post_meta( $post_id, self::MARKER, 1 );
		}
	}

	/**
	 * Marks a project whose list of link buttons was changed outside the migration and the revert: whoever changed it
	 * did it in the new form, so a later run leaves it alone.
	 *
	 * @param int|int[] $meta_id   Meta ID(s).
	 * @param int       $object_id Post ID.
	 * @param string    $meta_key  Meta key.
	 * @return void
	 */
	public static function mark_list_changed( $meta_id, $object_id, $meta_key ) {
		if ( self::$writing || Fields::key( 'links' ) !== $meta_key || Content::POST_TYPE !== get_post_type( $object_id ) ) {
			return;
		}
		update_post_meta( $object_id, self::MARKER, 1 );
	}

	/**
	 * Runs the migration on the first web request after the update, and on a later request while a run is unfinished
	 * (cut short, or a project that could not be written), 10 minutes after a failed try. Not under WP-CLI, where the
	 * command does it on purpose (so `--dry-run` can come first); after a finished run or once a revert has started,
	 * later runs come from WP-CLI only. The state read here may be old (cache, or a revert finished while this request
	 * waited): migrate() reads it again from the database once it holds the lock.
	 *
	 * @return void
	 */
	public static function maybe_run() {
		if ( ( defined( 'WP_CLI' ) && WP_CLI ) || ! self::unfinished() || (int) get_option( self::RETRY ) > time() ) {
			return;
		}
		$result = self::migrate( false, true );
		if ( ! empty( $result['busy'] ) || ! empty( $result['skipped'] ) ) {
			return;
		}
		if ( $result['ok'] ) {
			delete_option( self::RETRY );
		} else {
			update_option( self::RETRY, time() + 10 * MINUTE_IN_SECONDS, false );
		}
	}

	/**
	 * Takes the lock of the writes, atomically in the database (add_option() would overwrite a lock it does not see
	 * in its cache). An abandoned lock is taken over with a compare-and-set, which waits while its run is inside a
	 * write (guarded()) and fails once that write has renewed it.
	 *
	 * @return bool False when another run holds it (or this process already does).
	 */
	private static function lock() {
		global $wpdb;
		if ( '' !== self::$token ) {
			return false;
		}
		$token = time() . ':' . wp_generate_password( 20, false );
		$held  = self::lock_value();
		if ( null === $held ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- insert only when absent, no cache wanted.
			$taken = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'off')", self::LOCK, $token ) );
		} elseif ( (int) $held > time() - self::LOCK_TTL ) {
			return false;
		} else {
			// Abandoned: taken over only if nobody changed it in between. A wait that times out counts as busy.
			$where    = array(
				'option_name'  => self::LOCK,
				'option_value' => $held,
			);
			$suppress = $wpdb->suppress_errors( true );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- compare-and-set on the lock, no cache wanted.
			$taken = $wpdb->update( $wpdb->options, array( 'option_value' => $token ), $where );
			$wpdb->suppress_errors( $suppress );
		}
		self::forget_lock();
		if ( ! $taken ) {
			return false;
		}
		self::$token = $token;
		return true;
	}

	/**
	 * Runs the writes of one step inside a database transaction that first locks the row of the lock and checks that
	 * this run still holds it, then renews it: no other run can take the lock between the check and the writes, and a
	 * run that lost it (still for longer than LOCK_TTL) writes nothing. Each step is all or nothing: a step cut short
	 * (error, or the process ending) leaves no partial writes. A step whose connection dropped (wpdb reconnects and goes
	 * on, but the transaction was undone, or the writes after the drop went in one by one) or whose COMMIT failed is
	 * not taken as written: it is run again, from the start (every step writes the same values again), up to
	 * STEP_TRIES times. With tables that have no transactions (MyISAM) the check still comes right before the writes.
	 *
	 * @param callable $writes  The writes; returns a string or a bool, never null.
	 * @param int      $post_id Project written (its cache is dropped when the step is undone).
	 * @return mixed What $writes returned; null when this run no longer holds the lock (nothing written); BROKEN when
	 *               the step could not be written for sure.
	 * @throws \Throwable What $writes threw, once the step is undone.
	 */
	private static function guarded( callable $writes, $post_id = 0 ) {
		for ( $try = 1; $try <= self::STEP_TRIES; $try++ ) {
			$result = self::step( $writes, $post_id );
			if ( self::BROKEN !== $result ) {
				return $result;
			}
			self::forget_writes( $post_id );
		}
		return self::BROKEN;
	}

	/**
	 * One try of guarded().
	 *
	 * @param callable $writes  The writes.
	 * @param int      $post_id Project written.
	 * @return mixed What $writes returned, null (lock lost) or BROKEN.
	 * @throws \Throwable What $writes threw, once the step is undone.
	 */
	private static function step( callable $writes, $post_id ) {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- the lock row, inside the transaction: never from the cache.
		$connection = $wpdb->get_var( 'SELECT CONNECTION_ID()' );
		$wpdb->query( 'START TRANSACTION' );
		$wpdb->last_error = '';
		$held             = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s FOR UPDATE", self::LOCK ) );
		if ( null === $held || self::lock_id( $held ) !== self::lock_id( self::$token ) ) {
			$failed = '' !== $wpdb->last_error;
			$wpdb->query( 'ROLLBACK' );
			self::forget_lock();
			return $failed ? self::BROKEN : null;
		}
		$renewed = time() . ':' . self::lock_id( self::$token );
		$wpdb->update( $wpdb->options, array( 'option_value' => $renewed ), array( 'option_name' => self::LOCK ) );
		self::$token = $renewed;
		try {
			$result = $writes();
		} catch ( \Throwable $error ) {
			$wpdb->query( 'ROLLBACK' );
			self::forget_writes( $post_id );
			throw $error;
		}
		$committed = $wpdb->query( 'COMMIT' );
		$same      = null !== $connection && $wpdb->get_var( 'SELECT CONNECTION_ID()' ) === $connection;
		// phpcs:enable WordPress.DB.DirectDatabaseQuery
		self::forget_lock();
		return ( false !== $committed && $same ) ? $result : self::BROKEN;
	}

	/**
	 * The part of a lock that names its run (the random part, after the time): the time is renewed by each step, and
	 * a step undone also undoes its renewal.
	 *
	 * @param string $value Value of the lock.
	 * @return string
	 */
	private static function lock_id( $value ) {
		$value = (string) $value;
		$colon = strpos( $value, ':' );
		return false === $colon ? '' : substr( $value, $colon + 1 );
	}

	/**
	 * Drops from the cache of this process what an undone step may have written.
	 *
	 * @param int $post_id Project written, 0 for none.
	 * @return void
	 */
	private static function forget_writes( $post_id ) {
		self::$writing = false;
		self::forget_lock();
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( self::RECORD, 'options' );
		if ( $post_id ) {
			wp_cache_delete( $post_id, 'post_meta' );
		}
	}

	/**
	 * Releases the lock, when the run still holds it.
	 *
	 * @return void
	 */
	private static function unlock() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- compare-and-delete on the lock, no cache wanted.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value LIKE %s", self::LOCK, '%:' . $wpdb->esc_like( self::lock_id( self::$token ) ) ) );
		self::$token = '';
		self::forget_lock();
	}

	/**
	 * Drops the lock from the option cache of this process.
	 *
	 * @return void
	 */
	private static function forget_lock() {
		wp_cache_delete( self::LOCK, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
	}

	/**
	 * The lock as stored in the database, null when there is none.
	 *
	 * @return string|null
	 */
	private static function lock_value() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the lock is shared by processes: never from the cache.
		$value = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::LOCK ) );
		return null === $value ? null : (string) $value;
	}

	/**
	 * Whether the migration is still to run by itself: never run (no record), or a run not finished (cut short, or a
	 * project not written) with no revert since. A record without the running key (1.3.0) is finished; a revert, even
	 * one cut short, leaves the next migration to WP-CLI.
	 *
	 * @param bool $fresh Read the record from the database, not from the cache of this request.
	 * @return bool
	 */
	public static function unfinished( $fresh = false ) {
		$record = $fresh ? self::fresh_record() : get_option( self::RECORD );
		return false === $record || ( is_array( $record ) && ! empty( $record['running'] ) && empty( $record['reverted'] ) );
	}

	/**
	 * State: projects still to migrate, projects done, the record.
	 *
	 * @return array { pending: int[], done: int[], record: array|null }
	 */
	public static function status() {
		$pending = array();
		$done    = array();
		foreach ( self::project_ids() as $id ) {
			if ( get_post_meta( $id, self::MARKER, true ) ) {
				$done[] = $id;
			} else {
				$pending[] = $id;
			}
		}
		$record = get_option( self::RECORD );
		return array(
			'pending' => $pending,
			'done'    => $done,
			'record'  => is_array( $record ) ? $record : null,
		);
	}

	/**
	 * Migrates the projects not migrated yet. A project is written only once the record holds its lists, and marked
	 * only once its new list is read back as written; one that could not be written stays to do, and the run stays
	 * unfinished (`ok` false, the record still running). Without a record that can be written nothing is changed. It
	 * holds the lock of the writes (`busy` when another migration or revert holds it) and stops if it loses it. The
	 * automatic run checks again, under the lock, that the migration is still unfinished (`skipped` when not).
	 *
	 * @param bool $dry_run Only report what would change.
	 * @param bool $auto    Run by maybe_run(), not on purpose.
	 * @return array { ok, dry_run, messages: string[], changed: int[], error?: string, busy?: true, skipped?: true }
	 */
	public static function migrate( $dry_run, $auto = false ) {
		if ( $dry_run ) {
			return self::run_migrate( true );
		}
		if ( ! self::lock() ) {
			return self::busy();
		}
		try {
			if ( $auto && ! self::unfinished( true ) ) {
				return array(
					'ok'       => true,
					'dry_run'  => false,
					'messages' => array( 'Nothing to do: the migration is finished, or a revert started meanwhile.' ),
					'changed'  => array(),
					'skipped'  => true,
				);
			}
			return self::run_migrate( false );
		} finally {
			self::unlock();
		}
	}

	/**
	 * The migration (see migrate()). Each write is a step of guarded(): the record at the start, each project (its
	 * lists in the record, its new list, its mark), the record at the end.
	 *
	 * @param bool $dry_run Only report what would change.
	 * @return array
	 */
	private static function run_migrate( $dry_run ) {
		$stored   = $dry_run ? get_option( self::RECORD ) : self::fresh_record();
		$defaults = array(
			'time'     => time(),
			'posts'    => array(),
			'after'    => array(),
			'running'  => 0,
			'reverted' => 0,
		);
		$record   = array_merge( $defaults, is_array( $stored ) ? $stored : array() );
		$stop     = '';
		$messages = array();
		$changed  = array();
		$failed   = array();
		$key      = Fields::key( 'links' );
		if ( ! $dry_run ) {
			// Written before any project: a run cut short is seen, and resumed, by maybe_run().
			$record['running'] = 1;
			$saved             = self::guarded(
				static function () use ( $record ) {
					return self::save_record( $record );
				}
			);
			if ( null === $saved ) {
				return self::failure( $dry_run, array(), self::LOST );
			}
			if ( self::BROKEN === $saved ) {
				return self::failure( $dry_run, array(), self::UNSURE );
			}
			if ( ! $saved ) {
				return self::failure( $dry_run, array(), 'The record of the migration could not be written: nothing was changed.' );
			}
		}
		foreach ( self::project_ids() as $id ) {
			if ( get_post_meta( $id, self::MARKER, true ) ) {
				continue;
			}
			$plan = self::plan( $id );
			if ( null === $plan ) {
				// Nothing to merge: the list stays as it is (no buttons at all, or already in the new form).
				if ( ! $dry_run ) {
					$marked = self::guarded(
						static function () use ( $id ) {
							return update_post_meta( $id, self::MARKER, 1 );
						},
						$id
					);
					if ( null === $marked || self::BROKEN === $marked ) {
						$stop = null === $marked ? self::LOST : self::UNSURE;
						break;
					}
				}
				continue;
			}
			$changed[]  = $id;
			$messages[] = sprintf( '#%d %s (%s): %s', $id, get_the_title( $id ), get_post_status( $id ), self::describe( $plan ) );
			if ( $dry_run ) {
				continue;
			}
			$next = $record;
			if ( ! array_key_exists( $id, $next['posts'] ) ) {
				$next['posts'][ $id ] = metadata_exists( 'post', $id, $key ) ? get_post_meta( $id, $key, true ) : null;
			}
			$next['after'][ $id ] = $plan;
			$next['time']         = time();
			$next['reverted']     = 0;
			unset( $next['reverting'][ $id ] );
			$step = self::guarded(
				static function () use ( $id, $plan, $next ) {
					if ( ! self::save_record( $next ) ) {
						return 'record';
					}
					if ( ! self::write_list( $id, $plan ) ) {
						return 'list';
					}
					update_post_meta( $id, self::MARKER, 1 );
					return get_post_meta( $id, self::MARKER, true ) ? 'done' : 'mark';
				},
				$id
			);
			if ( null === $step ) {
				$stop = self::LOST;
				break;
			}
			if ( self::BROKEN === $step ) {
				$failed[] = $id;
				$stop     = self::UNSURE;
				break;
			}
			if ( 'record' === $step ) {
				$failed[]   = $id;
				$messages[] = sprintf( '#%d: the record could not be written; the project was not changed and stays to do.', $id );
				continue;
			}
			$record = $next;
			if ( 'list' === $step ) {
				$failed[]   = $id;
				$messages[] = sprintf( '#%d: the list could not be written; the project stays to do.', $id );
			} elseif ( 'mark' === $step ) {
				$failed[]   = $id;
				$messages[] = sprintf( '#%d: the list is written but the project could not be marked; a new run finds nothing to change.', $id );
			}
		}
		if ( '' === $stop && ! $dry_run ) {
			$record['running'] = $failed ? 1 : 0;
			$saved             = self::guarded(
				static function () use ( $record ) {
					return self::save_record( $record );
				}
			);
			if ( null === $saved || self::BROKEN === $saved ) {
				$stop = null === $saved ? self::LOST : self::UNSURE;
			} elseif ( ! $saved && ! $failed ) {
				$messages[] = 'The end of the run could not be written in the record: the next run finds nothing to change.';
				$failed[]   = 0;
			}
		}
		if ( '' !== $stop ) {
			$failed[]   = 0;
			$messages[] = $stop;
		}
		array_unshift( $messages, sprintf( '%d project(s) to change.', count( $changed ) ) );
		$result = array(
			'ok'       => ! $failed,
			'dry_run'  => (bool) $dry_run,
			'messages' => $messages,
			'changed'  => array_values( array_diff( $changed, $failed ) ),
		);
		if ( $failed ) {
			$result['error'] = 'The migration is not complete: run the command again.';
		}
		return $result;
	}

	/**
	 * Puts back the list each migrated project had, when it still holds the list the migration wrote, and unmarks the
	 * projects put back; the old buttons are still there, so a new migration (WP-CLI) writes the same lists again. A
	 * project whose list changed after the migration keeps it and its mark, like the projects made with 1.3. With a
	 * record from 1.3.0, which kept no copy of the lists written, the list written is worked out again from the list
	 * before and the old buttons (still in the database). Each list put back is read back: a project that could not be
	 * put back keeps its mark and stays in the record, for a second try. A project is noted in the record (`reverting`)
	 * when it is touched: only for those a list already as before counts as put back, so a list emptied on purpose
	 * after the migration is not taken for one. Before any project the record is marked reverted and not running: the
	 * automatic run no longer starts, even after a revert cut short. It holds the lock of the writes, like migrate().
	 *
	 * @param bool $dry_run Only report what would change.
	 * @return array { ok, dry_run, messages: string[], changed: int[], error?: string, busy?: true }
	 */
	public static function revert( $dry_run ) {
		if ( $dry_run ) {
			return self::run_revert( true );
		}
		if ( ! self::lock() ) {
			return self::busy();
		}
		try {
			return self::run_revert( false );
		} finally {
			self::unlock();
		}
	}

	/**
	 * The revert (see revert()). Each write is a step of guarded(), like in run_migrate().
	 *
	 * @param bool $dry_run Only report what would change.
	 * @return array
	 */
	private static function run_revert( $dry_run ) {
		$record    = $dry_run ? get_option( self::RECORD ) : self::fresh_record();
		$record    = is_array( $record ) ? $record : array();
		$posts     = ! empty( $record['posts'] ) ? (array) $record['posts'] : array();
		$after     = ! empty( $record['after'] ) ? (array) $record['after'] : array();
		$reverting = ! empty( $record['reverting'] ) ? (array) $record['reverting'] : array();
		$time      = isset( $record['time'] ) ? (int) $record['time'] : 0;
		$back      = array();
		$kept      = array();
		$failed    = array();
		$messages  = array();
		$stop      = '';
		if ( ! $dry_run ) {
			// Written before any project: from here on the automatic run leaves the migration to WP-CLI, even when this
			// revert is cut short.
			$record['running']  = 0;
			$record['reverted'] = time();
			$saved              = self::guarded(
				static function () use ( $record ) {
					return self::save_record( $record );
				}
			);
			if ( null === $saved ) {
				return self::failure( $dry_run, array(), self::LOST );
			}
			if ( self::BROKEN === $saved ) {
				return self::failure( $dry_run, array(), self::UNSURE );
			}
			if ( ! $saved ) {
				return self::failure( $dry_run, array(), 'The record of the migration could not be written: nothing was changed.' );
			}
		}
		foreach ( $posts as $id => $before ) {
			$id      = (int) $id;
			$halfway = isset( $reverting[ $id ] ) && self::is_back( $id, $before );
			if ( ! $halfway && ! self::unchanged( $id, $before, $after ) ) {
				$kept[]     = $id;
				$messages[] = sprintf( '#%d %s: changed after the migration, left as it is.', $id, get_the_title( $id ) );
				continue;
			}
			$messages[] = sprintf( '#%d %s: %s', $id, get_the_title( $id ), null === $before ? '(no list)' : self::describe( (array) $before ) );
			if ( $dry_run ) {
				$back[] = $id;
				continue;
			}
			$next                     = $record;
			$next['reverting'][ $id ] = 1;
			$step                     = self::guarded(
				static function () use ( $id, $before, $next ) {
					if ( ! self::save_record( $next ) ) {
						return 'record';
					}
					if ( ! self::write_list( $id, $before ) ) {
						return 'list';
					}
					delete_post_meta( $id, self::MARKER );
					return get_post_meta( $id, self::MARKER, true ) ? 'mark' : 'done';
				},
				$id
			);
			if ( null === $step ) {
				$stop = self::LOST;
				break;
			}
			if ( self::BROKEN === $step ) {
				$failed[] = $id;
				$stop     = self::UNSURE;
				break;
			}
			if ( 'record' === $step ) {
				$failed[]   = $id;
				$messages[] = sprintf( '#%d: the record could not be written; the project was not changed.', $id );
				continue;
			}
			$record           = $next;
			$reverting[ $id ] = 1;
			if ( 'list' === $step ) {
				$failed[]   = $id;
				$messages[] = sprintf( '#%d: the list could not be put back; the project keeps its mark and stays in the record.', $id );
			} elseif ( 'mark' === $step ) {
				$failed[]   = $id;
				$messages[] = sprintf( '#%d: the list is back but the mark could not be removed; the project stays in the record.', $id );
			} else {
				$back[] = $id;
			}
		}
		array_unshift( $messages, sprintf( '%d project(s) to put back, %d left as they are.', count( $back ) + count( $failed ), count( $kept ) ) );
		if ( '' === $stop && ! $dry_run ) {
			// Left in the record: the projects not put back, for a second revert.
			$left  = array_flip( $failed );
			$next  = array(
				'time'      => $time ? $time : time(),
				'posts'     => array_intersect_key( $posts, $left ),
				'after'     => array_intersect_key( $after, $left ),
				'reverting' => array_intersect_key( $reverting, $left ),
				'running'   => 0,
				'reverted'  => time(),
			);
			$saved = self::guarded(
				static function () use ( $next ) {
					return self::save_record( $next );
				}
			);
			if ( null === $saved || self::BROKEN === $saved ) {
				$stop = null === $saved ? self::LOST : self::UNSURE;
			} elseif ( ! $saved ) {
				$failed[]   = 0;
				$messages[] = 'The record could not be written: run the revert again (the lists already put back are left as they are).';
			}
		}
		if ( '' !== $stop ) {
			$failed[]   = 0;
			$messages[] = $stop;
		}
		$result = array(
			'ok'       => ! $failed,
			'dry_run'  => (bool) $dry_run,
			'messages' => $messages,
			'changed'  => $back,
		);
		if ( $failed ) {
			$result['error'] = 'The revert is not complete: run it again.';
		}
		return $result;
	}

	/**
	 * Whether a migrated project still holds the list the migration wrote: the copy in the record, or, with a record
	 * from 1.3.0, the list worked out again from the list before and the old buttons. Any change after the migration
	 * (editor, WP-CLI, a direct write) counts, whatever the date of the post.
	 *
	 * @param int   $id     Project ID.
	 * @param mixed $before List before the migration (null: none).
	 * @param array $after  Lists written, by project ID.
	 * @return bool
	 */
	private static function unchanged( $id, $before, array $after ) {
		$key = Fields::key( 'links' );
		if ( ! metadata_exists( 'post', $id, $key ) ) {
			return false;
		}
		$written = array_key_exists( $id, $after ) ? $after[ $id ] : self::plan( $id, null === $before ? '' : $before );
		return null !== $written && get_post_meta( $id, $key, true ) === $written;
	}

	/**
	 * Whether a project already holds its list from before the migration (a revert stopped halfway).
	 *
	 * @param int   $id     Project ID.
	 * @param mixed $before List before the migration (null: none).
	 * @return bool
	 */
	private static function is_back( $id, $before ) {
		$key = Fields::key( 'links' );
		return null === $before ? ! metadata_exists( 'post', $id, $key ) : ( metadata_exists( 'post', $id, $key ) && get_post_meta( $id, $key, true ) === $before );
	}

	/**
	 * Writes the list of a project (null: removes it) without marking it, and reads it back.
	 *
	 * @param int   $id    Project ID.
	 * @param mixed $links List (null: none).
	 * @return bool Whether the project now holds it.
	 */
	private static function write_list( $id, $links ) {
		$key           = Fields::key( 'links' );
		self::$writing = true;
		if ( null === $links ) {
			delete_post_meta( $id, $key );
		} else {
			update_post_meta( $id, $key, wp_slash( $links ) );
		}
		self::$writing = false;
		wp_cache_delete( $id, 'post_meta' );
		return self::is_back( $id, $links );
	}

	/**
	 * Writes the record and reads it back.
	 *
	 * @param array $record Record.
	 * @return bool Whether the option now holds it.
	 */
	private static function save_record( array $record ) {
		update_option( self::RECORD, $record, true );
		return get_option( self::RECORD ) === $record;
	}

	/**
	 * The record as stored in the database: autoloaded, so the copy loaded at the start of this request may be older
	 * than the last run of another process.
	 *
	 * @return mixed
	 */
	private static function fresh_record() {
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( self::RECORD, 'options' );
		return get_option( self::RECORD );
	}

	/**
	 * Result of a run that found the lock held by another one.
	 *
	 * @return array
	 */
	private static function busy() {
		return array( 'busy' => true ) + self::failure( false, array(), 'Another migration or revert of the link buttons is running: nothing was changed. Try again in a few minutes.' );
	}

	/**
	 * Result of a run stopped before any project.
	 *
	 * @param bool     $dry_run  Dry run.
	 * @param string[] $messages Messages.
	 * @param string   $error    Error.
	 * @return array
	 */
	private static function failure( $dry_run, array $messages, $error ) {
		return array(
			'ok'       => false,
			'dry_run'  => (bool) $dry_run,
			'messages' => $messages,
			'changed'  => array(),
			'error'    => $error,
		);
	}

	/**
	 * The new list of a project, or null when it would not change.
	 *
	 * @param int        $id    Project ID.
	 * @param mixed|null $links Its list of official links (null: the one it holds now; '' for none).
	 * @return array[]|null
	 */
	public static function plan( $id, $links = null ) {
		$fields  = Fields::post_fields();
		$current = Fields::sanitize( null === $links ? get_post_meta( $id, Fields::key( 'links' ), true ) : $links, $fields['links'] );
		$buttons = array();
		foreach ( self::OLD as $name ) {
			$raw = get_post_meta( $id, Fields::key( $name ), true );
			if ( is_array( $raw ) && isset( $raw['url'] ) && '' !== trim( (string) $raw['url'] ) ) {
				$buttons[] = array(
					'label'   => isset( $raw['label'] ) ? (string) $raw['label'] : '',
					'url'     => (string) $raw['url'],
					'type'    => '',
					'new_tab' => ! empty( $raw['new_tab'] ),
				);
			}
		}
		if ( ! $buttons && ! $current ) {
			return null;
		}
		if ( ! $buttons ) {
			$buttons = self::theme_buttons( $id );
		}
		$home = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		foreach ( $current as $link ) {
			$host            = (string) wp_parse_url( $link['url'], PHP_URL_HOST );
			$link['new_tab'] = $link['new_tab'] || ( '' !== $host && strtolower( $host ) !== strtolower( $home ) );
			$buttons[]       = $link;
		}
		$list = array();
		$seen = array();
		foreach ( Fields::sanitize( $buttons, $fields['links'] ) as $button ) {
			if ( '' !== $button['url'] && isset( $seen[ $button['url'] ] ) ) {
				continue;
			}
			$seen[ $button['url'] ] = true;
			$list[]                 = $button;
		}
		return $list === $current ? null : $list;
	}

	/**
	 * The buttons a theme usually showed for a project without buttons of its own, in the language of the project:
	 * product: "Source code" (the repository) and "Website"; solution: "<name> website".
	 *
	 * @param int $id Project ID.
	 * @return array[]
	 */
	private static function theme_buttons( $id ) {
		$repository = (string) Fields::get( $id, 'repository_url' );
		$website    = (string) Fields::get( $id, 'website_url' );
		$locale     = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $id, 'locale' ) : '';
		$switched   = '' !== $locale && switch_to_locale( $locale );
		$list       = array();
		if ( 'solution' === Fields::get( $id, 'kind' ) ) {
			/* translators: %s: project name. */
			$list[] = array( sprintf( __( '%s website', 'projectarium' ), get_the_title( $id ) ), $website );
		} else {
			$list[] = array( __( 'Source code', 'projectarium' ), $repository );
			$list[] = array( __( 'Website', 'projectarium' ), $website );
		}
		if ( $switched ) {
			restore_previous_locale();
		}
		$buttons = array();
		foreach ( $list as $entry ) {
			if ( '' !== $entry[1] ) {
				$buttons[] = array(
					'label'   => $entry[0],
					'url'     => $entry[1],
					'type'    => '',
					'new_tab' => true,
				);
			}
		}
		return $buttons;
	}

	/**
	 * A list of buttons in one line: "Label → URL (new tab) | …".
	 *
	 * @param array $buttons Buttons.
	 * @return string
	 */
	private static function describe( array $buttons ) {
		$parts = array();
		foreach ( $buttons as $button ) {
			if ( is_array( $button ) ) {
				$parts[] = ( isset( $button['label'] ) ? $button['label'] : '' ) . ' → ' . ( isset( $button['url'] ) ? $button['url'] : '' ) . ( ! empty( $button['new_tab'] ) ? ' (new tab)' : '' );
			}
		}
		return $parts ? implode( ' | ', $parts ) : '(empty)';
	}

	/**
	 * IDs of every project, whatever its status.
	 *
	 * @return int[]
	 */
	private static function project_ids() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, trash included, no cache wanted.
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s ORDER BY ID", Content::POST_TYPE ) ) );
	}
}
