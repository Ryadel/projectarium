<?php
/**
 * "Fork me on GitHub" ribbon of a project: a 149×149 corner image linking to its repository on github.com. The class
 * `github-fork-img` is the one of the classic ribbon snippets, so a theme that styles those styles this one too.
 * Without theme support the plugin prints it at the top of the page (wp_body_open) and its CSS puts it in the top
 * right corner; with theme support the theme prints it where it wants (projectarium_github_ribbon()).
 *
 * Copy this file to `projectarium/github-ribbon.php` in your theme to change it.
 *
 * Version: 1.3.0
 *
 * @package Projectarium
 *
 * @var array $args {
 *     @type array  $item  Normalized project (see projectarium_get_project()).
 *     @type string $url   Repository on github.com.
 *     @type string $image URL of the corner image (the plugin's images/fork-me-on-github.svg).
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="github-fork-img projectarium-github-ribbon"><a href="<?php echo esc_url( $args['url'] ); ?>" target="_blank" rel="noopener"><img src="<?php echo esc_url( $args['image'] ); ?>" width="149" height="149" alt="<?php esc_attr_e( 'Fork me on GitHub', 'projectarium' ); ?>"></a></div>
