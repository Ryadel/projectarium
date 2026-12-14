<?php
/**
 * Logo walls: the logos of the clients and of the projects, normalized, in a grid or scrolling.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium;

defined( 'ABSPATH' ) || exit;

/**
 * Collects the logos (clients, products, solutions), sizes them so that they look alike (normalization by area, empty
 * margins cut) and prints them with the overridable template "logo-wall", or as static HTML with inline styles for
 * other sites ("Copy HTML"). Used by the Logo Wall block, the `[projectarium_logo_wall]` shortcode and
 * projectarium_logo_wall().
 */
final class Logo_Wall {

	/** Style handle of the logo walls (loaded also with theme support: the theme can dequeue it). */
	const STYLE = 'projectarium-logo-wall';

	/** Shortcode tag. */
	const SHORTCODE = 'projectarium_logo_wall';

	/** Attachment meta with the box of the logo inside the image, in fractions: x, y, width, height (array() = none). */
	const BOX_META = '_projectarium_logo_box';

	/** Largest image measured (pixels), against the memory limit: bigger images (without a smaller copy) are used whole. */
	const MAX_PIXELS = 6000000;

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'init', array( __CLASS__, 'register' ), 15 );
		add_action( 'rest_api_init', array( __CLASS__, 'register_route' ) );
		add_filter( 'wp_update_attachment_metadata', array( __CLASS__, 'forget_box' ), 10, 2 );
	}

	/**
	 * Registers the style and the shortcode.
	 *
	 * @return void
	 */
	public static function register() {
		wp_register_style( self::STYLE, Plugin::url( 'css/logo-wall.css' ), array(), Plugin::asset_version( 'css/logo-wall.css' ) );
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * The arguments of a logo wall, with their defaults (see projectarium_logo_wall()).
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'source'          => 'clients,solutions,products',
			'type'            => '',
			'technology'      => '',
			'status'          => 'any',
			'include'         => array(),
			'include_clients' => array(),
			'orderby'         => 'date',
			'number'          => -1,
			'missing'         => 'hide',
			'mode'            => 'static',
			'columns'         => 6,
			'height'          => 48,
			'normalize'       => 50,
			'gap'             => 32,
			'speed'           => 40,
			'rows'            => 1,
			'direction'       => 'left',
			'pause'           => true,
			'color'           => 'original',
			'link'            => 'auto',
			'new_tab'         => false,
			'caption'         => false,
			'title'           => '',
			'inline'          => false,
			'lang'            => null,
		);
	}

	/**
	 * Arguments completed and cleaned: values out of range are brought back into it, unknown ones get the default.
	 *
	 * @param array|string $args Arguments (an empty shortcode passes '').
	 * @return array
	 */
	public static function args( $args ) {
		$d    = self::defaults();
		$a    = wp_parse_args( is_array( $args ) ? $args : array(), $d );
		$pick = static function ( $value, array $allowed, $fallback ) {
			$value = strtolower( trim( (string) $value ) );
			return in_array( $value, $allowed, true ) ? $value : $fallback;
		};
		$bool = static function ( $value ) {
			return is_string( $value ) ? in_array( strtolower( trim( $value ) ), array( '1', 'true', 'yes', 'on' ), true ) : (bool) $value;
		};
		$ids  = static function ( $value ) {
			$list = is_array( $value ) ? $value : preg_split( '/[\s,]+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY );
			return array_values( array_unique( array_filter( array_map( 'absint', $list ) ) ) );
		};
		$int  = static function ( $value, $min, $max ) {
			return max( $min, min( $max, (int) $value ) );
		};

		$source = array();
		foreach ( is_array( $a['source'] ) ? $a['source'] : preg_split( '/[\s,]+/', (string) $a['source'], -1, PREG_SPLIT_NO_EMPTY ) as $name ) {
			$name    = strtolower( trim( (string) $name ) );
			$aliases = array(
				'all'      => array( 'clients', 'solutions', 'products' ),
				'projects' => array( 'solutions', 'products' ),
				'client'   => array( 'clients' ),
				'solution' => array( 'solutions' ),
				'product'  => array( 'products' ),
			);
			$source  = array_merge( $source, $aliases[ $name ] ?? ( in_array( $name, array( 'clients', 'solutions', 'products' ), true ) ? array( $name ) : array() ) );
		}
		$number = (int) $a['number'];
		return array(
			'source'          => $source ? array_values( array_unique( $source ) ) : array( 'clients', 'solutions', 'products' ),
			'type'            => sanitize_title( (string) $a['type'] ),
			'technology'      => sanitize_title( (string) $a['technology'] ),
			'status'          => $pick( $a['status'], array( 'active', 'legacy', 'any' ), 'any' ),
			'include'         => $ids( $a['include'] ),
			'include_clients' => $ids( $a['include_clients'] ),
			'orderby'         => $pick( $a['orderby'], array( 'date', 'name', 'menu_order', 'random', 'include' ), 'date' ),
			'number'          => $number > 0 ? min( 500, $number ) : -1,
			'missing'         => $pick( $a['missing'], array( 'hide', 'image' ), 'hide' ),
			'mode'            => $pick( $a['mode'], array( 'static', 'scroll' ), 'static' ),
			'columns'         => $int( $a['columns'], 2, 12 ),
			'height'          => $int( $a['height'], 16, 240 ),
			'normalize'       => $int( $a['normalize'], 0, 100 ),
			'gap'             => $int( $a['gap'], 0, 200 ),
			'speed'           => $int( $a['speed'], 5, 400 ),
			'rows'            => $int( $a['rows'], 1, 3 ),
			'direction'       => $pick( $a['direction'], array( 'left', 'right', 'alternate' ), 'left' ),
			'pause'           => $bool( $a['pause'] ),
			'color'           => $pick( $a['color'], array( 'original', 'grey', 'dark', 'light' ), 'original' ),
			'link'            => $pick( $a['link'], array( 'auto', 'none' ), 'auto' ),
			'new_tab'         => $bool( $a['new_tab'] ),
			'caption'         => $bool( $a['caption'] ),
			'title'           => sanitize_text_field( (string) $a['title'] ),
			'inline'          => $bool( $a['inline'] ),
			'lang'            => null === $a['lang'] || '' === $a['lang'] ? Polylang::current_language() : (string) $a['lang'],
		);
	}

	/**
	 * The logos of a wall, in order: clients, products and solutions with a logo (or, with `missing` = image, the
	 * main image of a project), except those switched off with "Show in logo walls".
	 *
	 * @param array $args Arguments (see defaults()).
	 * @return array[] { kind: client|product|solution, id, name, url, external, image, fallback, date, menu_order,
	 *                 width, height, box, ratio }.
	 */
	public static function entries( $args = array() ) {
		$args     = self::args( $args );
		$manual   = $args['include'] || $args['include_clients'];
		$projects = Items::query(
			array(
				'kind'   => 'any',
				'status' => $args['status'],
				'type'   => $args['type'],
				'lang'   => $args['lang'],
			)
		);
		if ( '' !== $args['technology'] ) {
			$projects = array_values(
				array_filter(
					$projects,
					static function ( array $item ) use ( $args ) {
						return in_array( $args['technology'], wp_list_pluck( $item['technologies'], 'slug' ), true );
					}
				)
			);
		}

		$entries = array();
		$clients = array();
		foreach ( $projects as $item ) {
			// Clients: those of the matching solutions, dated by their newest project.
			foreach ( 'solution' === $item['kind'] ? $item['clients'] : array() as $client ) {
				if ( ! isset( $clients[ $client['id'] ] ) ) {
					$clients[ $client['id'] ] = array(
						'client' => $client,
						'date'   => $item['date'],
					);
				} elseif ( strcmp( $item['date'], $clients[ $client['id'] ]['date'] ) > 0 ) {
					$clients[ $client['id'] ]['date'] = $item['date'];
				}
			}
			if ( $manual ) {
				$position = self::position( $args['include'], $item['translations'] );
				if ( null === $position ) {
					continue;
				}
			} elseif ( ! in_array( $item['kind'] . 's', $args['source'], true ) ) {
				continue;
			} else {
				$position = 0;
			}
			if ( ! $item['logo_wall'] ) {
				continue;
			}
			$image    = $item['logo'] ? $item['logo']['id'] : 0;
			$fallback = false;
			if ( ! $image && 'image' === $args['missing'] && $item['image'] ) {
				$image    = $item['image']['id'];
				$fallback = true;
			}
			if ( $image ) {
				$entries[] = array(
					'kind'       => $item['kind'],
					'id'         => $item['id'],
					'name'       => wp_strip_all_tags( $item['title'] ),
					'url'        => $item['url'],
					'external'   => '' !== $item['external_url'],
					'image'      => $image,
					'fallback'   => $fallback,
					'date'       => $item['date'],
					'menu_order' => $item['menu_order'],
					'position'   => 1000 + $position,
				);
			}
		}

		if ( $manual ) {
			$clients = array();
			foreach ( $args['include_clients'] as $position => $term_id ) {
				$term_id = (int) Polylang::translate_value( $term_id, array( 'ids' => 'term' ), $args['lang'] );
				$term    = get_term( $term_id, Content::CLIENT );
				if ( $term instanceof \WP_Term ) {
					$clients[ $term->term_id ] = array(
						'client'   => Items::term( $term ),
						'date'     => '',
						'position' => $position,
					);
				}
			}
		} elseif ( ! in_array( 'clients', $args['source'], true ) ) {
			$clients = array();
		}
		foreach ( $clients as $found ) {
			$client = $found['client'];
			if ( empty( $client['logo_wall'] ) || empty( $client['logo'] ) ) {
				continue;
			}
			$entries[] = array(
				'kind'       => 'client',
				'id'         => $client['id'],
				'name'       => $client['name'],
				'url'        => $client['url'],
				'external'   => true,
				'image'      => $client['logo']['id'],
				'fallback'   => false,
				'date'       => $found['date'],
				'menu_order' => 0,
				'position'   => $found['position'] ?? 0,
			);
		}

		$entries = self::sort( $entries, $args['orderby'] );
		$sized   = array();
		foreach ( $entries as $entry ) {
			if ( $args['number'] > 0 && count( $sized ) >= $args['number'] ) {
				break;
			}
			$entry = array_merge( $entry, self::size( $entry['image'], $args['height'], $args['normalize'] / 100 ) );
			if ( $entry['width'] > 0 ) {
				$sized[] = $entry; // An image without a known size is left out, and the next one takes its place.
			}
		}
		$entries = $sized;
		/**
		 * Filters the logos of a wall.
		 *
		 * @param array[] $entries Logos (see Logo_Wall::entries()).
		 * @param array   $args    Arguments, cleaned.
		 */
		return (array) apply_filters( 'projectarium_logo_wall_entries', $entries, $args );
	}

	/**
	 * Position of a project in a list of chosen IDs (any of its translations), null when it is not there.
	 *
	 * @param int[] $ids          Chosen IDs.
	 * @param int[] $translations IDs of the project and of its translations.
	 * @return int|null
	 */
	private static function position( array $ids, array $translations ) {
		foreach ( $ids as $position => $id ) {
			if ( in_array( $id, $translations, true ) ) {
				return $position;
			}
		}
		return null;
	}

	/**
	 * Sorts the logos: date (newest first), name, menu_order (projects by their "Order", clients by name), random,
	 * include (the clients chosen, then the projects chosen, each in their order). Equal ones keep their order.
	 *
	 * @param array[] $entries Logos.
	 * @param string  $orderby Order.
	 * @return array[]
	 */
	private static function sort( array $entries, $orderby ) {
		if ( 'random' === $orderby ) {
			shuffle( $entries );
			return $entries;
		}
		foreach ( $entries as $index => $entry ) {
			$entries[ $index ]['index'] = $index;
		}
		usort(
			$entries,
			static function ( array $a, array $b ) use ( $orderby ) {
				switch ( $orderby ) {
					case 'name':
						$cmp = strcasecmp( remove_accents( $a['name'] ), remove_accents( $b['name'] ) );
						break;
					case 'menu_order':
						$cmp = array( 'client' === $a['kind'] ? 1 : 0, $a['menu_order'] ) <=> array( 'client' === $b['kind'] ? 1 : 0, $b['menu_order'] );
						if ( 0 === $cmp && 'client' === $a['kind'] ) {
							$cmp = strcasecmp( remove_accents( $a['name'] ), remove_accents( $b['name'] ) );
						}
						break;
					case 'include':
						$cmp = $a['position'] <=> $b['position'];
						break;
					default:
						$cmp = strcmp( $b['date'], $a['date'] );
				}
				return 0 === $cmp ? $a['index'] <=> $b['index'] : $cmp;
			}
		);
		foreach ( $entries as $index => $entry ) {
			unset( $entries[ $index ]['index'] );
		}
		return $entries;
	}

	/**
	 * Display size of a logo. With r = width / height of the logo (empty margins cut), H = the height of the wall and
	 * s = the normalization (0 = same height, 0.5 = same area): height = min( H, H × r^(−s) ), width = height × r.
	 *
	 * @param int   $image     Attachment ID.
	 * @param int   $height    Height of the wall (px), the height of a square logo.
	 * @param float $normalize Normalization, 0 to 1.
	 * @return array { width, height, box: [x, y, w, h] fractions or array(), ratio }; width 0 when the image is unusable.
	 */
	public static function size( $image, $height, $normalize ) {
		$natural = self::natural_size( (int) $image );
		if ( ! $natural ) {
			return array(
				'width'  => 0,
				'height' => 0,
				'box'    => array(),
				'ratio'  => 0,
			);
		}
		$box   = self::box( (int) $image );
		$ratio = $box ? ( $box[2] * $natural[0] ) / ( $box[3] * $natural[1] ) : $natural[0] / $natural[1];
		$h     = min( (float) $height, $height * pow( $ratio, -$normalize ) );
		return array(
			'width'  => max( 1, (int) round( $h * $ratio ) ),
			'height' => max( 1, (int) round( $h ) ),
			'box'    => $box,
			'ratio'  => round( $ratio, 4 ),
		);
	}

	/**
	 * Natural size of an image: from the attachment metadata, for SVG from the `viewBox` (or `width` and `height`).
	 *
	 * @param int $image Attachment ID.
	 * @return int[] array( width, height ), array() when unknown.
	 */
	public static function natural_size( $image ) {
		if ( ! $image || ( ! wp_attachment_is_image( $image ) && 'image/svg+xml' !== get_post_mime_type( $image ) ) ) {
			return array();
		}
		$meta = wp_get_attachment_metadata( $image );
		if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
			return array( (int) $meta['width'], (int) $meta['height'] );
		}
		if ( 'image/svg+xml' === get_post_mime_type( $image ) ) {
			return self::svg_size( (string) get_attached_file( $image ) );
		}
		return array();
	}

	/**
	 * Size of an SVG file from its root element.
	 *
	 * @param string $file File.
	 * @return int[] array( width, height ), array() when unknown.
	 */
	public static function svg_size( $file ) {
		if ( '' === $file || ! is_readable( $file ) ) {
			return array();
		}
		$head = (string) file_get_contents( $file, false, null, 0, 8192 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
		if ( ! preg_match( '/<svg\b[^>]*>/i', $head, $root ) ) {
			return array();
		}
		if ( preg_match( '/\sviewBox\s*=\s*["\']\s*[-\d.e]+[\s,]+[-\d.e]+[\s,]+([\d.e]+)[\s,]+([\d.e]+)/i', $root[0], $view ) && (float) $view[1] > 0 && (float) $view[2] > 0 ) {
			$scale = 1000 / max( (float) $view[1], (float) $view[2] ); // Keep the precision of small viewBoxes.
			return array( max( 1, (int) round( $view[1] * $scale ) ), max( 1, (int) round( $view[2] * $scale ) ) );
		}
		if ( preg_match( '/\swidth\s*=\s*["\']\s*([\d.]+)(px)?\s*["\']/i', $root[0], $w ) && preg_match( '/\sheight\s*=\s*["\']\s*([\d.]+)(px)?\s*["\']/i', $root[0], $h ) && (float) $w[1] > 0 && (float) $h[1] > 0 ) {
			return array( max( 1, (int) round( $w[1] ) ), max( 1, (int) round( $h[1] ) ) );
		}
		return array();
	}

	/**
	 * Box of the logo inside the image, without the empty margins: measured once and kept in the attachment meta.
	 *
	 * @param int $image Attachment ID.
	 * @return float[] array( x, y, width, height ) in fractions of the image, array() when there is nothing to cut.
	 */
	public static function box( $image ) {
		$saved = get_post_meta( $image, self::BOX_META, true );
		if ( is_array( $saved ) ) {
			return 4 === count( $saved ) ? array_map( 'floatval', array_values( $saved ) ) : array();
		}
		$box = self::measure( $image );
		update_post_meta( $image, self::BOX_META, $box );
		return $box;
	}

	/**
	 * Forgets the box of an image when its file changes (edited, regenerated).
	 *
	 * @param array $data          Attachment metadata.
	 * @param int   $attachment_id Attachment ID.
	 * @return array
	 */
	public static function forget_box( $data, $attachment_id ) {
		delete_post_meta( (int) $attachment_id, self::BOX_META );
		return $data;
	}

	/**
	 * Measures the empty margins of an image with GD: transparent pixels, or for an opaque image the colour of its
	 * corners (within a small tolerance). Read from a small copy of the image when WordPress has one.
	 *
	 * @param int $image Attachment ID.
	 * @return float[] array( x, y, width, height ) in fractions, array() when there is nothing to cut or GD is missing.
	 */
	public static function measure( $image ) {
		$mime = (string) get_post_mime_type( $image );
		if ( ! function_exists( 'imagecreatefromstring' ) || ! in_array( $mime, array( 'image/png', 'image/jpeg', 'image/gif', 'image/webp' ), true ) ) {
			return array();
		}
		$file  = (string) get_attached_file( $image );
		$small = image_get_intermediate_size( $image, 'medium' );
		if ( $small && ! empty( $small['path'] ) ) {
			$path = trailingslashit( (string) wp_upload_dir()['basedir'] ) . $small['path'];
			if ( is_readable( $path ) ) {
				$file = $path;
			}
		}
		$info = '' !== $file && is_readable( $file ) ? @getimagesize( $file ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a broken file is not measured.
		if ( ! $info || $info[0] * $info[1] > self::MAX_PIXELS || $info[0] < 2 || $info[1] < 2 ) {
			return array();
		}
		$gd = @imagecreatefromstring( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file; a format GD can't read is not measured.
		if ( ! $gd ) {
			return array();
		}
		$width  = imagesx( $gd );
		$height = imagesy( $gd );
		if ( $width > 400 || $height > 400 ) {
			$scale = 400 / max( $width, $height );
			$copy  = imagescale( $gd, max( 2, (int) round( $width * $scale ) ), max( 2, (int) round( $height * $scale ) ) );
			if ( $copy ) {
				imagedestroy( $gd );
				$gd     = $copy;
				$width  = imagesx( $gd );
				$height = imagesy( $gd );
			}
		}
		if ( ! imageistruecolor( $gd ) ) {
			imagepalettetotruecolor( $gd );
		}
		$rgba    = static function ( $x, $y ) use ( $gd ) {
			$c = imagecolorat( $gd, $x, $y );
			return array( ( $c >> 16 ) & 255, ( $c >> 8 ) & 255, $c & 255, ( $c >> 24 ) & 127 );
		};
		$corners = array( $rgba( 0, 0 ), $rgba( $width - 1, 0 ), $rgba( 0, $height - 1 ), $rgba( $width - 1, $height - 1 ) );
		$clear   = count( array_filter( $corners, static fn( $c ) => $c[3] >= 120 ) ) >= 3;
		$back    = $corners[0];
		$empty   = static function ( array $c ) use ( $clear, $back ) {
			if ( $c[3] >= 120 ) {
				return true; // Transparent (alpha 127 = fully transparent in GD).
			}
			return ! $clear && abs( $c[0] - $back[0] ) <= 24 && abs( $c[1] - $back[1] ) <= 24 && abs( $c[2] - $back[2] ) <= 24;
		};
		$left    = $width;
		$top     = $height;
		$right   = -1;
		$bottom  = -1;
		for ( $y = 0; $y < $height; $y++ ) {
			for ( $x = 0; $x < $width; $x++ ) {
				if ( ! $empty( $rgba( $x, $y ) ) ) {
					$left   = min( $left, $x );
					$right  = max( $right, $x );
					$top    = min( $top, $y );
					$bottom = max( $bottom, $y );
				}
			}
		}
		imagedestroy( $gd );
		if ( $right < 0 ) {
			return array(); // Nothing but background: shown whole.
		}
		// One pixel of air on each side, against the rounding of the copy.
		$left   = max( 0, $left - 1 );
		$top    = max( 0, $top - 1 );
		$right  = min( $width - 1, $right + 1 );
		$bottom = min( $height - 1, $bottom + 1 );
		$box    = array( $left / $width, $top / $height, ( $right - $left + 1 ) / $width, ( $bottom - $top + 1 ) / $height );
		if ( $box[2] > 0.97 && $box[3] > 0.97 ) {
			return array(); // Margins too thin to matter.
		}
		return array_map(
			static function ( $value ) {
				return round( $value, 4 );
			},
			$box
		);
	}

	/**
	 * HTML of a logo wall: the template "logo-wall", or with `inline` static HTML with inline styles and absolute
	 * addresses, for other sites and newsletters.
	 *
	 * @param array $args Arguments (see defaults()).
	 * @return string HTML, '' when there is no logo.
	 */
	public static function render( $args = array() ) {
		$args    = self::args( $args );
		$entries = self::entries( $args );
		if ( ! $entries ) {
			return '';
		}
		if ( $args['inline'] ) {
			return self::inline( $entries, $args );
		}
		wp_enqueue_style( self::STYLE );
		$rows = array();
		if ( 'scroll' === $args['mode'] ) {
			$count = max( 1, min( $args['rows'], (int) floor( count( $entries ) / 2 ) ) );
			$split = array_fill( 0, $count, array() );
			foreach ( $entries as $index => $entry ) {
				$split[ $index % $count ][] = $entry;
			}
			/**
			 * Filters the shortest length (px) of a scrolling row: shorter rows repeat their logos, so that the row
			 * is never shorter than the screen.
			 *
			 * @param int $width Length in pixels.
			 */
			$min = max( 320, (int) apply_filters( 'projectarium_logo_wall_loop_width', 2400 ) );
			foreach ( $split as $number => $row ) {
				$length = 0;
				foreach ( $row as $entry ) {
					$length += $entry['width'] + $args['gap'];
				}
				$times = max( 1, (int) ceil( $min / max( 1, $length ) ) );
				$items = array();
				for ( $i = 0; $i < $times; $i++ ) {
					foreach ( $row as $entry ) {
						$items[] = array(
							'entry'  => $entry,
							'hidden' => $i > 0,
						);
					}
				}
				$reverse = 'right' === $args['direction'] || ( 'alternate' === $args['direction'] && 1 === $number % 2 );
				$rows[]  = array(
					'items'     => $items,
					'direction' => $reverse ? 'right' : 'left',
					'duration'  => round( $length * $times / $args['speed'], 1 ),
				);
			}
		}
		return Templates::render(
			'logo-wall',
			array(
				'entries' => $entries,
				'rows'    => $rows,
				'options' => $args,
			)
		);
	}

	/**
	 * HTML of one logo: the image at its normalized size, cut to its box (template helper).
	 *
	 * @param array $entry   Logo (see entries()).
	 * @param array $options Arguments of the wall.
	 * @param bool  $hidden  A repeated copy (scrolling): hidden from screen readers by its row.
	 * @return string
	 */
	public static function logo_html( array $entry, array $options, $hidden = false ) {
		$w   = (int) $entry['width'];
		$h   = (int) $entry['height'];
		$box = $entry['box'];
		$src = self::src( $entry, $box ? $w / $box[2] : $w, $box ? $h / $box[3] : $h );
		$alt = $hidden || $options['caption'] ? '' : $entry['name'];
		if ( $box ) {
			$img = sprintf(
				'<img src="%1$s" alt="%2$s" width="%3$d" height="%4$d" loading="lazy" decoding="async" style="width:%5$s%%;height:%6$s%%;left:%7$s%%;top:%8$s%%" />',
				esc_url( $src ),
				esc_attr( $alt ),
				(int) round( $w / $box[2] ),
				(int) round( $h / $box[3] ),
				self::number( 100 / $box[2] ),
				self::number( 100 / $box[3] ),
				self::number( -100 * $box[0] / $box[2] ),
				self::number( -100 * $box[1] / $box[3] )
			);
		} else {
			$img = sprintf( '<img src="%1$s" alt="%2$s" width="%3$d" height="%4$d" loading="lazy" decoding="async" />', esc_url( $src ), esc_attr( $alt ), $w, $h );
		}
		return sprintf(
			'<span class="projectarium-logo-wall__logo%1$s" style="width:%2$dpx;aspect-ratio:%2$d / %3$d">%4$s</span>',
			$box ? ' projectarium-logo-wall__logo--cut' : '',
			$w,
			$h,
			$img
		);
	}

	/**
	 * Address of the image file for a display size: the smallest size of the image at least twice as big (sharp on
	 * high density screens), else the full image.
	 *
	 * @param array $entry  Logo.
	 * @param float $width  Displayed width of the whole image (px).
	 * @param float $height Displayed height of the whole image (px).
	 * @return string
	 */
	private static function src( array $entry, $width, $height ) {
		if ( 'image/svg+xml' !== get_post_mime_type( $entry['image'] ) ) {
			$found = image_downsize( $entry['image'], array( (int) ceil( $width * 2 ), (int) ceil( $height * 2 ) ) );
			if ( $found && ! empty( $found[0] ) && $found[1] >= $width * 2 ) {
				return (string) $found[0];
			}
		}
		return (string) wp_get_attachment_url( $entry['image'] );
	}

	/**
	 * A number for CSS: at most 3 decimals, no trailing zeros, a dot as decimal separator.
	 *
	 * @param float $value Number.
	 * @return string
	 */
	private static function number( $value ) {
		$text = rtrim( rtrim( number_format( (float) $value, 3, '.', '' ), '0' ), '.' );
		return '-0' === $text ? '0' : $text;
	}

	/**
	 * Link of a logo: the project page or the client website; '' without (or with `link` = none).
	 *
	 * @param array $entry   Logo.
	 * @param array $options Arguments of the wall.
	 * @return string
	 */
	public static function link( array $entry, array $options ) {
		return 'none' === $options['link'] ? '' : (string) $entry['url'];
	}

	/**
	 * Static HTML with inline styles: a table, which keeps its layout in other sites and in e-mail clients. The logos
	 * keep their normalized size and their cut; the colour modes are filters (grey without the colour on hover);
	 * scrolling becomes a grid.
	 *
	 * @param array[] $entries Logos.
	 * @param array   $args    Arguments.
	 * @return string
	 */
	private static function inline( array $entries, array $args ) {
		$filters = array(
			'original' => '',
			'grey'     => 'filter:grayscale(1);opacity:.7;',
			'dark'     => 'filter:brightness(0);',
			'light'    => 'filter:brightness(0) invert(1);',
		);
		$pad     = (int) floor( $args['gap'] / 2 );
		$html    = "<div class=\"projectarium-logo-wall\">\n";
		if ( '' !== $args['title'] ) {
			$html .= '<h2 style="text-align:center;margin:0 0 ' . (int) $args['gap'] . 'px">' . esc_html( $args['title'] ) . "</h2>\n";
		}
		$html .= "<table role=\"presentation\" style=\"border-collapse:collapse;border:0;margin:0 auto\">\n";
		foreach ( array_chunk( $entries, $args['columns'] ) as $row ) {
			$html .= '<tr>';
			foreach ( $row as $entry ) {
				$w     = (int) $entry['width'];
				$h     = (int) $entry['height'];
				$box   = $entry['box'];
				$fw    = $box ? $w / $box[2] : $w;
				$fh    = $box ? $h / $box[3] : $h;
				$style = 'display:block;max-width:none;border:0;width:' . self::number( $fw ) . 'px;height:' . self::number( $fh ) . 'px;' . $filters[ $args['color'] ];
				if ( $box ) {
					$style .= 'margin:' . self::number( -$box[1] * $fh ) . 'px 0 0 ' . self::number( -$box[0] * $fw ) . 'px;';
				}
				$logo = '<span style="display:inline-block;vertical-align:middle;overflow:hidden;width:' . $w . 'px;height:' . $h . 'px"><img src="' . esc_url( self::src( $entry, $fw, $fh ) ) . '" alt="' . esc_attr( $args['caption'] ? '' : $entry['name'] ) . '" width="' . (int) round( $fw ) . '" height="' . (int) round( $fh ) . '" style="' . esc_attr( $style ) . '" /></span>';
				if ( $args['caption'] ) {
					$logo .= '<span style="display:block;margin-top:6px;font-size:12px;line-height:1.3">' . esc_html( $entry['name'] ) . '</span>';
				}
				$url = self::link( $entry, $args );
				if ( '' !== $url ) {
					$logo = '<a href="' . esc_url( $url ) . '"' . ( $args['new_tab'] ? ' target="_blank" rel="noopener"' : '' ) . ' style="text-decoration:none;color:inherit">' . $logo . '</a>';
				}
				$html .= '<td style="padding:' . $pad . 'px;text-align:center;vertical-align:middle;height:' . (int) $args['height'] . 'px">' . $logo . '</td>';
			}
			$html .= "</tr>\n";
		}
		return $html . "</table>\n</div>\n";
	}

	/**
	 * The `[projectarium_logo_wall]` shortcode: the arguments of projectarium_logo_wall(), e.g.
	 * `[projectarium_logo_wall source="clients" mode="scroll" height="40"]`.
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$args = array();
		foreach ( (array) $atts as $key => $value ) {
			if ( is_string( $key ) && array_key_exists( $key, self::defaults() ) ) {
				$args[ $key ] = $value;
			}
		}
		return self::render( $args );
	}

	/**
	 * The arguments of a wall from the attributes of the block (camelCase).
	 *
	 * @param array $attributes Block attributes.
	 * @return array
	 */
	public static function from_block( array $attributes ) {
		$args = array();
		$map  = array(
			'includeClients' => 'include_clients',
			'newTab'         => 'new_tab',
		);
		foreach ( $attributes as $key => $value ) {
			$name = $map[ $key ] ?? $key;
			if ( 'sources' === $key ) {
				$name = 'source';
			}
			if ( array_key_exists( $name, self::defaults() ) && 'lang' !== $name ) {
				$args[ $name ] = $value;
			}
		}
		if ( isset( $args['number'] ) && (int) $args['number'] <= 0 ) {
			$args['number'] = -1;
		}
		return $args;
	}

	/**
	 * Renders the `projectarium/logo-wall` block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( $attributes ) {
		$html = self::render( self::from_block( (array) $attributes ) );
		return '' === $html ? '' : '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}

	/**
	 * REST route of "Copy HTML" in the block editor: the static HTML of a wall with the attributes of the block.
	 *
	 * @return void
	 */
	public static function register_route() {
		register_rest_route(
			'projectarium/v1',
			'/logo-wall-html',
			array(
				'methods'             => 'POST',
				'callback'            => static function ( \WP_REST_Request $request ) {
					$args           = self::from_block( (array) $request->get_param( 'attributes' ) );
					$args['inline'] = true;
					$lang           = (string) $request->get_param( 'lang' );
					if ( '' !== $lang ) {
						$args['lang'] = sanitize_key( $lang );
					}
					return array( 'html' => self::render( $args ) );
				},
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
				'args'                => array(
					'attributes' => array(
						'type'    => 'object',
						'default' => array(),
					),
					'lang'       => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/**
	 * Measures again the logos of every client and project (and the main images of the projects): for the logos
	 * uploaded before 1.4.0, or after changing the measuring rules.
	 *
	 * @return int[] array( measured, cut ).
	 */
	public static function measure_all() {
		$images = array();
		foreach ( get_terms(
			array(
				'taxonomy'   => Content::CLIENT,
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		) as $term_id ) {
			$images[] = (int) Fields::get_term( (int) $term_id, Content::CLIENT, 'logo' );
		}
		foreach ( get_posts(
			array(
				'post_type'        => Content::POST_TYPE,
				'post_status'      => 'any',
				'posts_per_page'   => -1,
				'fields'           => 'ids',
				'suppress_filters' => false,
				'lang'             => '',
			)
		) as $post_id ) {
			$images[] = (int) Fields::get( (int) $post_id, 'logo' );
			$images[] = (int) get_post_thumbnail_id( (int) $post_id );
		}
		$measured = 0;
		$cut      = 0;
		foreach ( array_unique( array_filter( $images ) ) as $image ) {
			delete_post_meta( $image, self::BOX_META );
			if ( self::natural_size( $image ) ) {
				++$measured;
				$cut += self::box( $image ) ? 1 : 0;
			}
		}
		return array( $measured, $cut );
	}
}
