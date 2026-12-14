<?php
/**
 * Normalized project items for themes.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium;

defined( 'ABSPATH' ) || exit;

/**
 * Builds, queries and caches the normalized items behind the public PHP API (includes/functions.php).
 *
 * A portfolio holds tens of projects, not thousands: the published projects of a language are read once per request,
 * normalized, and filtered and sorted in PHP. With Polylang every project appears in its own language only, like any
 * translated content: a project without a translation is not shown in the other languages, unless the
 * projectarium_language_fallback filter turns the fallback on (default language first, then any).
 */
final class Items {

	/**
	 * Weights of the relevance of the related projects, per kind of the project (filter projectarium_related_weights):
	 * - client: per client in common;
	 * - sector: the clients share a sector (same text, any case);
	 * - type: per project type in common; type_any: once, when at least one type is in common;
	 * - technology: per technology in common, times its rarity among the projects of the kind (1 for a technology
	 *   only these two use, down to about 0.3 for one that every project uses);
	 * - platform: per platform in common (same text, any case);
	 * - open_source: both open source, counted only when nothing else is in common;
	 * - legacy: multiplies the score of a legacy project (0 = never suggested).
	 * The products keep the order of 1.3 (same type first, then the other open source ones, active only).
	 */
	const RELATED_WEIGHTS = array(
		'solution' => array(
			'client'      => 6,
			'sector'      => 3,
			'type'        => 4,
			'type_any'    => 0,
			'technology'  => 2,
			'platform'    => 1,
			'open_source' => 0,
			'legacy'      => 1,
		),
		'product'  => array(
			'client'      => 0,
			'sector'      => 0,
			'type'        => 0,
			'type_any'    => 2,
			'technology'  => 0,
			'platform'    => 0,
			'open_source' => 1,
			'legacy'      => 0,
		),
	);

	/**
	 * Normalized items per language, newest first.
	 *
	 * @var array<string,array[]>
	 */
	private static $cache = array();

	/**
	 * Related projects computed in this request, per project, language and number.
	 *
	 * @var array<string,array[]>
	 */
	private static $related = array();

	/**
	 * Adds the hooks that empty the cache.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'save_post_' . Content::POST_TYPE, array( __CLASS__, 'flush' ) );
		add_action( 'deleted_post', array( __CLASS__, 'flush' ) );
		add_action( 'edited_term', array( __CLASS__, 'flush' ) );
		add_action( 'pll_language_defined', array( __CLASS__, 'flush' ) );
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'flush_meta' ), 10, 3 );
		}
	}

	/**
	 * Empties the cache when a meta of a project changes outside a save (e.g. update_post_meta() of the related ones).
	 *
	 * @param int|int[] $meta_id   Meta ID(s).
	 * @param int       $object_id Post ID.
	 * @param string    $meta_key  Meta key.
	 * @return void
	 */
	public static function flush_meta( $meta_id, $object_id, $meta_key ) {
		if ( 0 === strpos( (string) $meta_key, 'projectarium_' ) && Content::POST_TYPE === get_post_type( (int) $object_id ) ) {
			self::flush();
		}
	}

	/**
	 * Empties the cache of the request.
	 *
	 * @return void
	 */
	public static function flush() {
		self::$cache   = array();
		self::$related = array();
	}

	/**
	 * Items matching the arguments.
	 *
	 * @param array $args See projectarium_get_projects().
	 * @return array[]
	 */
	public static function query( array $args = array() ) {
		$args  = wp_parse_args(
			$args,
			array(
				'kind'        => 'any',
				'status'      => 'active',
				'featured'    => null,
				'open_source' => null,
				'type'        => '',
				'include'     => array(),
				'exclude'     => array(), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- filtered in PHP by query(), not a WP_Query argument.
				'orderby'     => 'release',
				'order'       => '',
				'number'      => -1,
				'lang'        => null,
			)
		);
		$items = self::all( $args['lang'] );

		$include = array_map( 'intval', (array) $args['include'] );
		$exclude = array_map( 'intval', (array) $args['exclude'] );
		$items   = array_filter(
			$items,
			static function ( array $item ) use ( $args, $include, $exclude ) {
				if ( 'any' !== $args['kind'] && $item['kind'] !== $args['kind'] ) {
					return false;
				}
				if ( 'any' !== $args['status'] && $item['status'] !== $args['status'] ) {
					return false;
				}
				if ( null !== $args['featured'] && (bool) $args['featured'] !== $item['featured'] ) {
					return false;
				}
				if ( null !== $args['open_source'] && (bool) $args['open_source'] !== $item['open_source'] ) {
					return false;
				}
				if ( '' !== (string) $args['type'] && ! in_array( (string) $args['type'], wp_list_pluck( $item['types'], 'slug' ), true ) ) {
					return false;
				}
				if ( $include && ! array_intersect( $include, $item['translations'] ) ) {
					return false;
				}
				return ! array_intersect( $exclude, $item['translations'] );
			}
		);
		$items   = self::sort( array_values( $items ), (string) $args['orderby'], (string) $args['order'] );
		if ( $include && 'include' === $args['orderby'] ) {
			$items = self::sort_by_ids( $items, $include );
		}
		$number = (int) $args['number'];
		return $number >= 0 ? array_slice( $items, 0, $number ) : $items;
	}

