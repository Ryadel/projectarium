<?php
/**
 * Logo wall (Logo Wall block, [projectarium_logo_wall] shortcode, projectarium_logo_wall()): a grid, or rows that
 * scroll. In a scrolling row the logos are printed twice (the second copy, and the repeats of a short row, are hidden
 * from screen readers and from the keyboard); the CSS moves each copy by its own width.
 *
 * Copy this file to `projectarium/logo-wall.php` in your theme to change it.
 *
 * Version: 1.4.0
 *
 * @package Projectarium
 *
 * @var array $args {
 *     @type array[] $entries Logos { kind, id, name, url, image, fallback, width, height, box, ... }
 *                            (see Ryadel\Projectarium\Logo_Wall::entries()).
 *     @type array[] $rows    Scrolling rows { items: { entry, hidden }[], direction: left|right, duration (s) };
 *                            empty for a grid.
 *     @type array   $options Arguments of the wall (see projectarium_logo_wall()).
 * }
 */

use Ryadel\Projectarium\Logo_Wall;

defined( 'ABSPATH' ) || exit;

$projectarium_o     = $args['options'];
$projectarium_class = array(
	'projectarium-logo-wall',
	'projectarium-logo-wall--' . $projectarium_o['mode'],
	'projectarium-logo-wall--' . $projectarium_o['color'],
);
if ( $projectarium_o['caption'] ) {
	$projectarium_class[] = 'projectarium-logo-wall--captions';
}
if ( 'scroll' === $projectarium_o['mode'] && $projectarium_o['pause'] ) {
	$projectarium_class[] = 'projectarium-logo-wall--pause';
}
$projectarium_style = sprintf(
	'--projectarium-lw-columns:%d;--projectarium-lw-height:%dpx;--projectarium-lw-gap:%dpx',
	$projectarium_o['columns'],
	$projectarium_o['height'],
	$projectarium_o['gap']
);

/**
 * One logo, with its link and caption.
 *
 * @param array $entry  Logo.
 * @param array $o      Options.
 * @param bool  $hidden A repeated copy: not reachable with the keyboard.
 */
$projectarium_logo = static function ( array $entry, array $o, $hidden = false ) {
	$inner = Logo_Wall::logo_html( $entry, $o, $hidden );
	if ( $o['caption'] ) {
		$inner .= '<span class="projectarium-logo-wall__caption">' . esc_html( $entry['name'] ) . '</span>';
	}
	$url = Logo_Wall::link( $entry, $o );
	if ( '' !== $url ) {
		$inner = '<a class="projectarium-logo-wall__link" href="' . esc_url( $url ) . '"' . ( $o['new_tab'] ? ' target="_blank" rel="noopener"' : '' ) . ( $hidden ? ' tabindex="-1"' : '' ) . '>' . $inner . '</a>';
	}
	return '<li class="projectarium-logo-wall__item projectarium-logo-wall__item--' . esc_attr( $entry['kind'] ) . '">' . $inner . '</li>';
};
?>
<div class="<?php echo esc_attr( implode( ' ', $projectarium_class ) ); ?>" style="<?php echo esc_attr( $projectarium_style ); ?>">
	<?php if ( '' !== $projectarium_o['title'] ) : ?>
		<h2 class="projectarium-logo-wall__title"><?php echo esc_html( $projectarium_o['title'] ); ?></h2>
	<?php endif; ?>
	<?php if ( ! $args['rows'] ) : ?>
		<ul class="projectarium-logo-wall__items" role="list">
			<?php
			foreach ( $args['entries'] as $projectarium_entry ) {
				echo $projectarium_logo( $projectarium_entry, $projectarium_o ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			}
			?>
		</ul>
	<?php else : ?>
		<?php foreach ( $args['rows'] as $projectarium_row ) : ?>
			<div class="projectarium-logo-wall__row projectarium-logo-wall__row--<?php echo esc_attr( $projectarium_row['direction'] ); ?>" style="--projectarium-lw-duration:<?php echo esc_attr( (string) $projectarium_row['duration'] ); ?>s">
				<?php foreach ( array( false, true ) as $projectarium_copy ) : ?>
					<ul class="projectarium-logo-wall__track" role="list"<?php echo $projectarium_copy ? ' aria-hidden="true"' : ''; ?>>
						<?php
						foreach ( $projectarium_row['items'] as $projectarium_item ) {
							$projectarium_hidden = $projectarium_copy || $projectarium_item['hidden'];
							$projectarium_html   = $projectarium_logo( $projectarium_item['entry'], $projectarium_o, $projectarium_hidden );
							if ( ! $projectarium_copy && $projectarium_item['hidden'] ) {
								$projectarium_html = str_replace( '<li class="', '<li aria-hidden="true" class="projectarium-logo-wall__item--repeat ', $projectarium_html );
							}
							echo $projectarium_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
						}
						?>
					</ul>
				<?php endforeach; ?>
			</div>
		<?php endforeach; ?>
	<?php endif; ?>
</div>
