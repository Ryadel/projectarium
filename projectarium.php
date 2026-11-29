<?php
/**
 * Plugin Name:       Projectarium
 * Plugin URI:        https://github.com/Ryadel/projectarium
 * Description:       Portfolio data for your theme: own products and client work, with the fields, taxonomies and REST API a theme needs to present them.
 * Version:           1.0.0
 * Requires at least: 6.8
 * Requires PHP:      7.4
 * Author:            Ryadel
 * Author URI:        https://www.ryadel.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       projectarium
 * Domain Path:       /languages
 *
 * @package Projectarium
 */

/*
This program is free software; you can redistribute it and/or
modify it under the terms of the GNU General Public License
as published by the Free Software Foundation; either version 2
of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.
*/

defined( 'ABSPATH' ) || exit;

const PROJECTARIUM_VERSION = '1.0.0';
const PROJECTARIUM_FILE    = __FILE__;

spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'Ryadel\\Projectarium\\';
		if ( 0 === strpos( $class_name, $prefix ) ) {
			$file = __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
			if ( is_readable( $file ) ) {
				require $file;
			}
		}
	}
);

require __DIR__ . '/includes/functions.php';

Ryadel\Projectarium\Plugin::boot();

register_activation_hook( __FILE__, array( 'Ryadel\\Projectarium\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Ryadel\\Projectarium\\Plugin', 'deactivate' ) );