	/**
	 * Every published project of a language, normalized, newest first.
	 *
	 * @param string|null $lang Language slug; null = current language.
	 * @return array[]
	 */
	public static function all( $lang = null ) {
		$lang = null === $lang ? Polylang::current_language() : (string) $lang;
		if ( isset( self::$cache[ $lang ] ) ) {
			return self::$cache[ $lang ];
		}
		$query = array(
			'post_type'        => Content::POST_TYPE,
			'post_status'      => 'publish',
			'posts_per_page'   => -1,
			'orderby'          => 'date',
			'order'            => 'DESC',
			'no_found_rows'    => true,
			'suppress_filters' => false,
		);
		if ( Polylang::active() ) {
			$query['lang'] = ''; // Every language: one translation per project is picked below.
		}
		$items = array();
		foreach ( self::pick_translations( get_posts( $query ), $lang ) as $post ) {
			$items[] = self::build( $post, $lang );
		}
		self::$cache[ $lang ] = $items;
		return $items;
	}

	/**
	 * One post per translation group: the one in the language; with the fallback on, else the one in the default
	 * language, else the first. Posts without a language are kept in every language.
	 *
	 * @param \WP_Post[] $posts Posts, any language.
	 * @param string     $lang  Wanted language.
	 * @return \WP_Post[]
	 */
	private static function pick_translations( array $posts, $lang ) {
		if ( ! Polylang::active() || '' === $lang ) {
			return $posts;
		}
		$default = (string) pll_default_language();
		$groups  = array();
		foreach ( $posts as $post ) {
			$translations = array_map( 'intval', (array) pll_get_post_translations( $post->ID ) );
			$group        = $translations ? min( $translations ) : $post->ID;
			$post_lang    = (string) pll_get_post_language( $post->ID );

			$groups[ $group ][ '' !== $post_lang ? $post_lang : '_' . $post->ID ] = $post;
		}
		/**
		 * Filters whether a project without a translation in the requested language is shown in another language.
		 *
		 * @param bool   $fallback False by default: a project is shown only in its own languages.
		 * @param string $lang     Requested language.
		 */
		$fallback = (bool) apply_filters( 'projectarium_language_fallback', false, $lang );
		$picked   = array();
		foreach ( $groups as $group ) {
			if ( isset( $group[ $lang ] ) ) {
				$picked[] = $group[ $lang ];
			} elseif ( $fallback ) {
				$picked[] = isset( $group[ $default ] ) ? $group[ $default ] : reset( $group );
			} else {
				foreach ( $group as $key => $post ) {
					if ( '_' === substr( (string) $key, 0, 1 ) ) {
						$picked[] = $post;
					}
				}
			}
		}
		return $picked;
	}

