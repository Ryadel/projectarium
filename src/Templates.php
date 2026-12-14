<?php
/**
 * Overridable templates of the fallback markup.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium;

defined( 'ABSPATH' ) || exit;

/**
 * Finds and runs the templates in `templates/`. A theme overrides one by copying it to `projectarium/<name>.php` in
 * the child or parent theme. Each template has a `Version:` header: the settings page lists the theme copies and
 * flags those older than the plugin's.
 */
final class Templates {

	/**
	 * Names of the templates, with what each one prints.
	 *
	 * @return string[] name => description.
	 */
	public static function names() {
		return array(
			'details'       => __( 'Details box of a project', 'projectarium' ),
			'projects'      => __( 'List of projects', 'projectarium' ),
			'card'          => __( 'One project in a list', 'projectarium' ),
			'links'         => __( 'Link buttons of a project', 'projectarium' ),
			'list'          => __( 'A list field of a project', 'projectarium' ),
			'github-ribbon' => __( '"Fork me on GitHub" ribbon of a project', 'projectarium' ),
			'logo-wall'     => __( 'Logo wall', 'projectarium' ),
		);
	}

	/**
	 * Path of the plugin's own copy of a template.
	 *
	 * @param string $name Template name.
	 * @return string
	 */
	public static function plugin_path( $name ) {
		return dirname( PROJECTARIUM_FILE ) . '/templates/' . $name . '.php';
	}

	/**
	 * The copy of a template in the child or parent theme, '' when there is none.
	 *
	 * @param string $name Template name.
	 * @return string
	 */
	public static function theme_path( $name ) {
		return (string) locate_template( array( 'projectarium/' . $name . '.php' ) );
	}

	/**
	 * The file used for a template: the theme copy, else the plugin's.
	 *
	 * @param string $name Template name.
	 * @param array  $args Arguments passed to the template.
	 * @return string '' for an unknown name.
	 */
	public static function locate( $name, array $args = array() ) {
		$name = (string) $name;
		if ( ! isset( self::names()[ $name ] ) ) {
			return '';
		}
		$path = self::theme_path( $name );
		if ( '' === $path ) {
			$path = self::plugin_path( $name );
		}
		/**
		 * Filters the file of a template.
		 *
		 * @param string $path File: the copy in the theme, else the plugin's.
		 * @param string $name Template name: details, projects, card, links, list, github-ribbon or logo-wall.
		 * @param array  $args Arguments passed to the template.
		 */
		return (string) apply_filters( 'projectarium_template', $path, $name, $args );
	}

	/**
	 * Runs a template and returns its HTML.
	 *
	 * @param string $name Template name.
	 * @param array  $args Arguments, available in the template as `$args`.
	 * @return string
	 */
	public static function render( $name, array $args = array() ) {
		$path = self::locate( $name, $args );
		if ( '' === $path || ! is_readable( $path ) ) {
			return '';
		}
		ob_start();
		self::run( $path, $args );
		$html = (string) ob_get_clean();
		/**
		 * Filters the HTML of a template.
		 *
		 * @param string $html HTML.
		 * @param string $name Template name: details, projects, card, links, list, github-ribbon or logo-wall.
		 * @param array  $args Arguments passed to the template.
		 */
		return (string) apply_filters( 'projectarium_template_html', $html, (string) $name, $args );
	}

	/**
	 * Includes a template file with only `$args` in scope.
	 *
	 * @param string $path File.
	 * @param array  $args Arguments.
	 * @return void
	 */
	private static function run( $path, array $args ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- used by the template.
		include $path;
	}

	/**
	 * The `Version:` header of a template file.
	 *
	 * @param string $path File.
	 * @return string
	 */
	public static function version( $path ) {
		$data = get_file_data( $path, array( 'version' => 'Version' ) );
		return (string) $data['version'];
	}

	/**
	 * The templates the active theme overrides.
	 *
	 * @return array[] { name, path, version, current, outdated }.
	 */
	public static function overrides() {
		$list = array();
		foreach ( array_keys( self::names() ) as $name ) {
			$path = self::theme_path( $name );
			if ( '' === $path ) {
				continue;
			}
			$version = self::version( $path );
			$current = self::version( self::plugin_path( $name ) );
			$list[]  = array(
				'name'     => $name,
				'path'     => $path,
				'version'  => $version,
				'current'  => $current,
				'outdated' => '' === $version || version_compare( $version, $current, '<' ),
			);
		}
		return $list;
	}
}
