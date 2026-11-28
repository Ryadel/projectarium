<?php
/**
 * Fallback blocks.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium;

defined( 'ABSPATH' ) || exit;

/**
 * Two dynamic blocks for themes without portfolio support: a list of projects and the details box of a project.
 */
final class Blocks {

	/** Handle of the editor script of the blocks. */
	const SCRIPT = 'projectarium-blocks';

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
	}

	/**
	 * Registers the editor script and the blocks.
	 *
	 * @return void
	 */
	public static function register() {
		wp_register_script(
			self::SCRIPT,
			Plugin::url( 'js/blocks.js' ),
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n', 'wp-data', 'wp-core-data' ),
			Plugin::asset_version( 'js/blocks.js' ),
			true
		);
		wp_set_script_translations( self::SCRIPT, 'projectarium', dirname( PROJECTARIUM_FILE ) . '/languages' );

		$dir = dirname( PROJECTARIUM_FILE ) . '/blocks/';
		register_block_type( $dir . 'projects', array( 'render_callback' => array( __CLASS__, 'render_projects' ) ) );
		register_block_type( $dir . 'project-details', array( 'render_callback' => array( __CLASS__, 'render_details' ) ) );
	}

	/**
	 * Renders `projectarium/projects`.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_projects( $attributes ) {
		$attributes = wp_parse_args(
			(array) $attributes,
			array(
				'kind'      => 'any',
				'status'    => 'active',
				'type'      => '',
				'featured'  => false,
				'number'    => 12,
				'layout'    => 'grid',
				'columns'   => 3,
				'showImage' => true,
			)
		);
		$items      = Items::query(
			array(
				'kind'     => in_array( $attributes['kind'], array( 'product', 'solution' ), true ) ? $attributes['kind'] : 'any',
				'status'   => in_array( $attributes['status'], array( 'active', 'legacy' ), true ) ? $attributes['status'] : 'any',
				'type'     => sanitize_title( (string) $attributes['type'] ),
				'featured' => $attributes['featured'] ? true : null,
				'orderby'  => $attributes['featured'] ? 'menu_order' : 'release',
				'number'   => max( 1, min( 100, (int) $attributes['number'] ) ),
			)
		);
		Render::enqueue_style();
		return '<div ' . get_block_wrapper_attributes() . '>' . Render::projects(
			$items,
			array(
				'layout'     => $attributes['layout'],
				'columns'    => $attributes['columns'],
				'show_image' => (bool) $attributes['showImage'],
			)
		) . '</div>';
	}

	/**
	 * Renders `projectarium/project-details`: the chosen project, else the project being shown.
	 *
	 * @param array     $attributes Block attributes.
	 * @param string    $content    Inner content (none).
	 * @param \WP_Block $block      Block instance.
	 * @return string
	 */
	public static function render_details( $attributes, $content = '', $block = null ) {
		$id = isset( $attributes['projectId'] ) ? (int) $attributes['projectId'] : 0;
		if ( ! $id && $block instanceof \WP_Block && isset( $block->context['postId'] ) ) {
			$id = (int) $block->context['postId'];
		}
		$item = projectarium_get_project( $id ? $id : null );
		if ( ! $item ) {
			return '';
		}
		$html = Render::details( $item );
		if ( '' === $html ) {
			return '';
		}
		Render::enqueue_style();
		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}
}