	/**
	 * Sorts items.
	 *
	 * @param array[] $items   Items.
	 * @param string  $orderby release | version | date | menu_order | title | include.
	 * @param string  $order   ASC | DESC; '' = the natural order of the key (newest first, menu order and title ASC).
	 * @return array[]
	 */
	private static function sort( array $items, $orderby, $order ) {
		$asc = in_array( $orderby, array( 'menu_order', 'title' ), true );
		if ( '' !== $order ) {
			$asc = 'ASC' === strtoupper( $order );
		}
		usort(
			$items,
			static function ( array $a, array $b ) use ( $orderby, $asc ) {
				switch ( $orderby ) {
					case 'version':
						$cmp = strcmp( self::pad_date( $a['version_date'] ? $a['version_date'] : $a['date'] ), self::pad_date( $b['version_date'] ? $b['version_date'] : $b['date'] ) );
						break;
					case 'menu_order':
						$cmp = $a['menu_order'] <=> $b['menu_order'];
						break;
					case 'title':
						$cmp = strcasecmp( $a['title'], $b['title'] );
						break;
					case 'date':
						$cmp = strcmp( $a['published'], $b['published'] );
						break;
					default:
						$cmp = strcmp( $a['date'], $b['date'] );
				}
				if ( 0 === $cmp ) {
					$cmp = strcmp( $a['published'], $b['published'] );
				}
				return $asc ? $cmp : -$cmp;
			}
		);
		return $items;
	}

	/**
	 * Items in the order of a list of IDs (any translation of the project counts).
	 *
	 * @param array[] $items Items.
	 * @param int[]   $ids   Wanted order.
	 * @return array[]
	 */
	private static function sort_by_ids( array $items, array $ids ) {
		$position = array_flip( $ids );
		$rank     = static function ( array $item ) use ( $position ) {
			foreach ( $item['translations'] as $id ) {
				if ( isset( $position[ $id ] ) ) {
					return $position[ $id ];
				}
			}
			return PHP_INT_MAX;
		};
		usort(
			$items,
			static function ( array $a, array $b ) use ( $rank ) {
				return $rank( $a ) <=> $rank( $b );
			}
		);
		return $items;
	}

	/**
	 * A partial date (`Y`, `Y-m`, `Y-m-d`) completed to `Y-m-d`, for comparisons.
	 *
	 * @param string $date Partial date.
	 * @return string
	 */
	private static function pad_date( $date ) {
		$date = (string) $date;
		return '' === $date ? '' : substr( $date . '-01-01', 0, 10 );
	}

