<?php
/**
 * Migration from Jetpack Portfolio.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium\Migration;

use Ryadel\Projectarium\Content;
use Ryadel\Projectarium\Fields;
use Ryadel\Projectarium\Items;
use Ryadel\Projectarium\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Converts the Jetpack Portfolio entries in place: same post and term IDs, so permalinks, comments, revisions,
 * Polylang languages and translations stay as they are. What changes is the key of the post type and of the two
 * taxonomies, and every place that stores those keys (Polylang and Yoast SEO settings, menu items, Yoast primary
 * terms and indexables). A record of every change allows going back.
 */
final class Jetpack {

	/** Option holding the record of the migration (for the revert). */
	const RECORD = 'projectarium_jetpack_migration';

	/** Jetpack keys => plugin keys, longest first (string replacements depend on it). */
	const KEYS = array(
		'jetpack-portfolio-type' => Content::TYPE,
		'jetpack-portfolio-tag'  => Content::TAG,
		'jetpack-portfolio'      => Content::POST_TYPE,
	);

	/** URL bases of Jetpack, kept by the migration. */
	const BASES = array(
		'base'      => 'portfolio',
		'type_base' => 'project-type',
		'tag_base'  => 'project-tag',
	);

	/**
	 * Whether Jetpack itself registers the portfolio in this request (plugin active, portfolio module on).
	 *
	 * @return bool
	 */
	public static function jetpack_registers_portfolio() {
		return class_exists( 'Jetpack' ) && get_option( 'jetpack_portfolio' ) && post_type_exists( 'jetpack-portfolio' );
	}

	/**
	 * Current state: what a migration would convert, or what the last one converted.
	 *
	 * @return array
	 */
	public static function status() {
		global $wpdb;
		$record = get_option( self::RECORD );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- counts of rows that may belong to unregistered types.
		$posts = $wpdb->get_results( $wpdb->prepare( "SELECT post_status, COUNT(*) AS n FROM {$wpdb->posts} WHERE post_type = %s GROUP BY post_status", 'jetpack-portfolio' ), OBJECT_K );
		$terms = array();
		foreach ( array( 'jetpack-portfolio-type', 'jetpack-portfolio-tag' ) as $taxonomy ) {
			$terms[ $taxonomy ] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", $taxonomy ) );
		}
		// phpcs:enable
		$counts = array();
		foreach ( $posts as $status => $row ) {
			$counts[ $status ] = (int) $row->n;
		}
		return array(
			'posts'            => $counts,
			'total'            => array_sum( $counts ),
			'terms'            => $terms,
			'jetpack_active'   => self::jetpack_registers_portfolio(),
			'migrated'         => is_array( $record ) ? $record : null,
			'slug_conflicts'   => self::slug_conflicts(),
			'jetpack_option'   => (bool) get_option( 'jetpack_portfolio' ),
			'projects_present' => (int) wp_count_posts( Content::POST_TYPE )->publish,
		);
	}

