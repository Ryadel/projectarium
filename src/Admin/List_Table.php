<?php
/**
 * Columns and filters of the projects list.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium\Admin;

use Ryadel\Projectarium\Content;
use Ryadel\Projectarium\Fields;

defined( 'ABSPATH' ) || exit;

/**
 * Kind, featured, status and year columns; filter by kind.
 */
final class List_Table {

	/** Query string parameter of the kind filter. */
	const KIND_PARAM = 'projectarium_kind';

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_filter( 'manage_' . Content::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . Content::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( __CLASS__, 'filter' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'apply_filter' ) );
	}

	/**
	 * Labels of the kinds.
	 *
	 * @return array<string,string>
	 */
	public static function kinds() {
		return array(
			'product'  => __( 'Product', 'projectarium' ),
			'solution' => __( 'Custom solution', 'projectarium' ),
		);
	}

	/**
	 * Adds the columns after the title.
	 *
	 * @param string[] $columns Columns.
	 * @return string[]
	 */
	public static function columns( $columns ) {
		$out = array();
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['projectarium_kind']     = __( 'Kind', 'projectarium' );
				$out['projectarium_featured'] = '<span class="dashicons dashicons-star-filled" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Featured', 'projectarium' ) . '</span>';
				$out['projectarium_status']   = __( 'Status', 'projectarium' );
				$out['projectarium_year']     = __( 'Year', 'projectarium' );
			}
		}
		return $out;
	}

	/**
	 * Prints a column.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Project ID.
	 * @return void
	 */
	public static function column( $column, $post_id ) {
		switch ( $column ) {
			case 'projectarium_kind':
				$kinds = self::kinds();
				$kind  = (string) Fields::get( $post_id, 'kind' );
				echo esc_html( isset( $kinds[ $kind ] ) ? $kinds[ $kind ] : $kind );
				break;
			case 'projectarium_featured':
				if ( Fields::get( $post_id, 'featured' ) ) {
					echo '<span class="dashicons dashicons-star-filled" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Featured', 'projectarium' ) . '</span>';
				}
				break;
			case 'projectarium_status':
				echo esc_html( 'legacy' === Fields::get( $post_id, 'status' ) ? __( 'Past', 'projectarium' ) : __( 'Active', 'projectarium' ) );
				break;
			case 'projectarium_year':
				$release = (string) Fields::get( $post_id, 'release_date' );
				echo esc_html( '' !== $release ? substr( $release, 0, 4 ) : get_the_date( 'Y', $post_id ) );
				break;
		}
	}

	/**
	 * Kind filter above the list.
	 *
	 * @param string $post_type Post type of the list.
	 * @return void
	 */
	public static function filter( $post_type ) {
		if ( Content::POST_TYPE !== $post_type ) {
			return;
		}
		$current = isset( $_GET[ self::KIND_PARAM ] ) ? sanitize_key( wp_unslash( $_GET[ self::KIND_PARAM ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- list filter.
		echo '<label class="screen-reader-text" for="projectarium-kind-filter">' . esc_html__( 'Filter by kind', 'projectarium' ) . '</label>';
		echo '<select name="' . esc_attr( self::KIND_PARAM ) . '" id="projectarium-kind-filter">';
		echo '<option value="">' . esc_html__( 'All kinds', 'projectarium' ) . '</option>';
		foreach ( self::kinds() as $kind => $label ) {
			echo '<option value="' . esc_attr( $kind ) . '"' . selected( $current, $kind, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * Applies the kind filter. Projects without the field are products.
	 *
	 * @param \WP_Query $query Query.
	 * @return void
	 */
	public static function apply_filter( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || Content::POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}
		$kind = isset( $_GET[ self::KIND_PARAM ] ) ? sanitize_key( wp_unslash( $_GET[ self::KIND_PARAM ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- list filter.
		if ( ! isset( self::kinds()[ $kind ] ) ) {
			return;
		}
		$key        = Fields::key( 'kind' );
		$meta_query = 'solution' === $kind
			? array(
				array(
					'key'   => $key,
					'value' => 'solution',
				),
			)
			: array(
				'relation' => 'OR',
				array(
					'key'   => $key,
					'value' => 'product',
				),
				array(
					'key'     => $key,
					'compare' => 'NOT EXISTS',
				),
			);
		$query->set( 'meta_query', $meta_query ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin list filter.
	}
}
