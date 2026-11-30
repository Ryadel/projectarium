<?php
/**
 * Filters of the Query Loop variation "Projects".
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium;

defined( 'ABSPATH' ) || exit;

/**
 * The variation (js/bindings.js) keeps its filters in the `query` attribute of the Query Loop: `projectariumKind`
 * (any, product, solution), `projectariumStatus` (any, active, legacy) and `projectariumFeatured`. The front end reads
 * them from the block context; the editor preview sends them to the REST API as extra parameters.
 */
final class Query_Loop {

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_filter( 'query_loop_block_query_vars', array( __CLASS__, 'block_query' ), 10, 2 );
		add_filter( 'rest_' . Content::POST_TYPE . '_query', array( __CLASS__, 'rest_query' ), 10, 2 );
	}

	/**
	 * Meta query of the filters.
	 *
	 * @param mixed $kind     any, product or solution.
	 * @param mixed $status   any, active or legacy.
	 * @param mixed $featured Featured projects only.
	 * @return array[] Clauses, none when nothing is filtered.
	 */
	public static function meta_query( $kind, $status, $featured ) {
		$clauses = array();
		$default = array(
			'kind'   => 'product',
			'status' => 'active',
		);
		foreach ( array(
			'kind'   => array( (string) $kind, array( 'product', 'solution' ) ),
			'status' => array( (string) $status, array( 'active', 'legacy' ) ),
		) as $name => $filter ) {
			if ( ! in_array( $filter[0], $filter[1], true ) ) {
				continue;
			}
			$clause = array(
				'key'   => Fields::key( $name ),
				'value' => $filter[0],
			);
			// A project saved before the field existed has no value: it counts as the default.
			$clauses[] = $default[ $name ] === $filter[0] ? array(
				'relation' => 'OR',
				$clause,
				array(
					'key'     => Fields::key( $name ),
					'compare' => 'NOT EXISTS',
				),
			) : $clause;
		}
		if ( rest_sanitize_boolean( $featured ) ) {
			$clauses[] = array(
				'key'   => Fields::key( 'featured' ),
				'value' => '1',
			);
		}
		return $clauses;
	}

	/**
	 * Adds the clauses to query arguments.
	 *
	 * @param array $args    WP_Query arguments.
	 * @param array $clauses Clauses.
	 * @return array
	 */
	private static function add( array $args, array $clauses ) {
		if ( ! $clauses ) {
			return $args;
		}
		$existing = isset( $args['meta_query'] ) && is_array( $args['meta_query'] ) ? $args['meta_query'] : array();
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- filters chosen by the site owner.
		$args['meta_query'] = array_merge( array( 'relation' => 'AND' ), array_filter( array( $existing ) ), $clauses );
		return $args;
	}

	/**
	 * Front end: the filters in the `query` context of the Query Loop.
	 *
	 * @param array     $query Query arguments.
	 * @param \WP_Block $block Post Template block.
	 * @return array
	 */
	public static function block_query( $query, $block ) {
		$context = isset( $block->context['query'] ) && is_array( $block->context['query'] ) ? $block->context['query'] : array();
		if ( ! isset( $context['postType'] ) || Content::POST_TYPE !== $context['postType'] ) {
			return $query;
		}
		$get = static function ( $key, $fallback ) use ( $context ) {
			return isset( $context[ $key ] ) ? $context[ $key ] : $fallback;
		};
		return self::add( (array) $query, self::meta_query( $get( 'projectariumKind', 'any' ), $get( 'projectariumStatus', 'any' ), $get( 'projectariumFeatured', false ) ) );
	}

	/**
	 * Editor preview: the same filters as REST parameters.
	 *
	 * @param array            $args    WP_Query arguments.
	 * @param \WP_REST_Request $request Request.
	 * @return array
	 */
	public static function rest_query( $args, $request ) {
		$kind   = $request->get_param( 'projectariumKind' );
		$status = $request->get_param( 'projectariumStatus' );
		$feat   = $request->get_param( 'projectariumFeatured' );
		if ( null === $kind && null === $status && null === $feat ) {
			return $args;
		}
		return self::add( (array) $args, self::meta_query( $kind, $status, $feat ) );
	}
}
