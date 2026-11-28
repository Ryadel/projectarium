<?php
/**
 * Polylang compatibility.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium;

defined( 'ABSPATH' ) || exit;

/**
 * Translated content by default, copy and synchronization of the fields between translations.
 *
 * Polylang copies custom fields only when its "Custom fields" synchronization is on. The fields marked `common` are
 * the same project in every language (kind, dates, image treatment, links to repositories), so the plugin keeps them
 * in sync itself whenever a project or a term is saved, whatever that option says. The `language` fields are copied
 * once, when a translation is created from the editor.
 */
final class Polylang {

	/** Option set once the plugin added its content to the translated types of Polylang. */
	const DEFAULTS_OPTION = 'projectarium_polylang_defaults';

	/**
	 * Whether a synchronization is running (the copies must not trigger new ones).
	 *
	 * @var bool
	 */
	private static $syncing = false;

	/**
	 * Adds the hooks. They do nothing without Polylang.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'admin_init', array( __CLASS__, 'ensure_defaults' ) );
		add_filter( 'pll_copy_post_metas', array( __CLASS__, 'copy_post_metas' ), 10, 5 );
		add_filter( 'pll_translate_post_meta', array( __CLASS__, 'translate_post_meta' ), 10, 5 );
		add_filter( 'pll_copy_term_metas', array( __CLASS__, 'copy_term_metas' ), 10, 5 );
		add_action( 'wp_after_insert_post', array( __CLASS__, 'sync_post' ), 20, 2 );
		add_action( 'saved_term', array( __CLASS__, 'sync_term' ), 20, 3 );
	}

	/**
	 * Whether Polylang is active and its API is loaded.
	 *
	 * @return bool
	 */
	public static function active() {
		return function_exists( 'pll_get_post_translations' ) && function_exists( 'pll_current_language' );
	}

	/**
	 * Makes the post type and the taxonomies translated in the Polylang settings, once: the administrator can turn
	 * them off afterwards.
	 *
	 * @return void
	 */
	public static function ensure_defaults() {
		if ( ! defined( 'POLYLANG_VERSION' ) || get_option( self::DEFAULTS_OPTION ) ) {
			return;
		}
		$options = get_option( 'polylang' );
		if ( ! is_array( $options ) ) {
			return;
		}
		$options['post_types'] = array_values( array_unique( array_merge( (array) ( $options['post_types'] ?? array() ), array( Content::POST_TYPE ) ) ) );
		$options['taxonomies'] = array_values( array_unique( array_merge( (array) ( $options['taxonomies'] ?? array() ), Content::taxonomies() ) ) );
		update_option( 'polylang', $options );
		update_option( self::DEFAULTS_OPTION, 1, false );
	}

	/**
	 * Fields of the projects copied by Polylang: the common ones always, the language ones only when a translation
	 * is created (not when Polylang synchronizes custom fields).
	 *
	 * @param string[] $keys Meta keys to copy.
	 * @param bool     $sync True when synchronizing, false when creating a translation.
	 * @param int      $from Source post ID.
	 * @return string[]
	 */
	public static function copy_post_metas( $keys, $sync, $from ) {
		if ( Content::POST_TYPE !== get_post_type( $from ) ) {
			return $keys;
		}
		return self::meta_keys( (array) $keys, Fields::post_fields(), $sync );
	}

	/**
	 * Fields of the terms copied by Polylang, as for the projects.
	 *
	 * @param string[] $keys Meta keys to copy.
	 * @param bool     $sync True when synchronizing.
	 * @param int      $from Source term ID.
	 * @return string[]
	 */
	public static function copy_term_metas( $keys, $sync, $from ) {
		$term   = get_term( $from );
		$fields = Fields::term_fields();
		if ( ! $term instanceof \WP_Term || ! isset( $fields[ $term->taxonomy ] ) ) {
			return $keys;
		}
		return self::meta_keys( (array) $keys, $fields[ $term->taxonomy ], $sync );
	}

	/**
	 * Adds the common keys, and the language keys unless synchronizing; removes the language keys when synchronizing.
	 *
	 * @param string[] $keys   Keys chosen by Polylang.
	 * @param array    $fields Field definitions.
	 * @param bool     $sync   Whether Polylang is synchronizing.
	 * @return string[]
	 */
	private static function meta_keys( array $keys, array $fields, $sync ) {
		foreach ( $fields as $name => $field ) {
			$key = Fields::key( $name );
			if ( 'common' === $field['lang'] || ! $sync ) {
				$keys[] = $key;
			} else {
				$keys = array_diff( $keys, array( $key ) );
			}
		}
		return array_values( array_unique( $keys ) );
	}

