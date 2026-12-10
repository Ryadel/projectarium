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
 * place: going back to 1.2 shows the same page. Each project is marked once done; a record keeps the list each one
 * had, for the revert. It runs once by itself on the first web request after the update (init), and from WP-CLI (`wp projectarium
 * migrate-link-buttons`).
 */
final class Link_Buttons {

	/** Option holding the record: { time, posts: { ID: links before (null: none) }, reverted }. Autoloaded: read on
	 * every request by maybe_run(). */
	const RECORD = 'projectarium_link_buttons_migration';

	/** Option set while a run is in progress (no two runs at once). */
	const LOCK = 'projectarium_link_buttons_lock';

	/** Post meta marking a project already migrated. */
	const MARKER = '_projectarium_link_buttons';

	/** Fields of the buttons before 1.3.0, in their order. */
	const OLD = array( 'cta_primary', 'cta_secondary' );

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'init', array( __CLASS__, 'maybe_run' ), 30 );
		add_action( 'save_post_' . Content::POST_TYPE, array( __CLASS__, 'mark_saved' ) );
	}

	/**
	 * Marks a project saved after the migration: its list is already in the new form, so a later run (WP-CLI) leaves
	 * it alone.
	 *
	 * @param int $post_id Project ID.
	 * @return void
	 */
	public static function mark_saved( $post_id ) {
		$record = get_option( self::RECORD );
		if ( is_array( $record ) && empty( $record['reverted'] ) && ! wp_is_post_revision( $post_id ) ) {
			update_post_meta( $post_id, self::MARKER, 1 );
		}
	}

	/**
	 * Runs the migration once, on the first web request after the update. Not under WP-CLI, where the command does it
	 * on purpose (so `--dry-run` can come first); later runs come from WP-CLI only.
	 *
	 * @return void
	 */
	public static function maybe_run() {
		if ( ( defined( 'WP_CLI' ) && WP_CLI ) || false !== get_option( self::RECORD ) ) {
			return;
		}
		$lock = (int) get_option( self::LOCK );
		if ( $lock && $lock > time() - 10 * MINUTE_IN_SECONDS ) {
			return;
		}
		delete_option( self::LOCK );
		if ( ! add_option( self::LOCK, time(), '', false ) ) {
			return;
		}
		self::migrate( false );
		delete_option( self::LOCK );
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
	 * Migrates the projects not migrated yet.
	 *
	 * @param bool $dry_run Only report what would change.
	 * @return array { ok, dry_run, messages: string[], changed: int[] }
	 */
	public static function migrate( $dry_run ) {
		$stored   = get_option( self::RECORD );
		$defaults = array(
			'time'     => time(),
			'posts'    => array(),
			'reverted' => 0,
		);
		$record   = array_merge( $defaults, is_array( $stored ) ? $stored : array() );
		$messages = array();
		$changed  = array();
		$key      = Fields::key( 'links' );
		foreach ( self::project_ids() as $id ) {
			if ( get_post_meta( $id, self::MARKER, true ) ) {
				continue;
			}
			$plan = self::plan( $id );
			if ( null === $plan ) {
				// Nothing to merge: the list stays as it is (a project made with 1.3.0, or with no buttons at all).
				if ( ! $dry_run ) {
					update_post_meta( $id, self::MARKER, 1 );
				}
				continue;
			}
			$changed[]  = $id;
			$messages[] = sprintf( '#%d %s (%s): %s', $id, get_the_title( $id ), get_post_status( $id ), self::describe( $plan ) );
			if ( $dry_run ) {
				continue;
			}
			if ( ! array_key_exists( $id, $record['posts'] ) ) {
				$record['posts'][ $id ] = metadata_exists( 'post', $id, $key ) ? get_post_meta( $id, $key, true ) : null;
				$record['time']         = time();
				$record['reverted']     = 0;
				update_option( self::RECORD, $record, true );
			}
			update_post_meta( $id, $key, wp_slash( $plan ) );
			update_post_meta( $id, self::MARKER, 1 );
		}
		if ( ! $dry_run ) {
			update_option( self::RECORD, $record, true );
		}
		array_unshift( $messages, sprintf( '%d project(s) to change.', count( $changed ) ) );
		return array(
			'ok'       => true,
			'dry_run'  => (bool) $dry_run,
			'messages' => $messages,
			'changed'  => $changed,
		);
	}

	/**
	 * Puts back the list each migrated project had, and unmarks every project; the old buttons are still there, so a
	 * new migration (WP-CLI) writes the same lists again.
	 *
	 * @param bool $dry_run Only report what would change.
	 * @return array { ok, dry_run, messages: string[], changed: int[] }
	 */
	public static function revert( $dry_run ) {
		$record   = get_option( self::RECORD );
		$posts    = is_array( $record ) && ! empty( $record['posts'] ) ? (array) $record['posts'] : array();
		$key      = Fields::key( 'links' );
		$messages = array( sprintf( '%d project(s) to put back.', count( $posts ) ) );
		foreach ( $posts as $id => $before ) {
			$messages[] = sprintf( '#%d %s: %s', $id, get_the_title( $id ), null === $before ? '(no list)' : self::describe( (array) $before ) );
			if ( $dry_run ) {
				continue;
			}
			if ( null === $before ) {
				delete_post_meta( $id, $key );
			} else {
				update_post_meta( $id, $key, wp_slash( $before ) );
			}
		}
		if ( ! $dry_run ) {
			foreach ( self::project_ids() as $id ) {
				delete_post_meta( $id, self::MARKER );
			}
			update_option(
				self::RECORD,
				array(
					'time'     => is_array( $record ) && isset( $record['time'] ) ? (int) $record['time'] : time(),
					'posts'    => array(),
					'reverted' => time(),
				),
				true
			);
		}
		return array(
			'ok'       => true,
			'dry_run'  => (bool) $dry_run,
			'messages' => $messages,
			'changed'  => array_map( 'intval', array_keys( $posts ) ),
		);
	}

	/**
	 * The new list of a project, or null when it would not change.
	 *
	 * @param int $id Project ID.
	 * @return array[]|null
	 */
	public static function plan( $id ) {
		$fields  = Fields::post_fields();
		$current = Fields::sanitize( get_post_meta( $id, Fields::key( 'links' ), true ), $fields['links'] );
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
