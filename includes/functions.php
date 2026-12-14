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
 * @param string $name Template name: details, projects, card, links, list or github-ribbon.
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
