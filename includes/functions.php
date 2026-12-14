<?php
/**
 * Public PHP API for themes.
 *
 * Every function returns plain data in the current language (with Polylang): strings are not escaped, the theme
 * escapes them when it prints them. Only published projects are returned.
 *
 * @package Projectarium
 */

defined( 'ABSPATH' ) || exit;

use Ryadel\Projectarium\Content;
use Ryadel\Projectarium\Index;
use Ryadel\Projectarium\Items;

/**
 * Projects matching some arguments, as normalized items.
 *
 * @param array $args {
 *     Optional.
 *
 *     @type string    $kind        product | solution | any. Default any.
 *     @type string    $status      active | legacy | any. Default active.
 *     @type bool|null $featured    Only featured (true) or not featured (false) projects. Default null (both).
 *     @type bool|null $open_source Only open source (true) or closed (false) projects. Default null (both).
 *     @type string    $type        Slug of a project type. Default ''.
 *     @type int[]     $include     Only these projects (any translation). Default empty.
 *     @type int[]     $exclude     Not these projects (any translation). Default empty.
 *     @type string    $orderby     release (release date, else publication date) | version (date of the latest
 *                                  version) | date (publication) | menu_order | title | include. Default release.
 *     @type string    $order       ASC | DESC. Default: newest first, menu order and title ascending.
 *     @type int       $number      Maximum number, -1 for all. Default -1.
 *     @type string    $lang        Language slug (Polylang). Default the current language.
 * }
 * @return array[] Items, see Items::build().
 */
function projectarium_get_projects( $args = array() ) {
	return Items::query( (array) $args );
}

/**
 * One project as a normalized item: published, or readable by the current user (previews).
 *
 * @param int|WP_Post|null $post Project; default the current post.
 * @return array|null Null when the post is not a readable project.
 */
function projectarium_get_project( $post = null ) {
	$post = get_post( $post );
	if ( ! $post || Content::POST_TYPE !== $post->post_type ) {
		return null;
	}
	if ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $post->ID ) ) {
		return null;
	}
	return Items::build( $post );
}

/**
 * Related projects of a project: the ones chosen in the editor, then the other projects of the same kind by relevance
 * (client, sector, types, technologies weighted by rarity, platforms; for the products: same type, then open source).
 * Projects with nothing in common are left out, so the list can be shorter than $number. Filters:
 * projectarium_related_weights, projectarium_related_fill, projectarium_related.
 *
 * @param int|WP_Post|null $post   Project; default the current post.
 * @param int              $number Maximum number, -1 for all.
 * @return array[]
 */
function projectarium_get_related( $post = null, $number = -1 ) {
	$post = get_post( $post );
	return $post ? Items::related( $post->ID, (int) $number ) : array();
}

/**
 * Project types used by the published projects of a kind, in order, with counts.
 *
 * @param string $kind product | solution | any.
 * @return array[] { id, slug, label, singular, url, order, count }.
 */
function projectarium_get_types( $kind = 'any' ) {
	return Items::types( (string) $kind );
}

/**
 * Clients with at least one published solution.
 *
 * @return array[] { id, slug, name, url, sector, description, logo: { id, alt }, count }.
 */
function projectarium_get_clients() {
	return Items::clients();
}

/**
 * URL of the portfolio index in the current language.
 *
 * @param string $kind product | solution (adds the tab parameter) | ''.
 * @return string
 */
function projectarium_index_url( $kind = '' ) {
	return Index::url( (string) $kind );
}

/**
 * Whether the current request shows the portfolio index.
 *
 * @return bool
 */
function projectarium_is_index() {
	return Index::is_index();
}

/**
 * Names and values of the index parameters in the current language.
 *
 * @return array{tab:string,solutions:string,type:string}
 */
function projectarium_query_vars() {
	return Index::query_vars();
}

/**
 * Filter requested in the URL of the index.
 *
 * @return array{kind:string,type:string} kind = product | solution, type = slug or ''.
 */
function projectarium_current_filter() {
	return Index::current_filter();
}

/**
 * Whether the active theme presents the portfolio itself (`add_theme_support( 'projectarium' )`): the plugin then
 * prints nothing on the front end.
 *
 * @return bool
 */
function projectarium_theme_supports() {
	return current_theme_supports( 'projectarium' );
}

