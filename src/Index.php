<?php
/**
 * Portfolio index page and its parameters.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium;

defined( 'ABSPATH' ) || exit;

/**
 * The index is a WordPress page chosen in the settings (with Polylang, each language uses its translation). It is
 * filtered with two URL parameters, read from the query string: the tab (products or solutions) and the type.
 */
final class Index {

	/**
	 * ID of the index page in a language: the translation of the chosen page, else the chosen page; 0 when no
	 * published page is chosen.
	 *
	 * @param string|null $lang Language; null = current.
	 * @return int
	 */
	public static function page_id( $lang = null ) {
		$page = (int) Settings::get( 'index_page' );
		if ( ! $page || 'page' !== get_post_type( $page ) ) {
			return 0;
		}
		$lang = null === $lang ? Polylang::current_language() : (string) $lang;
		if ( '' !== $lang && Polylang::active() ) {
			$translated = (int) pll_get_post( $page, $lang );
			if ( $translated && 'publish' === get_post_status( $translated ) ) {
				return $translated;
			}
		}
		return 'publish' === get_post_status( $page ) ? $page : 0;
	}

	/**
	 * URL of the index in the current language, with the tab parameter for the solutions. Falls back to the archive
	 * of the post type when no index page is set.
	 *
	 * @param string $kind product | solution | '' (no tab parameter).
	 * @return string
	 */
	public static function url( $kind = '' ) {
		$page = self::page_id();
		$url  = $page ? (string) get_permalink( $page ) : (string) get_post_type_archive_link( Content::POST_TYPE );
		if ( 'solution' === $kind && '' !== $url ) {
			$vars = self::query_vars();
			$url  = add_query_arg( $vars['tab'], $vars['solutions'], $url );
		}
		/**
		 * Filters the URL of the portfolio index.
		 *
		 * @param string $url  URL.
		 * @param string $kind product | solution | ''.
		 */
		return (string) apply_filters( 'projectarium_index_url', $url, $kind );
	}

	/**
	 * Whether the current request shows the index: the index page in any language, or the archive of the post type.
	 *
	 * @return bool
	 */
	public static function is_index() {
		$is = false;
		if ( is_post_type_archive( Content::POST_TYPE ) ) {
			$is = true;
		} elseif ( is_page() ) {
			$page = (int) Settings::get( 'index_page' );
			$ids  = $page && Polylang::active() ? array_map( 'intval', (array) pll_get_post_translations( $page ) ) : array();
			$ids  = $ids ? $ids : array( $page );
			$is   = $page && in_array( (int) get_queried_object_id(), $ids, true );
		}
		/**
		 * Filters whether the current request shows the portfolio index.
		 *
		 * @param bool $is Whether it does.
		 */
		return (bool) apply_filters( 'projectarium_is_index', $is );
	}

	/**
	 * Names and values of the index parameters in the current language (`?tab=solutions&type=desktop`): translatable
	 * strings, so Italian uses `?tab=soluzioni&tipo=desktop`.
	 *
	 * @return array{tab:string,solutions:string,type:string}
	 */
	public static function query_vars() {
		$vars = array(
			'tab'       => sanitize_key( _x( 'tab', 'URL parameter of the index: products or solutions', 'projectarium' ) ),
			'solutions' => sanitize_title( _x( 'solutions', 'URL parameter value: the custom solutions tab', 'projectarium' ) ),
			'type'      => sanitize_key( _x( 'type', 'URL parameter of the index: project type', 'projectarium' ) ),
		);
		/**
		 * Filters the names and values of the index parameters.
		 *
		 * @param array $vars { tab, solutions, type }.
		 */
		$vars = (array) apply_filters( 'projectarium_query_vars', $vars );
		return array(
			'tab'       => isset( $vars['tab'] ) && '' !== $vars['tab'] ? (string) $vars['tab'] : 'tab',
			'solutions' => isset( $vars['solutions'] ) && '' !== $vars['solutions'] ? (string) $vars['solutions'] : 'solutions',
			'type'      => isset( $vars['type'] ) && '' !== $vars['type'] ? (string) $vars['type'] : 'type',
		);
	}

	/**
	 * Filter requested in the URL of the index. The English names (`tab`, `solutions`, `type`) are always accepted.
	 *
	 * @return array{kind:string,type:string}
	 */
	public static function current_filter() {
		$vars = self::query_vars();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public, read-only filter of a listing.
		$tab  = isset( $_GET[ $vars['tab'] ] ) ? sanitize_title( wp_unslash( $_GET[ $vars['tab'] ] ) ) : ( isset( $_GET['tab'] ) ? sanitize_title( wp_unslash( $_GET['tab'] ) ) : '' );
		$type = isset( $_GET[ $vars['type'] ] ) ? sanitize_title( wp_unslash( $_GET[ $vars['type'] ] ) ) : ( isset( $_GET['type'] ) ? sanitize_title( wp_unslash( $_GET['type'] ) ) : '' );
		// phpcs:enable
		return array(
			'kind' => in_array( $tab, array( $vars['solutions'], 'solutions', 'solution' ), true ) ? 'solution' : 'product',
			'type' => (string) $type,
		);
	}
}