	/**
	 * The item of one project.
	 *
	 * @param \WP_Post    $post Project.
	 * @param string|null $lang Language of the terms and of the related IDs; null = the project's own language.
	 * @return array
	 */
	public static function build( \WP_Post $post, $lang = null ) {
		$id   = (int) $post->ID;
		$lang = null === $lang ? Polylang::post_language( $id ) : (string) $lang;
		$f    = static function ( $name ) use ( $id ) {
			return Fields::get( $id, $name );
		};

		$excerpt = '' !== trim( $post->post_excerpt ) ? trim( wp_strip_all_tags( $post->post_excerpt ) ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( $post->post_content ) ) ), 30, '…' );
		$release = (string) $f( 'release_date' );
		$date    = '' !== $release ? self::pad_date( $release ) : (string) get_the_date( 'Y-m-d', $post );
		$types   = self::terms( $id, Content::TYPE, $lang );
		$primary = null;
		$wanted  = (int) Polylang::translate_value( (int) $f( 'primary_type' ), array( 'ids' => 'term' ), $lang );
		foreach ( $types as $type ) {
			if ( $type['id'] === $wanted ) {
				$primary = $type;
			}
		}
		if ( null === $primary && $types ) {
			$primary = $types[0];
		}
		$clients    = self::terms( $id, Content::CLIENT, $lang );
		$repository = (string) $f( 'repository_url' );
		$label      = (string) $f( 'label' );
		$short      = (string) $f( 'short_text' );
		$lead       = (string) $f( 'lead' );
		$permalink  = (string) get_permalink( $post );
		$external   = (string) $f( 'external_url' );
		$quote      = (array) $f( 'quote' );
		$trial      = (array) $f( 'trial' );

		// The link buttons, in order (the first is the main one); a button without a label shows the host of its URL.
		$buttons = array();
		foreach ( (array) $f( 'links' ) as $link ) {
			if ( '' === $link['url'] ) {
				continue;
			}
			$host      = (string) wp_parse_url( $link['url'], PHP_URL_HOST );
			$buttons[] = array(
				'label'   => '' !== $link['label'] ? $link['label'] : ( '' !== $host ? $host : $link['url'] ),
				'url'     => $link['url'],
				'new_tab' => (bool) $link['new_tab'],
				'type'    => $link['type'],
			);
		}

		$item = array(
			'id'             => $id,
			'slug'           => $post->post_name,
			'key'            => self::group_key( $post ),
			'language'       => Polylang::post_language( $id ),
			'translations'   => self::translation_ids( $id ),
			'kind'           => (string) $f( 'kind' ),
			'status'         => (string) $f( 'status' ),
			'title'          => get_the_title( $post ),
			'url'            => '' !== $external ? $external : $permalink,
			'permalink'      => $permalink,
			'external_url'   => $external,
			'excerpt'        => $excerpt,
			'text'           => '' !== $short ? $short : $excerpt,
			'short_text'     => $short,
			'lead'           => '' !== $lead ? $lead : $excerpt,
			'label'          => $label,
			'tag'            => '' !== $label ? $label : ( $primary ? $primary['singular'] : '' ),
			'type'           => $primary,
			'types'          => $types,
			'technologies'   => self::terms( $id, Content::TAG, $lang ),
			'client'         => $clients ? $clients[0] : null,
			'clients'        => $clients,
			'image'          => self::image( (int) get_post_thumbnail_id( $post ) ),
			'image_wide'     => self::image( (int) $f( 'image_wide' ) ),
			'logo'           => self::image( (int) $f( 'logo' ) ),
			'logo_wall'      => (bool) $f( 'logo_wall' ),
			'media'          => (string) $f( 'media' ),
			'background'     => (string) $f( 'background' ),
			'position'       => (string) $f( 'position' ),
			'wide'           => 'wide' === $f( 'card_size' ),
			'featured'       => (bool) $f( 'featured' ),
			'menu_order'     => (int) $post->menu_order,
			'date'           => $date,
			'year'           => substr( $date, 0, 4 ),
			'release_date'   => $release,
			'first_release'  => '' !== $release ? $release : (string) get_the_date( 'Y-m', $post ),
			'published'      => (string) $post->post_date,
			'modified'       => (string) $post->post_modified,
			'platforms'      => (array) $f( 'platforms' ),
			'version'        => (string) $f( 'version' ),
			'version_date'   => (string) $f( 'version_date' ),
			'version_url'    => (string) $f( 'version_url' ),
			'usage'          => (string) $f( 'usage' ),
			'license'        => (string) $f( 'license' ),
			'languages'      => (string) $f( 'languages' ),
			'open_source'    => (bool) $f( 'open_source' ) || '' !== $repository,
			'repository_url' => $repository,
			'website_url'    => (string) $f( 'website_url' ),
			'trial'          => '' !== $trial['url'] ? $trial : null,
			'buttons'        => $buttons,
			// Before 1.3.0: up to two buttons (`cta`) and the official links (`links`). Both kept for the themes that
			// read them: `cta` holds every link button, `links` is empty.
			'cta'            => $buttons,
			'links'          => array(),
			'github_ribbon'  => $f( 'github_ribbon' ) && Fields::is_github_url( $repository ) ? $repository : '',
			'deliverables'   => (array) $f( 'deliverables' ),
			'quote'          => '' !== $quote['text'] ? $quote : null,
			'related'        => self::translate_ids( (array) $f( 'related' ), $lang, Content::POST_TYPE ),
			'related_posts'  => self::translate_ids( (array) $f( 'related_posts' ), $lang, '' ),
		);

		/**
		 * Filters a normalized project item.
		 *
		 * @param array    $item Item.
		 * @param \WP_Post $post Project.
		 * @param string   $lang Language of the item ('' without Polylang).
		 */
		return apply_filters( 'projectarium_item', $item, $post, $lang );
	}

	/**
	 * Slug that names a project in every language: the slug of its translation in the default language, else its own.
	 * Useful for HTML anchors and keys that must not change with the language.
	 *
	 * @param \WP_Post $post Project.
	 * @return string
	 */
	private static function group_key( \WP_Post $post ) {
		if ( Polylang::active() ) {
			$default = (int) pll_get_post( $post->ID, (string) pll_default_language() );
			if ( $default && $default !== (int) $post->ID ) {
				return (string) get_post_field( 'post_name', $default, 'raw' );
			}
		}
		return $post->post_name;
	}

	/**
	 * IDs of every translation of a project, the project included.
	 *
	 * @param int $id Project ID.
	 * @return int[]
	 */
	private static function translation_ids( $id ) {
		$ids = Polylang::active() ? array_map( 'intval', array_values( (array) pll_get_post_translations( $id ) ) ) : array();
		return $ids ? $ids : array( (int) $id );
	}

	/**
	 * Published post IDs in a language: translated when possible, kept otherwise; unpublished ones are dropped.
	 *
	 * @param int[]  $ids       IDs.
	 * @param string $lang      Language.
	 * @param string $post_type Required post type, '' for any.
	 * @return int[]
	 */
	private static function translate_ids( array $ids, $lang, $post_type ) {
		$out = array();
		foreach ( $ids as $id ) {
			$id = (int) Polylang::translate_value( (int) $id, array( 'ids' => 'post' ), $lang );
			if ( $id && 'publish' === get_post_status( $id ) && ( '' === $post_type || get_post_type( $id ) === $post_type ) && ! in_array( $id, $out, true ) ) {
				$out[] = $id;
			}
		}
		return $out;
	}

	/**
	 * Terms of a project in a taxonomy, in the language when translated, with their fields.
	 *
	 * @param int    $post_id  Project ID.
	 * @param string $taxonomy Taxonomy.
	 * @param string $lang     Language.
	 * @return array[]
	 */
	private static function terms( $post_id, $taxonomy, $lang ) {
		$terms = get_the_terms( $post_id, $taxonomy );
		if ( ! is_array( $terms ) ) {
			return array();
		}
		$out = array();
		foreach ( $terms as $term ) {
			$translated = (int) Polylang::translate_value( (int) $term->term_id, array( 'ids' => 'term' ), $lang );
			if ( $translated !== (int) $term->term_id ) {
				$other = get_term( $translated, $taxonomy );
				$term  = $other instanceof \WP_Term ? $other : $term;
			}
			$out[ $term->term_id ] = self::term( $term );
		}
		$out = array_values( $out );
		if ( Content::TYPE === $taxonomy ) {
			usort(
				$out,
				static function ( array $a, array $b ) {
					return array( $a['order'], strtolower( $a['name'] ) ) <=> array( $b['order'], strtolower( $b['name'] ) );
				}
			);
		}
		return $out;
	}

	/**
	 * A term with its fields.
	 *
	 * @param \WP_Term $term Term.
	 * @return array
	 */
	public static function term( \WP_Term $term ) {
		$data = array(
			'id'   => (int) $term->term_id,
			'slug' => $term->slug,
			'name' => $term->name,
		);
		if ( Content::CLIENT === $term->taxonomy ) {
			$data['url']         = (string) Fields::get_term( $term->term_id, $term->taxonomy, 'url' );
			$data['sector']      = (string) Fields::get_term( $term->term_id, $term->taxonomy, 'sector' );
			$data['description'] = trim( wp_strip_all_tags( $term->description ) );
			$data['logo']        = self::image( (int) Fields::get_term( $term->term_id, $term->taxonomy, 'logo' ) );
			$data['logo_wall']   = (bool) Fields::get_term( $term->term_id, $term->taxonomy, 'logo_wall' );
			return $data;
		}
		$link        = get_term_link( $term );
		$data['url'] = is_wp_error( $link ) ? '' : $link;
		if ( Content::TYPE === $term->taxonomy ) {
			$singular         = (string) Fields::get_term( $term->term_id, $term->taxonomy, 'singular_label' );
			$data['singular'] = '' !== $singular ? $singular : $term->name;
			$data['order']    = (int) Fields::get_term( $term->term_id, $term->taxonomy, 'order' );
		}
		return $data;
	}

	/**
	 * Image data: attachment ID and alternative text; empty array without an image.
	 *
	 * @param int $id Attachment ID.
	 * @return array
	 */
	private static function image( $id ) {
		if ( ! $id || 'attachment' !== get_post_type( $id ) ) {
			return array();
		}
		return array(
			'id'  => (int) $id,
			'alt' => trim( wp_strip_all_tags( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ),
		);
	}

	/**
	 * Related projects of a project: the chosen ones first, in their order, then (filter projectarium_related_fill) the
	 * other projects of the same kind and language by relevance (relevance()), most relevant first. A project with
	 * nothing in common is never suggested: the list can be shorter than $number, or empty.
	 *
	 * @param int    $post_id Project ID (any translation).
	 * @param int    $number  Maximum number, -1 for all.
	 * @param string $lang    Language; null = current.
	 * @return array[]
	 */
	public static function related( $post_id, $number = -1, $lang = null ) {
		$post = get_post( $post_id );
		if ( ! $post || Content::POST_TYPE !== $post->post_type ) {
			return array();
		}
		$lang   = null === $lang ? Polylang::current_language() : (string) $lang;
		$number = (int) $number;
		$key    = $post->ID . '|' . $lang;
		if ( ! isset( self::$related[ $key ] ) ) {
			self::$related[ $key ] = self::find_related( $post, $lang );
		}
		$found = self::$related[ $key ];
		$items = $found['chosen'];
		/**
		 * Filters whether the places left after the related projects chosen in the editor are filled with the most
		 * relevant other projects.
		 *
		 * @param bool $fill    True by default; false = only the chosen ones, when there are any.
		 * @param int  $post_id Project ID.
		 */
		if ( ! $items || apply_filters( 'projectarium_related_fill', true, (int) $post_id ) ) {
			$items = array_merge( $items, $found['relevant'] );
		}
		$items = $number >= 0 ? array_slice( $items, 0, $number ) : $items;
		/**
		 * Filters the related projects of a project.
		 *
		 * @param array[] $items   Items.
		 * @param int     $post_id Project ID.
		 */
		return apply_filters( 'projectarium_related', $items, (int) $post_id );
	}

	/**
	 * The related projects chosen in the editor and the other projects of the same kind with a relevance above 0, most
	 * relevant first; on equal relevance active first, then as listed by query() (release date, then publication date,
	 * newest first).
	 *
	 * @param \WP_Post $post Project.
	 * @param string   $lang Language.
	 * @return array{chosen:array[],relevant:array[]}
	 */
	private static function find_related( \WP_Post $post, $lang ) {
		$self    = self::build( $post, $lang );
		$exclude = $self['translations'];
		$chosen  = $self['related'] ? self::query(
			array(
				'include' => $self['related'],
				'exclude' => $exclude, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- filtered in PHP by query(), not a WP_Query argument.
				'status'  => 'any',
				'orderby' => 'include',
				'lang'    => $lang,
			)
		) : array();
		$kind    = isset( self::RELATED_WEIGHTS[ $self['kind'] ] ) ? $self['kind'] : 'solution';
		/**
		 * Filters the weights of the relevance of the related projects (see Items::RELATED_WEIGHTS).
		 *
		 * @param array  $weights Weights: client, sector, type, type_any, technology, platform, open_source, legacy.
		 * @param string $kind    Kind of the project: product | solution.
		 * @param int    $post_id Project ID.
		 */
		$weights = wp_parse_args( (array) apply_filters( 'projectarium_related_weights', self::RELATED_WEIGHTS[ $kind ], $kind, (int) $post->ID ), self::RELATED_WEIGHTS[ $kind ] );

		// One query: every published project of the kind in the language (the candidates and the base of the rarity).
		$pool = self::query(
			array(
				'kind'   => $self['kind'],
				'status' => 'any',
				'lang'   => $lang,
			)
		);
		$uses = array();
		foreach ( $pool as $item ) {
			foreach ( array_unique( wp_list_pluck( $item['technologies'], 'slug' ) ) as $slug ) {
				$uses[ $slug ] = ( isset( $uses[ $slug ] ) ? $uses[ $slug ] : 0 ) + 1;
			}
		}
		$total  = max( 1, count( $pool ) );
		$rarity = static function ( $slug ) use ( $uses, $total ) {
			$count = isset( $uses[ $slug ] ) ? $uses[ $slug ] : 1;
			return log( $total / $count + 1 ) / log( $total + 1 );
		};
		$taken  = array();
		foreach ( $chosen as $item ) {
			$taken = array_merge( $taken, $item['translations'] );
		}
		$relevant = array();
		foreach ( $pool as $position => $item ) {
			if ( array_intersect( $exclude, $item['translations'] ) || array_intersect( $taken, $item['translations'] ) ) {
				continue;
			}
			$score = self::relevance( $self, $item, $weights, $rarity );
			if ( $score > 0 ) {
				$relevant[] = array( $score, $position, $item );
			}
		}
		usort(
			$relevant,
			static function ( array $a, array $b ) {
				$cmp = $b[0] <=> $a[0];
				if ( 0 === $cmp ) {
					$cmp = (int) ( 'active' === $b[2]['status'] ) <=> (int) ( 'active' === $a[2]['status'] );
				}
				// Then as listed by query() (release date, then publication date, newest first), as in 1.3.
				return 0 === $cmp ? $a[1] <=> $b[1] : $cmp;
			}
		);
		return array(
			'chosen'   => $chosen,
			'relevant' => array_column( $relevant, 2 ),
		);
	}

	/**
	 * Relevance of a project for another one, with the weights of find_related(); 0 = nothing in common.
	 *
	 * @param array    $project The project.
	 * @param array    $item    A candidate.
	 * @param array    $weights Weights.
	 * @param callable $rarity  Rarity of a technology slug, 0 to 1.
	 * @return float
	 */
	private static function relevance( array $project, array $item, array $weights, callable $rarity ) {
		$slugs  = static fn( array $terms ) => array_unique( wp_list_pluck( $terms, 'slug' ) );
		$texts  = static fn( array $values ) => array_unique( array_filter( array_map( array( __CLASS__, 'fold' ), $values ), 'strlen' ) );
		$types  = count( array_intersect( $slugs( $project['types'] ), $slugs( $item['types'] ) ) );
		$score  = $weights['client'] * count( array_intersect( $slugs( $project['clients'] ), $slugs( $item['clients'] ) ) );
		$score += $weights['sector'] * ( array_intersect( $texts( wp_list_pluck( $project['clients'], 'sector' ) ), $texts( wp_list_pluck( $item['clients'], 'sector' ) ) ) ? 1 : 0 );
		$score += $weights['type'] * $types + $weights['type_any'] * ( $types ? 1 : 0 );
		foreach ( array_intersect( $slugs( $project['technologies'] ), $slugs( $item['technologies'] ) ) as $slug ) {
			$score += $weights['technology'] * $rarity( $slug );
		}
		$score += $weights['platform'] * count( array_intersect( $texts( $project['platforms'] ), $texts( $item['platforms'] ) ) );
		if ( $score <= 0 && $project['open_source'] && $item['open_source'] ) {
			$score = (float) $weights['open_source'];
		}
		return 'active' === $item['status'] ? (float) $score : $score * $weights['legacy'];
	}

	/**
	 * A text for comparisons: trimmed, without accents, lower case ("ÉNERGIE " = "énergie" = "energie").
	 *
	 * @param mixed $text Text.
	 * @return string
	 */
	private static function fold( $text ) {
		$text = remove_accents( trim( (string) $text ) );
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	}

	/**
	 * Project types used by the published projects of a kind, with counts, in order.
	 *
	 * @param string      $kind product | solution | any.
	 * @param string|null $lang Language; null = current.
	 * @return array[]
	 */
	public static function types( $kind = 'any', $lang = null ) {
		$types = array();
		foreach ( self::query(
			array(
				'kind'   => $kind,
				'status' => 'any',
				'lang'   => $lang,
			)
		) as $item ) {
			foreach ( $item['types'] as $type ) {
				if ( ! isset( $types[ $type['slug'] ] ) ) {
					$types[ $type['slug'] ] = array(
						'id'       => $type['id'],
						'slug'     => $type['slug'],
						'label'    => $type['name'],
						'singular' => $type['singular'],
						'url'      => $type['url'],
						'order'    => $type['order'],
						'count'    => 0,
					);
				}
				++$types[ $type['slug'] ]['count'];
			}
		}
		$types = array_values( $types );
		usort(
			$types,
			static function ( array $a, array $b ) {
				return array( $a['order'], strtolower( $a['label'] ) ) <=> array( $b['order'], strtolower( $b['label'] ) );
			}
		);
		return $types;
	}

	/**
	 * Clients with at least one published solution, newest solution first.
	 *
	 * @param string|null $lang Language; null = current.
	 * @return array[]
	 */
	public static function clients( $lang = null ) {
		$clients = array();
		foreach ( self::query(
			array(
				'kind'   => 'solution',
				'status' => 'any',
				'lang'   => $lang,
			)
		) as $item ) {
			foreach ( $item['clients'] as $client ) {
				if ( ! isset( $clients[ $client['id'] ] ) ) {
					$clients[ $client['id'] ] = $client + array( 'count' => 0 );
				}
				++$clients[ $client['id'] ]['count'];
			}
		}
		return array_values( $clients );
	}
}