/**
 * HTML of a Projectarium template: the copy in `projectarium/<name>.php` of the theme, else the plugin's.
 * Useful inside an overridden template, for example to print a card from the "projects" template.
 *
 * @param string $name Template name: details, projects, card, links, list, github-ribbon or logo-wall.
 * @param array  $args Arguments of the template (see the header of each file in the plugin's `templates/`).
 * @return string Escaped HTML, '' for an unknown name.
 */
function projectarium_get_template( $name, $args = array() ) {
	return \Ryadel\Projectarium\Templates::render( $name, (array) $args );
}

/**
 * HTML of the "Fork me on GitHub" ribbon of a project (template "github-ribbon"), for themes with portfolio support:
 * a 149×149 corner image with the class `github-fork-img`, to place in the top right corner of the project page.
 *
 * @param int|WP_Post|null $post Project; default the current post.
 * @return string Escaped HTML, '' when the project has no ribbon (off, or no repository on github.com).
 */
function projectarium_github_ribbon( $post = null ) {
	$item = projectarium_get_project( $post );
	return $item ? \Ryadel\Projectarium\Render::github_ribbon( $item ) : '';
}

/**
 * HTML of a logo wall: the logos of the clients and of the projects, sized to look alike (same area by default), in a
 * grid or in rows that scroll. A project or client appears when it has a logo and "Show in logo walls" is on (the
 * default). Also as the Logo Wall block and the `[projectarium_logo_wall]` shortcode (same arguments).
 *
 * @param array $args {
 *     Optional.
 *
 *     @type string|string[] $source          clients, solutions, products (a list, or comma separated), all or
 *                                            projects. Default all.
 *     @type string          $type            Only the projects of this project type (slug), and the clients of the
 *                                            solutions of this type. Default ''.
 *     @type string          $technology      The same for a technology (slug). Default ''.
 *     @type string          $status          active | legacy | any. Default any.
 *     @type int[]           $include         Only these projects (IDs, any translation); with include_clients, only
 *                                            what is chosen.
 *     @type int[]           $include_clients Only these clients (term IDs).
 *     @type string          $orderby         date (newest first; a client by its newest solution) | name |
 *                                            menu_order | random | include (the chosen clients, then the chosen
 *                                            projects, in their order). Default date.
 *     @type int             $number          Maximum number of logos; -1 for all. Default -1.
 *     @type string          $missing         A project without a logo: hide (not shown) | image (its main image,
 *                                            sized like a logo). Default hide.
 *     @type string          $mode            static (grid) | scroll. Default static.
 *     @type int             $columns         Logos per row in a grid, 2-12; narrow screens wrap. Default 6.
 *     @type int             $height          Height of a square logo (px), 16-240. Default 48.
 *     @type int             $normalize       0 (same height) to 100; 50 = same area. Default 50.
 *     @type int             $gap             Space between the logos (px). Default 32.
 *     @type int             $speed           Scrolling speed (px per second). Default 40.
 *     @type int             $rows            Scrolling rows, 1-3. Default 1.
 *     @type string          $direction       left | right | alternate (rows in turn). Default left.
 *     @type bool            $pause           Scrolling pauses under the mouse and on keyboard focus. Default true.
 *     @type string          $color           original | grey (colour on hover) | dark | light (one colour, for
 *                                            transparent logos). Default original.
 *     @type string          $link            auto (the project page, the client website) | none. Default auto.
 *     @type bool            $new_tab         Links in a new tab. Default false.
 *     @type bool            $caption         The name under each logo. Default false.
 *     @type string          $title           Heading above the logos. Default ''.
 *     @type bool            $inline          Static HTML with inline styles and absolute addresses, for other sites
 *                                            and newsletters (no scrolling, no hover). Default false.
 *     @type string|null     $lang            Language; null = current.
 * }
 * @return string Escaped HTML, '' when there is no logo.
 */
function projectarium_logo_wall( $args = array() ) {
	return \Ryadel\Projectarium\Logo_Wall::render( (array) $args );
}

/**
 * The logos of a logo wall, without HTML: for themes that print their own.
 *
 * @param array $args Arguments of projectarium_logo_wall() (the ones about the selection and the size).
 * @return array[] { kind: client|product|solution, id, name, url, external, image (attachment ID), fallback (the main
 *                 image of a project), date, width, height (normalized, px), box (the logo inside the image, in
 *                 fractions x, y, width, height; empty when the image has no margins to cut), ratio }.
 */
function projectarium_get_logo_wall( $args = array() ) {
	return \Ryadel\Projectarium\Logo_Wall::entries( (array) $args );
}