	/**
	 * Jetpack entries whose slug is already used by a project of the plugin (the permalinks would clash).
	 *
	 * @return string[]
	 */
	private static function slug_conflicts() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT j.post_name FROM {$wpdb->posts} j INNER JOIN {$wpdb->posts} p ON p.post_name = j.post_name AND p.post_type = %s WHERE j.post_type = %s AND j.post_name <> ''",
				Content::POST_TYPE,
				'jetpack-portfolio'
			)
		);
	}

	/**
	 * Runs the migration.
	 *
	 * @param array $options {
	 *     Options.
	 *
	 *     @type bool     $dry_run          Only report. Default false.
	 *     @type string[] $solutions        Slugs of the entries (any translation) that are custom solutions.
	 *     @type array    $meta_map         Existing meta key => plugin field name, copied when the field is empty.
	 *     @type bool     $disable_jetpack  Turn the Jetpack portfolio module off when Jetpack registers it.
	 * }
	 * @return array{ok:bool,dry_run:bool,messages:string[],counts:array}
	 */
	public static function migrate( array $options = array() ) {
		global $wpdb;
		$options = wp_parse_args(
			$options,
			array(
				'dry_run'         => false,
				'solutions'       => array(),
				'meta_map'        => array(),
				'disable_jetpack' => false,
			)
		);
		$dry     = (bool) $options['dry_run'];
		$result  = array(
			'ok'       => false,
			'dry_run'  => $dry,
			'messages' => array(),
			'counts'   => array(),
		);
		$status  = self::status();

		if ( $status['migrated'] ) {
			$result['messages'][] = __( 'The migration was already done. Revert it first to run it again.', 'projectarium' );
			return $result;
		}
		if ( ! $status['total'] ) {
			$result['messages'][] = __( 'There are no Jetpack Portfolio entries to migrate.', 'projectarium' );
			return $result;
		}
		if ( $status['slug_conflicts'] ) {
			/* translators: %s: comma-separated slugs. */
			$result['messages'][] = sprintf( __( 'These slugs are already used by projects: %s. Rename them first.', 'projectarium' ), implode( ', ', $status['slug_conflicts'] ) );
			return $result;
		}
		if ( $status['jetpack_active'] && ! $options['disable_jetpack'] ) {
			$result['messages'][] = __( 'Jetpack still registers its portfolio. Turn its Portfolio module off first, or let the migration do it.', 'projectarium' );
			return $result;
		}
		foreach ( array_keys( (array) $options['meta_map'] ) as $from ) {
			$field = $options['meta_map'][ $from ];
			if ( ! isset( Fields::post_fields()[ $field ] ) ) {
				/* translators: %s: field name. */
				$result['messages'][] = sprintf( __( 'Unknown field: %s.', 'projectarium' ), $field );
				return $result;
			}
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.SlowDBQuery -- one-off conversion of keys.
		$post_ids = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'jetpack-portfolio' ) ) );
		$tt_ids   = array();
		foreach ( array( 'jetpack-portfolio-type', 'jetpack-portfolio-tag' ) as $taxonomy ) {
			$tt_ids[ $taxonomy ] = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT term_taxonomy_id FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", $taxonomy ) ) );
		}
		$menu_meta    = $wpdb->get_results( "SELECT meta_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_menu_item_object' AND meta_value IN ('jetpack-portfolio','jetpack-portfolio-type','jetpack-portfolio-tag')" );
		$yoast_meta   = $wpdb->get_col( "SELECT meta_id FROM {$wpdb->postmeta} WHERE meta_key IN ('_yoast_wpseo_primary_jetpack-portfolio-type','_yoast_wpseo_primary_jetpack-portfolio-tag')" );
		$solution_ids = self::ids_of_slugs( $post_ids, (array) $options['solutions'] );

		$result['counts'] = array(
			'posts'      => count( $post_ids ),
			'types'      => count( $tt_ids['jetpack-portfolio-type'] ),
			'tags'       => count( $tt_ids['jetpack-portfolio-tag'] ),
			'menu_items' => count( $menu_meta ),
			'yoast_meta' => count( $yoast_meta ),
			'solutions'  => count( $solution_ids ),
		);
		/* translators: 1: entries, 2: project types, 3: technologies. */
		$result['messages'][] = sprintf( __( 'Entries: %1$d. Project types: %2$d. Technologies: %3$d.', 'projectarium' ), $result['counts']['posts'], $result['counts']['types'], $result['counts']['tags'] );
		/* translators: 1: menu items, 2: Yoast primary terms, 3: custom solutions. */
		$result['messages'][] = sprintf( __( 'Menu items: %1$d. Yoast primary terms: %2$d. Custom solutions: %3$d.', 'projectarium' ), $result['counts']['menu_items'], $result['counts']['yoast_meta'], $result['counts']['solutions'] );
		if ( $dry ) {
			$result['ok']         = true;
			$result['messages'][] = __( 'Dry run: nothing was changed.', 'projectarium' );
			return $result;
		}

		$record = array(
			'time'           => time(),
			'posts'          => $post_ids,
			'tt_ids'         => $tt_ids,
			'menu_meta'      => array_map( 'intval', wp_list_pluck( $menu_meta, 'meta_id' ) ),
			'yoast_meta'     => array_map( 'intval', $yoast_meta ),
			'settings'       => get_option( Settings::OPTION, null ),
			'polylang'       => null,
			'wpseo_titles'   => array(),
			'added_meta'     => array(),
			'jetpack_option' => get_option( 'jetpack_portfolio', null ),
		);
		// Saved first, and again before every write whose previous value it must keep: if the migration stops at any
		// point, the revert still knows everything that was changed.
		update_option( self::RECORD, $record, false );
		self::step( 'record' );

		if ( $post_ids ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->posts} SET post_type = %s WHERE post_type = %s", Content::POST_TYPE, 'jetpack-portfolio' ) );
		}
		self::step( 'posts' );
		foreach ( $tt_ids as $taxonomy => $ids ) {
			if ( $ids ) {
				$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->term_taxonomy} SET taxonomy = %s WHERE taxonomy = %s", self::KEYS[ $taxonomy ], $taxonomy ) );
			}
		}
		self::step( 'terms' );
		foreach ( $menu_meta as $row ) {
			$wpdb->update( $wpdb->postmeta, array( 'meta_value' => self::KEYS[ $row->meta_value ] ), array( 'meta_id' => (int) $row->meta_id ) );
		}
		self::step( 'menus' );
		$wpdb->query( "UPDATE {$wpdb->postmeta} SET meta_key = REPLACE(meta_key, 'jetpack-portfolio-type', 'projectarium_type') WHERE meta_key = '_yoast_wpseo_primary_jetpack-portfolio-type'" );
		$wpdb->query( "UPDATE {$wpdb->postmeta} SET meta_key = REPLACE(meta_key, 'jetpack-portfolio-tag', 'projectarium_tag') WHERE meta_key = '_yoast_wpseo_primary_jetpack-portfolio-tag'" );
		self::step( 'yoast_meta' );
		self::map_indexables( self::KEYS );
		self::step( 'indexables' );
		// phpcs:enable

		// The rows changed under the object cache: what is cached (post type, meta keys, terms) is stale.
		foreach ( $post_ids as $post_id ) {
			clean_post_cache( $post_id );
		}
		wp_cache_flush();

		// Polylang and Yoast SEO settings: the previous values go in the record before the options are written.
		$record['polylang'] = self::polylang_lists();
		if ( null !== $record['polylang'] ) {
			update_option( self::RECORD, $record, false );
			self::map_polylang( self::KEYS );
			self::step( 'polylang' );
		}
		$record['wpseo_titles'] = self::wpseo_titles_previous( self::KEYS );
		if ( $record['wpseo_titles'] ) {
			update_option( self::RECORD, $record, false );
			self::map_wpseo_titles( self::KEYS );
			self::step( 'wpseo_titles' );
		}
		if ( null !== $record['jetpack_option'] && get_option( 'jetpack_portfolio' ) ) {
			update_option( 'jetpack_portfolio', 0 );
			self::step( 'jetpack_option' );
		}
		Settings::update( self::BASES );
		self::step( 'settings' );

		// Fields: kind of the custom solutions, primary type from Yoast, mapped meta. Only fields without a value are
		// set, and each post's list is in the record before its fields are added.
		foreach ( $post_ids as $post_id ) {
			$values = array();
			if ( in_array( $post_id, $solution_ids, true ) ) {
				$values['kind'] = 'solution';
			}
			$primary = (int) get_post_meta( $post_id, '_yoast_wpseo_primary_projectarium_type', true );
			if ( $primary ) {
				$values['primary_type'] = $primary;
			}
			foreach ( (array) $options['meta_map'] as $from => $field ) {
				$value = get_post_meta( $post_id, $from, true );
				if ( '' !== $value && null !== $value && ! isset( $values[ $field ] ) ) {
					$values[ $field ] = $value;
				}
			}
			$values = array_filter(
				$values,
				static function ( $field ) use ( $post_id ) {
					return ! metadata_exists( 'post', $post_id, Fields::key( $field ) );
				},
				ARRAY_FILTER_USE_KEY
			);
			if ( $values ) {
				$record['added_meta'][ $post_id ] = array_keys( $values );
				update_option( self::RECORD, $record, false );
				foreach ( $values as $field => $value ) {
					self::add_field( $post_id, $field, $value );
				}
				self::step( 'fields' );
			}
			clean_post_cache( $post_id );
		}
		foreach ( $tt_ids as $taxonomy => $ids ) {
			clean_term_cache( array(), self::KEYS[ $taxonomy ] );
			delete_option( $taxonomy . '_children' );
			delete_option( self::KEYS[ $taxonomy ] . '_children' );
		}
		update_option( self::RECORD, $record, false );
		update_option( Settings::FLUSH_OPTION, 1 );
		Items::flush();
		wp_cache_flush();
		self::step( 'done' );

		$result['ok']         = true;
		$result['messages'][] = __( 'Migration done. Permalinks are rebuilt on the next request.', 'projectarium' );
		return $result;
	}

	/**
	 * Undoes the recorded migration.
	 *
	 * @param bool $dry_run Only report.
	 * @return array{ok:bool,dry_run:bool,messages:string[],counts:array}
	 */
	public static function revert( $dry_run = false ) {
		global $wpdb;
		$record = get_option( self::RECORD );
		$result = array(
			'ok'       => false,
			'dry_run'  => (bool) $dry_run,
			'messages' => array(),
			'counts'   => array(),
		);
		if ( ! is_array( $record ) ) {
			$result['messages'][] = __( 'There is no migration to revert.', 'projectarium' );
			return $result;
		}
		$posts  = array_map( 'intval', (array) $record['posts'] );
		$tt_ids = (array) $record['tt_ids'];

		$result['counts'] = array(
			'posts'      => count( $posts ),
			'types'      => count( (array) ( $tt_ids['jetpack-portfolio-type'] ?? array() ) ),
			'tags'       => count( (array) ( $tt_ids['jetpack-portfolio-tag'] ?? array() ) ),
			'menu_items' => count( (array) $record['menu_meta'] ),
		);
		/* translators: 1: entries, 2: project types, 3: technologies. */
		$result['messages'][] = sprintf( __( 'Entries: %1$d. Project types: %2$d. Technologies: %3$d.', 'projectarium' ), $result['counts']['posts'], $result['counts']['types'], $result['counts']['tags'] );
		if ( $dry_run ) {
			$result['ok']         = true;
			$result['messages'][] = __( 'Dry run: nothing was changed.', 'projectarium' );
			return $result;
		}

		foreach ( (array) $record['added_meta'] as $post_id => $fields ) {
			foreach ( (array) $fields as $field ) {
				delete_post_meta( (int) $post_id, Fields::key( $field ) );
			}
		}
		$back = array_flip( self::KEYS );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.SlowDBQuery -- undo of the conversion.
		if ( $posts ) {
			$in = implode( ',', array_fill( 0, count( $posts ), '%d' ) );
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- $in holds only %d placeholders.
			$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->posts} SET post_type = %s WHERE post_type = %s AND ID IN ($in)", array_merge( array( 'jetpack-portfolio', Content::POST_TYPE ), $posts ) ) );
		}
		foreach ( $tt_ids as $taxonomy => $ids ) {
			$ids = array_map( 'intval', (array) $ids );
			if ( $ids ) {
				$in = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- $in holds only %d placeholders.
				$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->term_taxonomy} SET taxonomy = %s WHERE term_taxonomy_id IN ($in)", array_merge( array( $taxonomy ), $ids ) ) );
			}
		}
		foreach ( array_map( 'intval', (array) $record['menu_meta'] ) as $meta_id ) {
			$value = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_id = %d", $meta_id ) );
			if ( isset( $back[ $value ] ) ) {
				$wpdb->update( $wpdb->postmeta, array( 'meta_value' => $back[ $value ] ), array( 'meta_id' => $meta_id ) );
			}
		}
		$yoast = array_map( 'intval', (array) $record['yoast_meta'] );
		if ( $yoast ) {
			$in = implode( ',', array_fill( 0, count( $yoast ), '%d' ) );
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- $in holds only %d placeholders.
			$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_key = REPLACE(REPLACE(meta_key, 'projectarium_type', 'jetpack-portfolio-type'), 'projectarium_tag', 'jetpack-portfolio-tag') WHERE meta_id IN ($in)", $yoast ) );
		}
		self::map_indexables( $back );
		// phpcs:enable

		if ( is_array( $record['polylang'] ) ) {
			$options = get_option( 'polylang' );
			if ( is_array( $options ) ) {
				$options['post_types'] = $record['polylang']['post_types'];
				$options['taxonomies'] = $record['polylang']['taxonomies'];
				update_option( 'polylang', $options );
			}
		}
		$titles = self::raw_option( 'wpseo_titles' );
		if ( is_array( $titles ) && ! empty( $record['wpseo_titles'] ) ) {
			foreach ( (array) $record['wpseo_titles'] as $key => $value ) {
				if ( null === $value ) {
					unset( $titles[ $key ] );
				} else {
					$titles[ $key ] = $value;
				}
			}
			self::save_raw_option( 'wpseo_titles', $titles );
		}
		if ( null !== $record['jetpack_option'] ) {
			update_option( 'jetpack_portfolio', $record['jetpack_option'] );
		}
		if ( null === $record['settings'] ) {
			delete_option( Settings::OPTION );
		} else {
			update_option( Settings::OPTION, $record['settings'] );
		}
		update_option( Settings::FLUSH_OPTION, 1 );
		foreach ( $posts as $post_id ) {
			clean_post_cache( $post_id );
		}
		foreach ( array_keys( $tt_ids ) as $taxonomy ) {
			clean_term_cache( array(), $taxonomy );
			delete_option( $taxonomy . '_children' );
			delete_option( self::KEYS[ $taxonomy ] . '_children' );
		}
		Items::flush();
		wp_cache_flush();

		// Success only when everything the record says was changed is back; otherwise the record stays, and the revert
		// can run again (every step is idempotent).
		$problems = self::revert_problems( $record );
		if ( $problems ) {
			$result['messages']   = array_merge( $result['messages'], $problems );
			$result['messages'][] = __( 'The revert is incomplete: the record of the migration was kept. Run the revert again after fixing the cause.', 'projectarium' );
			return $result;
		}
		delete_option( self::RECORD );

		$result['ok']         = true;
		$result['messages'][] = __( 'Migration reverted. Permalinks are rebuilt on the next request.', 'projectarium' );
		return $result;
	}

	/**
	 * IDs of the entries with these slugs, and of all their translations.
	 *
	 * @param int[]    $post_ids Entries.
	 * @param string[] $slugs    Slugs.
	 * @return int[]
	 */
	private static function ids_of_slugs( array $post_ids, array $slugs ) {
		$slugs = array_filter( array_map( 'sanitize_title', $slugs ) );
		$ids   = array();
		foreach ( $post_ids as $post_id ) {
			if ( in_array( get_post_field( 'post_name', $post_id, 'raw' ), $slugs, true ) ) {
				$ids[] = $post_id;
				if ( function_exists( 'pll_get_post_translations' ) ) {
					$ids = array_merge( $ids, array_map( 'intval', array_values( (array) pll_get_post_translations( $post_id ) ) ) );
				}
			}
		}
		return array_values( array_unique( array_intersect( $ids, $post_ids ) ) );
	}

	/**
	 * Sets a field of a migrated entry when it has no value yet.
	 *
	 * @param int    $post_id Entry.
	 * @param string $field   Field name.
	 * @param mixed  $value   Value.
	 * @return bool Whether the field was added.
	 */
	private static function add_field( $post_id, $field, $value ) {
		$key = Fields::key( $field );
		if ( metadata_exists( 'post', $post_id, $key ) ) {
			return false;
		}
		$definition = Fields::post_fields()[ $field ];
		return (bool) add_post_meta( $post_id, $key, Fields::sanitize( $value, $definition ), true );
	}

	/**
	 * Marks the end of a write of the migration.
	 *
	 * @param string $step Step just written: record, posts, terms, menus, yoast_meta, indexables, polylang,
	 *                     wpseo_titles, jetpack_option, settings, fields (once per post with fields), done.
	 * @return void
	 */
	private static function step( $step ) {
		/**
		 * Fires after each write of the Jetpack migration, when the record already holds what it changed. The tests
		 * use it to stop the migration at every step and check that the revert brings everything back.
		 *
		 * @param string $step Step just written.
		 */
		do_action( 'projectarium_migration_step', $step );
	}

	/**
	 * What the revert could not bring back, as messages.
	 *
	 * @param array $record Record of the migration.
	 * @return string[]
	 */
	private static function revert_problems( array $record ) {
		global $wpdb;
		$problems = array();
		$posts    = array_map( 'intval', (array) $record['posts'] );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- checks after the revert; $in holds only %d placeholders.
		if ( $posts ) {
			$in = implode( ',', array_fill( 0, count( $posts ), '%d' ) );
			if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND ID IN ($in)", array_merge( array( Content::POST_TYPE ), $posts ) ) ) ) {
				$problems[] = __( 'Some entries still have the post type of the plugin.', 'projectarium' );
			}
		}
		foreach ( (array) $record['tt_ids'] as $taxonomy => $ids ) {
			$ids = array_map( 'intval', (array) $ids );
			if ( $ids ) {
				$in = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
				if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE taxonomy <> %s AND term_taxonomy_id IN ($in)", array_merge( array( $taxonomy ), $ids ) ) ) ) {
					/* translators: %s: taxonomy. */
					$problems[] = sprintf( __( 'Some terms are not back in %s.', 'projectarium' ), $taxonomy );
				}
			}
		}
		$menu = array_map( 'intval', (array) $record['menu_meta'] );
		if ( $menu ) {
			$in = implode( ',', array_fill( 0, count( $menu ), '%d' ) );
			if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_value IN (%s, %s, %s) AND meta_id IN ($in)", array_merge( array_values( self::KEYS ), $menu ) ) ) ) {
				$problems[] = __( 'Some menu items still point to the plugin.', 'projectarium' );
			}
		}
		// phpcs:enable
		foreach ( (array) $record['added_meta'] as $post_id => $fields ) {
			foreach ( (array) $fields as $field ) {
				if ( metadata_exists( 'post', (int) $post_id, Fields::key( $field ) ) ) {
					$problems[] = __( 'Some fields added by the migration are still there.', 'projectarium' );
					break 2;
				}
			}
		}
		if ( is_array( $record['polylang'] ) && self::polylang_lists() !== $record['polylang'] ) {
			$problems[] = __( 'The Polylang settings could not be restored.', 'projectarium' );
		}
		if ( ! empty( $record['wpseo_titles'] ) ) {
			$titles = self::raw_option( 'wpseo_titles' );
			foreach ( (array) $record['wpseo_titles'] as $key => $value ) {
				$current = is_array( $titles ) && array_key_exists( $key, $titles ) ? $titles[ $key ] : null;
				if ( ! is_array( $titles ) || $current !== $value ) {
					$problems[] = __( 'The Yoast SEO settings could not be restored.', 'projectarium' );
					break;
				}
			}
		}
		return $problems;
	}

	/**
	 * Translated post types and taxonomies of Polylang.
	 *
	 * @return array|null Keys post_types and taxonomies; null when Polylang has no settings.
	 */
	private static function polylang_lists() {
		$options = get_option( 'polylang' );
		if ( ! is_array( $options ) ) {
			return null;
		}
		return array(
			'post_types' => (array) ( $options['post_types'] ?? array() ),
			'taxonomies' => (array) ( $options['taxonomies'] ?? array() ),
		);
	}

	/**
	 * Replaces the keys in the translated post types and taxonomies of Polylang.
	 *
	 * @param array $map Old key => new key.
	 * @return void
	 */
	private static function map_polylang( array $map ) {
		$options = get_option( 'polylang' );
		$before  = self::polylang_lists();
		if ( ! is_array( $options ) || null === $before ) {
			return;
		}
		foreach ( array( 'post_types', 'taxonomies' ) as $list ) {
			$options[ $list ] = array_values(
				array_unique(
					array_map(
						static function ( $key ) use ( $map ) {
							return isset( $map[ $key ] ) ? $map[ $key ] : $key;
						},
						$before[ $list ]
					)
				)
			);
		}
		update_option( 'polylang', $options );
	}

	/**
	 * Previous values of the Yoast SEO settings that map_wpseo_titles() is going to write.
	 *
	 * @param array $map Old key => new key.
	 * @return array New key => its current value (null when it does not exist).
	 */
	private static function wpseo_titles_previous( array $map ) {
		$titles   = self::raw_option( 'wpseo_titles' );
		$previous = array();
		foreach ( is_array( $titles ) ? $titles : array() as $key => $value ) {
			if ( false !== strpos( (string) $key, 'jetpack-portfolio' ) ) {
				$new_key              = strtr( (string) $key, $map );
				$previous[ $new_key ] = array_key_exists( $new_key, $titles ) ? $titles[ $new_key ] : null;
			}
		}
		return $previous;
	}

	/**
	 * Copies the Yoast SEO settings of the Jetpack keys (titles, descriptions, noindex...) to the plugin keys. They
	 * replace what Yoast SEO may have set for the new keys by default when the plugin was activated.
	 *
	 * @param array $map Old key => new key.
	 * @return void
	 */
	private static function map_wpseo_titles( array $map ) {
		$titles = self::raw_option( 'wpseo_titles' );
		if ( ! is_array( $titles ) ) {
			return;
		}
		$changed = false;
		foreach ( $titles as $key => $value ) {
			if ( false === strpos( (string) $key, 'jetpack-portfolio' ) ) {
				continue;
			}
			$titles[ strtr( (string) $key, $map ) ] = is_string( $value ) && isset( $map[ $value ] ) ? $map[ $value ] : $value;
			$changed                                = true;
		}
		if ( $changed ) {
			self::save_raw_option( 'wpseo_titles', $titles );
		}
	}

	/**
	 * Value of an option as stored, without the filters of the plugin that owns it (Yoast SEO drops the keys of
	 * post types it does not consider, and fills its defaults).
	 *
	 * @param string $name Option name.
	 * @return mixed Null when the option does not exist.
	 */
	private static function raw_option( $name ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- read of the stored value, bypassing the owner's filters.
		$value = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $name ) );
		return null === $value ? null : maybe_unserialize( $value );
	}

	/**
	 * Stores an existing option as it is, without the validation of the plugin that owns it.
	 *
	 * @param string $name  Option name.
	 * @param mixed  $value Value.
	 * @return void
	 */
	private static function save_raw_option( $name, $value ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- write of the stored value, bypassing the owner's validation.
		$wpdb->update( $wpdb->options, array( 'option_value' => maybe_serialize( $value ) ), array( 'option_name' => $name ) );
		wp_cache_delete( $name, 'options' );
		wp_cache_delete( 'alloptions', 'options' );
	}

	/**
	 * Renames the object subtypes of the Yoast SEO indexables, when the table exists.
	 *
	 * @param array $map Old key => new key.
	 * @return void
	 */
	private static function map_indexables( array $map ) {
		global $wpdb;
		$table = $wpdb->prefix . 'yoast_indexable';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name from the prefix.
		if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) ) {
			return;
		}
		foreach ( $map as $from => $to ) {
			$wpdb->query( $wpdb->prepare( "UPDATE `{$table}` SET object_sub_type = %s WHERE object_sub_type = %s", $to, $from ) );
		}
		// phpcs:enable
	}
}
