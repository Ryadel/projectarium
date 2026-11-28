<?php
/**
 * Plugin settings.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium;

defined( 'ABSPATH' ) || exit;

/**
 * Reads and writes the `projectarium_settings` option.
 */
final class Settings {

	/** Option name. */
	const OPTION = 'projectarium_settings';

	/** Option set when the rewrite rules must be rebuilt on the next request. */
	const FLUSH_OPTION = 'projectarium_flush_rewrite';

	/**
	 * Default values.
	 *
	 * @return array{index_page:int,base:string,type_base:string,tag_base:string,delete_data:bool}
	 */
	public static function defaults() {
		return array(
			'index_page'  => 0,
			'base'        => 'projects',
			// Not Jetpack's project-type / project-tag: both plugins may be active until the migration.
			'type_base'   => 'project-types',
			'tag_base'    => 'project-technologies',
			'delete_data' => false,
		);
	}

	/**
	 * Every setting, with the defaults for the missing ones.
	 *
	 * @return array{index_page:int,base:string,type_base:string,tag_base:string,delete_data:bool}
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		return self::sanitize( is_array( $saved ) ? array_merge( self::defaults(), $saved ) : self::defaults() );
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting name.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Saves some settings, keeping the others. Schedules a rewrite flush when a URL base changes.
	 *
	 * @param array $values Settings to change.
	 * @return array The saved settings.
	 */
	public static function update( array $values ) {
		$old = self::all();
		$new = self::sanitize( array_merge( $old, $values ) );
		update_option( self::OPTION, $new );
		foreach ( array( 'base', 'type_base', 'tag_base' ) as $key ) {
			if ( $old[ $key ] !== $new[ $key ] ) {
				update_option( self::FLUSH_OPTION, 1 );
			}
		}
		return $new;
	}

	/**
	 * Cleans a set of settings; bases fall back to their default when empty.
	 *
	 * @param array $values Raw values.
	 * @return array{index_page:int,base:string,type_base:string,tag_base:string,delete_data:bool}
	 */
	public static function sanitize( $values ) {
		$defaults = self::defaults();
		$values   = is_array( $values ) ? $values : array();
		$clean    = array(
			'index_page'  => isset( $values['index_page'] ) ? absint( $values['index_page'] ) : 0,
			'delete_data' => ! empty( $values['delete_data'] ),
		);
		foreach ( array( 'base', 'type_base', 'tag_base' ) as $key ) {
			$base          = isset( $values[ $key ] ) ? self::sanitize_base( $values[ $key ] ) : '';
			$clean[ $key ] = '' !== $base ? $base : $defaults[ $key ];
		}
		return $clean;
	}

	/**
	 * A URL base: lowercase path segments made of letters, digits and dashes, without leading or trailing slashes.
	 *
	 * @param mixed $base Raw value.
	 * @return string
	 */
	public static function sanitize_base( $base ) {
		$parts = array_filter( array_map( 'sanitize_title', explode( '/', (string) $base ) ) );
		return implode( '/', $parts );
	}
}
