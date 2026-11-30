<?php
/**
 * List of projects (Projects block). Each project is printed with the "card" template.
 *
 * Copy this file to `projectarium/projects.php` in your theme to change it.
 *
 * Version: 1.1.0
 *
 * @package Projectarium
 *
 * @var array $args {
 *     @type array[] $items   Normalized projects (see projectarium_get_project()).
 *     @type array   $options { layout: grid|list, columns: 2-4, show_image: bool }.
 * }
 */

defined( 'ABSPATH' ) || exit;

if ( ! $args['items'] ) : ?>
	<p class="projectarium-projects__empty"><?php esc_html_e( 'No projects yet.', 'projectarium' ); ?></p>
	<?php
	return;
endif;
?>
<div class="projectarium-projects projectarium-projects--<?php echo esc_attr( $args['options']['layout'] ); ?> projectarium-projects--columns-<?php echo (int) $args['options']['columns']; ?>">
	<?php
	foreach ( $args['items'] as $projectarium_item ) {
		// The card template escapes its output.
		echo projectarium_get_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			'card',
			array(
				'item'    => $projectarium_item,
				'options' => $args['options'],
			)
		);
	}
	?>
</div>
