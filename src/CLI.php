<?php
/**
 * WP-CLI commands.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium;

use Ryadel\Projectarium\Migration\Jetpack;
use Ryadel\Projectarium\Migration\Link_Buttons;

defined( 'ABSPATH' ) || exit;

/**
 * Manages Projectarium from the command line.
 */
final class CLI {

	/**
	 * Converts the Jetpack Portfolio entries to projects, in place (same IDs and URLs), or reverts the conversion.
	 *
	 * ## OPTIONS
	 *
	 * [--dry-run]
	 * : Only report what would change.
	 *
	 * [--revert]
	 * : Undo the last migration.
	 *
	 * [--solutions=<slugs>]
	 * : Comma-separated slugs of the entries that are custom solutions (their translations follow).
	 *
	 * [--meta-map=<pairs>]
	 * : Comma-separated `meta_key:field` pairs: existing meta copied into empty fields, e.g. `_subtitle:lead`.
	 *
	 * [--disable-jetpack-portfolio]
	 * : When Jetpack still registers its portfolio, turn its Portfolio module off.
	 *
	 * [--yes]
	 * : Do not ask for confirmation.
	 *
	 * ## EXAMPLES
	 *
	 *     wp projectarium migrate-jetpack --dry-run
	 *     wp projectarium migrate-jetpack --solutions=akkiapp,know --meta-map=_subtitle:lead
	 *     wp projectarium migrate-jetpack --revert
	 *
	 * @subcommand migrate-jetpack
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Options.
	 * @return void
	 */
	public function migrate_jetpack( $args, $assoc_args ) {
		$dry_run = (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', false );
		if ( \WP_CLI\Utils\get_flag_value( $assoc_args, 'revert', false ) ) {
			if ( ! $dry_run ) {
				\WP_CLI::confirm( 'Revert the Jetpack Portfolio migration?', $assoc_args );
			}
			$this->report( Jetpack::revert( $dry_run ) );
			return;
		}
		$map = array();
		foreach ( array_filter( array_map( 'trim', explode( ',', (string) \WP_CLI\Utils\get_flag_value( $assoc_args, 'meta-map', '' ) ) ) ) as $pair ) {
			$parts = array_map( 'trim', explode( ':', $pair, 2 ) );
			if ( 2 !== count( $parts ) || '' === $parts[0] || '' === $parts[1] ) {
				\WP_CLI::error( "Invalid --meta-map pair: {$pair}" );
			}
			$map[ $parts[0] ] = $parts[1];
		}
		$options = array(
			'dry_run'         => $dry_run,
			'solutions'       => array_filter( array_map( 'trim', explode( ',', (string) \WP_CLI\Utils\get_flag_value( $assoc_args, 'solutions', '' ) ) ) ),
			'meta_map'        => $map,
			'disable_jetpack' => (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'disable-jetpack-portfolio', false ),
		);
		if ( ! $dry_run ) {
			$check = Jetpack::migrate( array( 'dry_run' => true ) + $options );
			if ( ! $check['ok'] ) {
				$this->report( $check );
				return;
			}
			\WP_CLI::confirm( 'Migrate the Jetpack Portfolio entries? A database backup is recommended.', $assoc_args );
		}
		$this->report( Jetpack::migrate( $options ) );
	}

	/**
	 * Merges the buttons of the projects made before 1.3.0 (main button, second button) and their official links into
	 * the link buttons, or puts the lists back. It runs by itself once after the update: use it to check, to revert, or
	 * to run it again after a revert.
	 *
	 * ## OPTIONS
	 *
	 * [--dry-run]
	 * : Only report what would change.
	 *
	 * [--revert]
	 * : Put back the lists the projects had before the migration.
	 *
	 * [--yes]
	 * : Do not ask for confirmation.
	 *
	 * ## EXAMPLES
	 *
	 *     wp projectarium migrate-link-buttons --dry-run
	 *     wp projectarium migrate-link-buttons
	 *     wp projectarium migrate-link-buttons --revert
	 *
	 * @subcommand migrate-link-buttons
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Options.
	 * @return void
	 */
	public function migrate_link_buttons( $args, $assoc_args ) {
		$dry_run = (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', false );
		$revert  = (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'revert', false );
		if ( ! $dry_run ) {
			\WP_CLI::confirm( $revert ? 'Put back the lists of the projects?' : 'Merge the buttons and official links into the link buttons? A database backup is recommended.', $assoc_args );
		}
		$this->report( $revert ? Link_Buttons::revert( $dry_run ) : Link_Buttons::migrate( $dry_run ) );
	}

	/**
	 * Shows the portfolio settings and the state of the Jetpack migration.
	 *
	 * ## EXAMPLES
	 *
	 *     wp projectarium status
	 *
	 * @return void
	 */
	public function status() {
		$settings = Settings::all();
		$status   = Jetpack::status();
		$counts   = wp_count_posts( Content::POST_TYPE );
		\WP_CLI::line( sprintf( 'Projects: %d published, %d drafts.', $counts->publish, $counts->draft ) );
		\WP_CLI::line( sprintf( 'Index page: %s', $settings['index_page'] ? $settings['index_page'] . ' (' . get_permalink( $settings['index_page'] ) . ')' : '-' ) );
		\WP_CLI::line( sprintf( 'URL bases: %s, %s, %s', $settings['base'], $settings['type_base'], $settings['tag_base'] ) );
		\WP_CLI::line( sprintf( 'Jetpack Portfolio entries: %d', $status['total'] ) );
		\WP_CLI::line( sprintf( 'Jetpack migration: %s', $status['migrated'] ? gmdate( 'Y-m-d H:i', (int) $status['migrated']['time'] ) . ' UTC, ' . count( $status['migrated']['posts'] ) . ' entries' : 'not done' ) );
		$links = Link_Buttons::status();
		\WP_CLI::line( sprintf( 'Link buttons migration: %d project(s) done, %d pending, %d changed%s', count( $links['done'] ), count( $links['pending'] ), $links['record'] ? count( $links['record']['posts'] ) : 0, $links['record'] && ! empty( $links['record']['reverted'] ) ? ', reverted ' . gmdate( 'Y-m-d H:i', (int) $links['record']['reverted'] ) . ' UTC' : '' ) );
	}

	/**
	 * Lists the logos of a logo wall with their normalized size, or measures again the empty margins of every logo.
	 *
	 * ## OPTIONS
	 *
	 * [--measure]
	 * : Measure again the logos of all the clients and projects (and the main images of the projects).
	 *
	 * [--<field>=<value>]
	 * : Any argument of projectarium_logo_wall(), e.g. --source=clients --height=40 --missing=image.
	 *
	 * [--format=<format>]
	 * : table, csv, json or yaml.
	 * ---
	 * default: table
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp projectarium logo-wall
	 *     wp projectarium logo-wall --source=clients --height=40
	 *     wp projectarium logo-wall --measure
	 *
	 * @subcommand logo-wall
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Options.
	 * @return void
	 */
	public function logo_wall( $args, $assoc_args ) {
		if ( \WP_CLI\Utils\get_flag_value( $assoc_args, 'measure', false ) ) {
			list( $measured, $cut ) = Logo_Wall::measure_all();
			\WP_CLI::success( sprintf( '%d image(s) measured, %d with empty margins to cut.', $measured, $cut ) );
			return;
		}
		$format = (string) \WP_CLI\Utils\get_flag_value( $assoc_args, 'format', 'table' );
		unset( $assoc_args['format'] );
		$rows = array();
		foreach ( Logo_Wall::entries( $assoc_args ) as $entry ) {
			$rows[] = array(
				'kind'  => $entry['kind'],
				'id'    => $entry['id'],
				'name'  => $entry['name'],
				'image' => $entry['image'] . ( $entry['fallback'] ? ' (main image)' : '' ),
				'size'  => $entry['width'] . 'x' . $entry['height'],
				'cut'   => $entry['box'] ? implode( ' ', $entry['box'] ) : '-',
			);
		}
		if ( ! $rows ) {
			\WP_CLI::line( 'No logos: add a logo to the clients or projects, or try --missing=image.' );
			return;
		}
		\WP_CLI\Utils\format_items( $format, $rows, array( 'kind', 'id', 'name', 'image', 'size', 'cut' ) );
		unset( $args );
	}

	/**
	 * Prints the result of a migration or revert.
	 *
	 * @param array $result Result.
	 * @return void
	 */
	private function report( array $result ) {
		foreach ( $result['messages'] as $message ) {
			\WP_CLI::line( $message );
		}
		if ( ! $result['ok'] ) {
			\WP_CLI::error( isset( $result['error'] ) ? $result['error'] : 'Nothing was changed.' );
		}
		\WP_CLI::success( $result['dry_run'] ? 'Dry run complete.' : 'Done.' );
	}
}
