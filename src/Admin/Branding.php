<?php
/**
 * Recognisable admin screens of the plugin.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium\Admin;

use Ryadel\Projectarium\Content;
use Ryadel\Projectarium\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * The screens of the plugin say they belong to Projectarium: the menu carries its name and logo, the list, the classic
 * editor, the taxonomies and the settings have a header strip (logo, name, version, section, Settings and Guide), the
 * meta boxes and the block editor panels start with a small logo and "Projectarium ·".
 *
 * The block editor is full screen and has no header strip. The content, its labels and the REST API do not change.
 */
final class Branding {

	/** Handle of the admin stylesheet. */
	const STYLE = 'projectarium-admin';

	/** Guide linked from the header strip. */
	const GUIDE = 'https://github.com/Ryadel/projectarium/blob/main/docs/customization.md';

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'in_admin_header', array( __CLASS__, 'header' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Menu icon: the logo in one colour, as a data URI, so the admin colour scheme paints it like the dashicons.
	 *
	 * @return string
	 */
	public static function menu_icon() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" fill-rule="evenodd" d="M10 .9 18.2 5.6v8.8L10 19.1 1.8 14.4V5.6Zm0 1.75L3.3 6.5v7l6.7 3.85 6.7-3.85v-7Z"/><rect fill="black" x="5.6" y="6.3" width="4.6" height="7.4" rx=".7"/><rect fill="black" x="11" y="6.3" width="3.3" height="3.3" rx=".5"/><rect fill="black" x="11" y="10.4" width="3.3" height="3.3" rx=".5"/></svg>';
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- data URI of the menu icon.
		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}

	/**
	 * Title of a meta box of the classic editor: the brand before the group title, in one element (the title bar of a
	 * box is a flex container: separate children would be pushed apart).
	 *
	 * @param string $title Group title.
	 * @return string HTML.
	 */
	public static function box_title( $title ) {
		return '<span class="projectarium-title"><span class="projectarium-brand">Projectarium<span aria-hidden="true"> ·</span></span> ' . esc_html( $title ) . '</span>';
	}

	/**
	 * Section of a screen of the plugin, for the header strip; null on the other screens and in the block editor.
	 *
	 * @param \WP_Screen|null $screen Screen.
	 * @return string|null
	 */
	public static function section( $screen ) {
		if ( ! $screen || ( method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor() ) ) {
			return null;
		}
		if ( self::is_settings( $screen ) ) {
			return __( 'Settings', 'projectarium' );
		}
		if ( 'edit-tags' === $screen->base || 'term' === $screen->base ) {
			$taxonomy = in_array( $screen->taxonomy, Content::taxonomies(), true ) ? get_taxonomy( $screen->taxonomy ) : null;
			if ( ! $taxonomy ) {
				return null;
			}
			return 'term' === $screen->base ? $taxonomy->labels->edit_item : $taxonomy->labels->name;
		}
		if ( Content::POST_TYPE !== $screen->post_type ) {
			return null;
		}
		$type = get_post_type_object( Content::POST_TYPE );
		if ( ! $type ) {
			return null;
		}
		if ( 'edit' === $screen->base ) {
			return $type->labels->name;
		}
		if ( 'post' === $screen->base ) {
			return 'add' === $screen->action ? $type->labels->add_new_item : $type->labels->edit_item;
		}
		return null;
	}

	/**
	 * Whether the screen is the settings page. Its ID starts with the sanitized title of the parent menu, which can
	 * change (translations, filters): the end is compared.
	 *
	 * @param \WP_Screen $screen Screen.
	 * @return bool
	 */
	private static function is_settings( $screen ) {
		$end = '_page_' . Settings_Page::SLUG;
		return substr( (string) $screen->id, -strlen( $end ) ) === $end;
	}

	/**
	 * Header strip on the screens of the plugin.
	 *
	 * @return void
	 */
	public static function header() {
		$section = self::section( function_exists( 'get_current_screen' ) ? get_current_screen() : null );
		if ( null === $section ) {
			return;
		}
		$screen = get_current_screen();
		echo '<div class="projectarium-header">';
		echo '<img src="' . esc_url( Plugin::url( 'images/projectarium.svg' ) ) . '" width="24" height="24" alt="">';
		echo '<span class="projectarium-header-name">Projectarium</span>';
		echo '<span class="projectarium-header-version">' . esc_html( PROJECTARIUM_VERSION ) . '</span>';
		echo '<span class="projectarium-header-sep" aria-hidden="true">›</span>';
		echo '<span class="projectarium-header-section">' . esc_html( $section ) . '</span>';
		echo '<span class="projectarium-header-links">';
		if ( current_user_can( 'manage_options' ) ) {
			$current = self::is_settings( $screen ) ? ' aria-current="page"' : '';
			echo '<a href="' . esc_url( Settings_Page::url() ) . '"' . $current . '>' . esc_html__( 'Settings', 'projectarium' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attribute.
		}
		echo '<a href="' . esc_url( self::GUIDE ) . '" target="_blank" rel="noopener">' . esc_html__( 'Guide', 'projectarium' );
		echo '<span aria-hidden="true"> ↗</span><span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'projectarium' ) . '</span></a>';
		echo '</span></div>';
	}

	/**
	 * Admin stylesheet on the screens of the plugin, block editor included (logo of the panels).
	 *
	 * @return void
	 */
	public static function enqueue() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ( Content::POST_TYPE !== $screen->post_type && ! in_array( $screen->taxonomy, Content::taxonomies(), true ) && ! self::is_settings( $screen ) ) ) {
			return;
		}
		wp_enqueue_style( self::STYLE, Plugin::url( 'css/admin.css' ), array(), Plugin::asset_version( 'css/admin.css' ) );
	}
}
