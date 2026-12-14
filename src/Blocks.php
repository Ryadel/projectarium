<?php
/**
 * Fallback blocks.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium;

defined( 'ABSPATH' ) || exit;

/**
 * Dynamic blocks: for themes without portfolio support a list of projects and the details, link buttons and list
 * fields of a project; for every theme the logo wall (Logo_Wall).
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
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n', 'wp-data', 'wp-core-data', 'wp-api-fetch' ),
			Plugin::asset_version( 'js/blocks.js' ),
			true
		);
		wp_set_script_translations( self::SCRIPT, 'projectarium', dirname( PROJECTARIUM_FILE ) . '/languages' );

		$dir = dirname( PROJECTARIUM_FILE ) . '/blocks/';
		register_block_type( $dir . 'projects', array( 'render_callback' => array( __CLASS__, 'render_projects' ) ) );
		register_block_type( $dir . 'project-details', array( 'render_callback' => array( __CLASS__, 'render_details' ) ) );
		register_block_type( $dir . 'project-links', array( 'render_callback' => array( __CLASS__, 'render_links' ) ) );
		register_block_type( $dir . 'project-list', array( 'render_callback' => array( __CLASS__, 'render_list' ) ) );
		register_block_type( $dir . 'logo-wall', array( 'render_callback' => array( Logo_Wall::class, 'render_block' ) ) );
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
	 * The project of a block: the chosen one, else the project being shown (block context, then the current post).
	 *
	 * @param array          $attributes Block attributes.
	 * @param \WP_Block|null $block      Block instance.
	 * @return array|null Normalized item.
	 */
	private static function item( $attributes, $block ) {
		$id = isset( $attributes['projectId'] ) ? (int) $attributes['projectId'] : 0;
		if ( ! $id && $block instanceof \WP_Block && isset( $block->context['postId'] ) ) {
			$id = (int) $block->context['postId'];
		}
		return projectarium_get_project( $id ? $id : null );
	}

	/**
	 * Wraps the HTML of a block, or returns '' when there is none.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	private static function wrap( $html ) {
		if ( '' === trim( $html ) ) {
			return '';
		}
		Render::enqueue_style();
		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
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
		$item = self::item( $attributes, $block );
		return $item ? self::wrap( Render::details( $item ) ) : '';
	}

	/**
	 * Renders `projectarium/project-links`: the link buttons and the trial version of the project (template "links").
	 *
	 * @param array     $attributes Block attributes { projectId, show: all|buttons|trial, or actions|links before 1.3.0 }.
	 * @param string    $content    Inner content (none).
	 * @param \WP_Block $block      Block instance.
	 * @return string
	 */
	public static function render_links( $attributes, $content = '', $block = null ) {
		$item = self::item( $attributes, $block );
		if ( ! $item ) {
			return '';
		}
		return self::wrap( Render::links( $item, Render::links_show( $attributes['show'] ?? 'all', $item['id'] ) ) );
	}

	/**
	 * Renders `projectarium/project-list`: a list field of the project (template "list").
	 *
	 * @param array     $attributes Block attributes { projectId, field, layout: list|inline }.
	 * @param string    $content    Inner content (none).
	 * @param \WP_Block $block      Block instance.
	 * @return string
	 */
	public static function render_list( $attributes, $content = '', $block = null ) {
		$item = self::item( $attributes, $block );
		if ( ! $item ) {
			return '';
		}
		return self::wrap(
			Render::field_list(
				$item,
				isset( $attributes['field'] ) ? (string) $attributes['field'] : 'platforms',
				isset( $attributes['layout'] ) && 'inline' === $attributes['layout'] ? 'inline' : 'list'
			)
		);
	}
}
