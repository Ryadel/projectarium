<?php
/**
 * Block editor panel of the projects.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium\Admin;

use Ryadel\Projectarium\Content;
use Ryadel\Projectarium\Fields;
use Ryadel\Projectarium\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the "Project" panels of the block editor (js/editor.js), which edit the registered meta through the REST API.
 */
final class Editor {

	/** Script handle. */
	const SCRIPT = 'projectarium-editor';

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Enqueues the panel on the project screens.
	 *
	 * @return void
	 */
	public static function enqueue() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || Content::POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_script(
			self::SCRIPT,
			Plugin::url( 'js/editor.js' ),
			array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-components', 'wp-data', 'wp-core-data', 'wp-i18n', 'wp-block-editor' ),
			Plugin::asset_version( 'js/editor.js' ),
			true
		);
		wp_set_script_translations( self::SCRIPT, 'projectarium', dirname( PROJECTARIUM_FILE ) . '/languages' );
		wp_add_inline_script( self::SCRIPT, 'window.projectariumEditorData = ' . wp_json_encode( self::data() ) . ';', 'before' );
	}

	/**
	 * Data of the panels (window.projectariumEditorData): the groups and the fields with their controls (Fields::ui()).
	 *
	 * @return array
	 */
	public static function data() {
		$fields = array();
		foreach ( Fields::editor_fields() as $name => $field ) {
			$fields[ $name ] = array(
				'key'        => Fields::key( $name ),
				'kind'       => $field['kind'],
				'type'       => $field['type'],
				'default'    => Fields::default_value( $field ),
				'properties' => isset( $field['properties'] ) ? $field['properties'] : null,
				'ui'         => $field['ui'],
			);
		}
		$groups = array();
		foreach ( Fields::groups() as $id => $title ) {
			$groups[] = array(
				'id'    => $id,
				'title' => $title,
			);
		}
		return array(
			'postType'     => Content::POST_TYPE,
			'typeTaxonomy' => Content::TYPE,
			'typeRestBase' => 'project-types',
			'groups'       => $groups,
			'order'        => array_keys( $fields ),
			'fields'       => $fields,
		);
	}
}
