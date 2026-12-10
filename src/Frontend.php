<?php
/**
 * Front end without theme support.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium;

defined( 'ABSPATH' ) || exit;

/**
 * What the plugin does on the front end when the theme does not present the portfolio: the details box after the
 * text of a project, its "Fork me on GitHub" ribbon at the top of the page, and the 301 from the archive of the post
 * type to the index page. With
 * `add_theme_support( 'projectarium' )` none of this runs: the theme owns the templates.
 */
final class Frontend {

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		Items::register_hooks();
		add_action( 'template_redirect', array( __CLASS__, 'redirect_archive' ) );
		add_filter( 'the_content', array( __CLASS__, 'append_details' ), 20 );
		add_action( 'wp_body_open', array( __CLASS__, 'github_ribbon' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Sends the archive of the post type to the index page in the language of the request, keeping the index
	 * parameters. Feeds stay where they are.
	 *
	 * @return void
	 */
	public static function redirect_archive() {
		if ( current_theme_supports( 'projectarium' ) || ! is_post_type_archive( Content::POST_TYPE ) || is_feed() ) {
			return;
		}
		$page = Index::page_id();
		if ( ! $page ) {
			return;
		}
		$target = (string) get_permalink( $page );
		$vars   = Index::query_vars();
		foreach ( array( $vars['tab'], $vars['type'], 'tab', 'type' ) as $name ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public parameters carried over to the index.
			if ( isset( $_GET[ $name ] ) && is_string( $_GET[ $name ] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$target = add_query_arg( $name, rawurlencode( sanitize_title( wp_unslash( $_GET[ $name ] ) ) ), $target );
			}
		}
		/**
		 * Filters the target of the 301 from the archive of the projects; '' keeps the archive.
		 *
		 * @param string $target URL.
		 */
		$target = (string) apply_filters( 'projectarium_archive_redirect', $target );
		if ( '' !== $target && wp_safe_redirect( $target, 301 ) ) {
			exit;
		}
	}

	/**
	 * Whether a piece of block markup already shows project data: a Projectarium block about the project, or a block
	 * bound to a project field.
	 *
	 * @param string $markup Block markup.
	 * @return bool
	 */
	public static function shows_project_data( $markup ) {
		$markup = (string) $markup;
		foreach ( array( 'project-details', 'project-links', 'project-list' ) as $name ) {
			if ( false !== strpos( $markup, '<!-- wp:projectarium/' . $name ) ) {
				return true;
			}
		}
		return false !== strpos( $markup, '"source":"' . Bindings::SOURCE . '"' ) || false !== strpos( $markup, '"source":"projectarium\/field"' );
	}

	/**
	 * Adds the details box after the text of a single project, in the main loop. It is left out when the project
	 * content or the block template already shows project data with blocks.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public static function append_details( $content ) {
		global $_wp_current_template_content;
		if ( current_theme_supports( 'projectarium' ) || ! is_singular( Content::POST_TYPE ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$item = projectarium_get_project( get_the_ID() );
		if ( ! $item ) {
			return $content;
		}
		$show = ! self::shows_project_data( get_post_field( 'post_content', get_the_ID(), 'raw' ) ) && ! self::shows_project_data( $_wp_current_template_content );
		/**
		 * Filters whether the details box is added after the content of a project (themes without portfolio support).
		 *
		 * @param bool  $show False when the content or the block template already shows project data with blocks.
		 * @param array $item Normalized item.
		 */
		if ( ! apply_filters( 'projectarium_details_box', $show, $item ) ) {
			return $content;
		}
		return $content . Render::details( $item );
	}

	/**
	 * Prints the "Fork me on GitHub" ribbon of a single project at the top of the page, when it is on and the theme
	 * does not present the portfolio.
	 *
	 * @return void
	 */
	public static function github_ribbon() {
		if ( current_theme_supports( 'projectarium' ) || ! is_singular( Content::POST_TYPE ) ) {
			return;
		}
		$item = projectarium_get_project( get_queried_object_id() );
		/**
		 * Filters whether the "Fork me on GitHub" ribbon is printed at the top of a project page (themes without
		 * portfolio support).
		 *
		 * @param bool  $show True when the project has its ribbon on and a repository on github.com.
		 * @param array $item Normalized item.
		 */
		if ( ! $item || ! apply_filters( 'projectarium_github_ribbon', '' !== $item['github_ribbon'], $item ) ) {
			return;
		}
		echo Render::github_ribbon( $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the template.
	}

	/**
	 * Fallback CSS on single projects.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( is_singular( Content::POST_TYPE ) ) {
			Render::enqueue_style();
		}
	}
}
