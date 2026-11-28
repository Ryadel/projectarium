<?php
/**
 * Content type and taxonomies.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the `projectarium` post type and its taxonomies.
 */
final class Content {

	/** Post type of the projects. */
	const POST_TYPE = 'projectarium';

	/** Project types ("Desktop", "Web"...), hierarchical. */
	const TYPE = 'projectarium_type';

	/** Technologies ("Electron", ".NET"...). */
	const TAG = 'projectarium_tag';

	/** Clients of the custom solutions, without public pages. */
	const CLIENT = 'projectarium_client';

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 99 );
	}

	/**
	 * The taxonomies of the plugin.
	 *
	 * @return string[]
	 */
	public static function taxonomies() {
		return array( self::TYPE, self::TAG, self::CLIENT );
	}

	/**
	 * Registers the post type and the taxonomies, with the URL bases of the settings.
	 *
	 * @return void
	 */
	public static function register() {
		$settings = Settings::all();

		register_post_type(
			self::POST_TYPE,
			/**
			 * Filters the arguments of the projects post type.
			 *
			 * @param array $args Arguments for register_post_type().
			 */
			apply_filters(
				'projectarium_post_type_args',
				array(
					'labels'        => array(
						'name'                     => _x( 'Projects', 'post type general name', 'projectarium' ),
						'singular_name'            => _x( 'Project', 'post type singular name', 'projectarium' ),
						'add_new'                  => _x( 'Add New', 'project', 'projectarium' ),
						'add_new_item'             => __( 'Add New Project', 'projectarium' ),
						'edit_item'                => __( 'Edit Project', 'projectarium' ),
						'new_item'                 => __( 'New Project', 'projectarium' ),
						'view_item'                => __( 'View Project', 'projectarium' ),
						'view_items'               => __( 'View Projects', 'projectarium' ),
						'search_items'             => __( 'Search Projects', 'projectarium' ),
						'not_found'                => __( 'No projects found.', 'projectarium' ),
						'not_found_in_trash'       => __( 'No projects found in Trash.', 'projectarium' ),
						'all_items'                => __( 'All Projects', 'projectarium' ),
						'archives'                 => __( 'Project Archives', 'projectarium' ),
						'attributes'               => __( 'Project Attributes', 'projectarium' ),
						'insert_into_item'         => __( 'Insert into project', 'projectarium' ),
						'uploaded_to_this_item'    => __( 'Uploaded to this project', 'projectarium' ),
						'filter_items_list'        => __( 'Filter projects list', 'projectarium' ),
						'items_list_navigation'    => __( 'Projects list navigation', 'projectarium' ),
						'items_list'               => __( 'Projects list', 'projectarium' ),
						'item_published'           => __( 'Project published.', 'projectarium' ),
						'item_published_privately' => __( 'Project published privately.', 'projectarium' ),
						'item_reverted_to_draft'   => __( 'Project reverted to draft.', 'projectarium' ),
						'item_scheduled'           => __( 'Project scheduled.', 'projectarium' ),
						'item_updated'             => __( 'Project updated.', 'projectarium' ),
						'item_link'                => __( 'Project Link', 'projectarium' ),
						'menu_name'                => _x( 'Projects', 'admin menu', 'projectarium' ),
					),
					'public'        => true,
					'show_in_rest'  => true,
					'rest_base'     => 'projects',
					'menu_icon'     => 'dashicons-portfolio',
					'menu_position' => 21,
					'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes', 'custom-fields', 'author', 'comments' ),
					'taxonomies'    => self::taxonomies(),
					'has_archive'   => $settings['base'],
					'rewrite'       => array(
						'slug'       => $settings['base'],
						'with_front' => false,
					),
				)
			)
		);

		register_taxonomy(
			self::TYPE,
			self::POST_TYPE,
			/**
			 * Filters the arguments of the project types taxonomy.
			 *
			 * @param array $args Arguments for register_taxonomy().
			 */
			apply_filters(
				'projectarium_type_taxonomy_args',
				array(
					'labels'            => array(
						'name'          => _x( 'Project Types', 'taxonomy general name', 'projectarium' ),
						'singular_name' => _x( 'Project Type', 'taxonomy singular name', 'projectarium' ),
						'search_items'  => __( 'Search Project Types', 'projectarium' ),
						'all_items'     => __( 'All Project Types', 'projectarium' ),
						'parent_item'   => __( 'Parent Project Type', 'projectarium' ),
						'edit_item'     => __( 'Edit Project Type', 'projectarium' ),
						'view_item'     => __( 'View Project Type', 'projectarium' ),
						'update_item'   => __( 'Update Project Type', 'projectarium' ),
						'add_new_item'  => __( 'Add New Project Type', 'projectarium' ),
						'new_item_name' => __( 'New Project Type Name', 'projectarium' ),
						'not_found'     => __( 'No project types found.', 'projectarium' ),
						'menu_name'     => _x( 'Types', 'admin menu', 'projectarium' ),
					),
					'hierarchical'      => true,
					'public'            => true,
					'show_in_rest'      => true,
					'rest_base'         => 'project-types',
					'show_admin_column' => true,
					'rewrite'           => array(
						'slug'       => $settings['type_base'],
						'with_front' => false,
					),
				)
			)
		);

		register_taxonomy(
			self::TAG,
			self::POST_TYPE,
			/**
			 * Filters the arguments of the technologies taxonomy.
			 *
			 * @param array $args Arguments for register_taxonomy().
			 */
			apply_filters(
				'projectarium_tag_taxonomy_args',
				array(
					'labels'            => array(
						'name'                       => _x( 'Technologies', 'taxonomy general name', 'projectarium' ),
						'singular_name'              => _x( 'Technology', 'taxonomy singular name', 'projectarium' ),
						'search_items'               => __( 'Search Technologies', 'projectarium' ),
						'popular_items'              => __( 'Popular Technologies', 'projectarium' ),
						'all_items'                  => __( 'All Technologies', 'projectarium' ),
						'edit_item'                  => __( 'Edit Technology', 'projectarium' ),
						'view_item'                  => __( 'View Technology', 'projectarium' ),
						'update_item'                => __( 'Update Technology', 'projectarium' ),
						'add_new_item'               => __( 'Add New Technology', 'projectarium' ),
						'new_item_name'              => __( 'New Technology Name', 'projectarium' ),
						'separate_items_with_commas' => __( 'Separate technologies with commas', 'projectarium' ),
						'add_or_remove_items'        => __( 'Add or remove technologies', 'projectarium' ),
						'choose_from_most_used'      => __( 'Choose from the most used technologies', 'projectarium' ),
						'not_found'                  => __( 'No technologies found.', 'projectarium' ),
						'menu_name'                  => _x( 'Technologies', 'admin menu', 'projectarium' ),
					),
					'hierarchical'      => false,
					'public'            => true,
					'show_in_rest'      => true,
					'rest_base'         => 'project-technologies',
					'show_admin_column' => true,
					'rewrite'           => array(
						'slug'       => $settings['tag_base'],
						'with_front' => false,
					),
				)
			)
		);

		register_taxonomy(
			self::CLIENT,
			self::POST_TYPE,
			/**
			 * Filters the arguments of the clients taxonomy.
			 *
			 * @param array $args Arguments for register_taxonomy().
			 */
			apply_filters(
				'projectarium_client_taxonomy_args',
				array(
					'labels'             => array(
						'name'                       => _x( 'Clients', 'taxonomy general name', 'projectarium' ),
						'singular_name'              => _x( 'Client', 'taxonomy singular name', 'projectarium' ),
						'search_items'               => __( 'Search Clients', 'projectarium' ),
						'popular_items'              => __( 'Frequent Clients', 'projectarium' ),
						'all_items'                  => __( 'All Clients', 'projectarium' ),
						'edit_item'                  => __( 'Edit Client', 'projectarium' ),
						'update_item'                => __( 'Update Client', 'projectarium' ),
						'add_new_item'               => __( 'Add New Client', 'projectarium' ),
						'new_item_name'              => __( 'New Client Name', 'projectarium' ),
						'separate_items_with_commas' => __( 'Separate clients with commas', 'projectarium' ),
						'add_or_remove_items'        => __( 'Add or remove clients', 'projectarium' ),
						'choose_from_most_used'      => __( 'Choose from the most frequent clients', 'projectarium' ),
						'not_found'                  => __( 'No clients found.', 'projectarium' ),
						'menu_name'                  => _x( 'Clients', 'admin menu', 'projectarium' ),
					),
					'hierarchical'       => false,
					'public'             => false,
					'publicly_queryable' => false,
					'show_ui'            => true,
					'show_in_nav_menus'  => false,
					'show_tagcloud'      => false,
					'show_in_rest'       => true,
					'rest_base'          => 'project-clients',
					'show_admin_column'  => true,
					'rewrite'            => false,
				)
			)
		);
	}

	/**
	 * Rebuilds the rewrite rules once after a URL base changed.
	 *
	 * @return void
	 */
	public static function maybe_flush() {
		if ( get_option( Settings::FLUSH_OPTION ) ) {
			delete_option( Settings::FLUSH_OPTION );
			flush_rewrite_rules();
		}
	}
}
