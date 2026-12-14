<?php
/**
 * Plugin bootstrap.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the hooks of every part of the plugin.
 */
final class Plugin {

	/**
	 * Whether `boot()` already ran.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Hooks everything. Called once, when the main file is loaded.
	 *
	 * @return void
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		add_action( 'init', array( __CLASS__, 'load_textdomain' ), 0 );
		Content::register_hooks();
		Fields::register_hooks();
		Polylang::register_hooks();
		Frontend::register_hooks();
		Blocks::register_hooks();
		Logo_Wall::register_hooks();
		Bindings::register_hooks();
		Query_Loop::register_hooks();
		Patterns::register_hooks();
		Migration\Link_Buttons::register_hooks();
		if ( is_admin() ) {
			Admin\Settings_Page::register_hooks();
			Admin\Branding::register_hooks();
			Admin\Editor::register_hooks();
			Admin\Meta_Boxes::register_hooks();
			Admin\Terms::register_hooks();
			Admin\List_Table::register_hooks();
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'projectarium', __NAMESPACE__ . '\\CLI' );
		}
	}

	/**
	 * Loads the translations shipped with the plugin when WordPress.org has none for the site language.
	 *
	 * @return void
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'projectarium', false, dirname( plugin_basename( PROJECTARIUM_FILE ) ) . '/languages' );
	}

	/**
	 * Activation: registers the content and rebuilds the rewrite rules.
	 *
	 * @return void
	 */
	public static function activate() {
		Polylang::ensure_defaults();
		Content::register();
		flush_rewrite_rules();
	}

	/**
	 * Deactivation: removes the rewrite rules of the content.
	 *
	 * @return void
	 */
	public static function deactivate() {
		unregister_post_type( Content::POST_TYPE );
		flush_rewrite_rules();
	}

	/**
	 * Public URL of a file of the plugin.
	 *
	 * @param string $path Path relative to the plugin folder.
	 * @return string
	 */
	public static function url( $path ) {
		return plugins_url( $path, PROJECTARIUM_FILE );
	}

	/**
	 * Version of a file of the plugin for the asset URLs: its modification time, else the plugin version.
	 *
	 * @param string $path Path relative to the plugin folder.
	 * @return string
	 */
	public static function asset_version( $path ) {
		$file = dirname( PROJECTARIUM_FILE ) . '/' . $path;
		return is_readable( $file ) ? PROJECTARIUM_VERSION . '.' . filemtime( $file ) : PROJECTARIUM_VERSION;
	}
}