	/**
	 * Translates the IDs stored in a field when Polylang copies it.
	 *
	 * @param mixed  $value Meta value.
	 * @param string $key   Meta key.
	 * @param string $lang  Target language slug.
	 * @param int    $from  Source post ID.
	 * @return mixed
	 */
	public static function translate_post_meta( $value, $key, $lang, $from ) {
		if ( 0 !== strpos( (string) $key, Fields::PREFIX ) || Content::POST_TYPE !== get_post_type( $from ) ) {
			return $value;
		}
		$fields = Fields::post_fields();
		$name   = substr( $key, strlen( Fields::PREFIX ) );
		return isset( $fields[ $name ] ) ? self::translate_value( $value, $fields[ $name ], $lang ) : $value;
	}

	/**
	 * A field value with its IDs translated into a language; IDs without a translation are kept.
	 *
	 * @param mixed  $value Value.
	 * @param array  $field Field definition.
	 * @param string $lang  Language slug.
	 * @return mixed
	 */
	public static function translate_value( $value, array $field, $lang ) {
		if ( empty( $field['ids'] ) || ! self::active() ) {
			return $value;
		}
		$translate = static function ( $id ) use ( $field, $lang ) {
			$id         = absint( $id );
			$translated = 'term' === $field['ids'] ? pll_get_term( $id, $lang ) : pll_get_post( $id, $lang );
			return $translated ? (int) $translated : $id;
		};
		return is_array( $value ) ? array_values( array_unique( array_map( $translate, $value ) ) ) : ( $value ? $translate( $value ) : $value );
	}

	/**
	 * Copies the common fields of a saved project to its translations.
	 *
	 * @param int      $post_id Project ID.
	 * @param \WP_Post $post    Project.
	 * @return void
	 */
	public static function sync_post( $post_id, $post ) {
		if ( self::$syncing || ! self::active() || ! $post instanceof \WP_Post || Content::POST_TYPE !== $post->post_type ) {
			return;
		}
		$translations = array_diff( array_map( 'intval', (array) pll_get_post_translations( $post_id ) ), array( (int) $post_id ) );
		if ( ! $translations ) {
			return;
		}
		self::$syncing = true;
		foreach ( $translations as $lang => $translation_id ) {
			foreach ( Fields::post_fields() as $name => $field ) {
				if ( 'common' === $field['lang'] ) {
					self::copy_meta( 'post', $post_id, $translation_id, $name, $field, $lang );
				}
			}
		}
		self::$syncing = false;
	}

	/**
	 * Copies the common fields of a saved term to its translations.
	 *
	 * @param int    $term_id  Term ID.
	 * @param int    $tt_id    Term taxonomy ID.
	 * @param string $taxonomy Taxonomy.
	 * @return void
	 */
	public static function sync_term( $term_id, $tt_id, $taxonomy ) {
		$fields = Fields::term_fields();
		if ( self::$syncing || ! self::active() || ! isset( $fields[ $taxonomy ] ) || ! function_exists( 'pll_get_term_translations' ) ) {
			return;
		}
		$translations  = array_diff( array_map( 'intval', (array) pll_get_term_translations( $term_id ) ), array( (int) $term_id ) );
		self::$syncing = true;
		foreach ( $translations as $lang => $translation_id ) {
			foreach ( $fields[ $taxonomy ] as $name => $field ) {
				if ( 'common' === $field['lang'] ) {
					self::copy_meta( 'term', $term_id, $translation_id, $name, $field, $lang );
				}
			}
		}
		self::$syncing = false;
	}

	/**
	 * Copies one field from an object to its translation, translating IDs; removes it when the source has none.
	 *
	 * @param string $type  'post' or 'term'.
	 * @param int    $from  Source ID.
	 * @param int    $to    Target ID.
	 * @param string $name  Field name.
	 * @param array  $field Field definition.
	 * @param string $lang  Language of the target.
	 * @return void
	 */
	private static function copy_meta( $type, $from, $to, $name, array $field, $lang ) {
		$key = Fields::key( $name );
		if ( ! metadata_exists( $type, $from, $key ) ) {
			delete_metadata( $type, $to, $key );
			return;
		}
		$value = self::translate_value( get_metadata( $type, $from, $key, true ), $field, $lang );
		if ( get_metadata( $type, $to, $key, true ) !== $value || ! metadata_exists( $type, $to, $key ) ) {
			update_metadata( $type, $to, $key, $value );
		}
	}

	/**
	 * Language slug of a post, '' without Polylang or without a language.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function post_language( $post_id ) {
		return self::active() ? (string) pll_get_post_language( $post_id ) : '';
	}

	/**
	 * Current language slug: of the request on the front end, '' without Polylang. Falls back to the default
	 * language when Polylang has none yet (admin "all languages", WP-CLI).
	 *
	 * @return string
	 */
	public static function current_language() {
		if ( ! self::active() ) {
			return '';
		}
		$lang = (string) pll_current_language();
		return '' !== $lang ? $lang : (string) pll_default_language();
	}
}
