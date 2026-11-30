<?php
/**
 * A list field of a project (Project List block): platforms, technologies, types, clients or what was done.
 *
 * Copy this file to `projectarium/list.php` in your theme to change it.
 *
 * Version: 1.1.0
 *
 * @package Projectarium
 *
 * @var array $args {
 *     @type array    $item   Normalized project (see projectarium_get_project()).
 *     @type string   $field  platforms, technologies, types, clients or deliverables.
 *     @type string[] $values Values, not empty.
 *     @type string   $layout list or inline.
 * }
 */

defined( 'ABSPATH' ) || exit;

$projectarium_class = 'projectarium-list projectarium-list--' . $args['field'];
if ( 'inline' === $args['layout'] ) : ?>
	<p class="<?php echo esc_attr( $projectarium_class . ' projectarium-list--inline' ); ?>"><?php echo esc_html( implode( ', ', $args['values'] ) ); ?></p>
	<?php
	return;
endif;
?>
<ul class="<?php echo esc_attr( $projectarium_class ); ?>">
	<?php foreach ( $args['values'] as $projectarium_value ) : ?>
		<li><?php echo esc_html( $projectarium_value ); ?></li>
	<?php endforeach; ?>
</ul>
