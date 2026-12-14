<?php
/**
 * Fields of the project types and of the clients in the term screens.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium\Admin;

use Ryadel\Projectarium\Content;
use Ryadel\Projectarium\Fields;
use Ryadel\Projectarium\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Project types: singular label and order. Clients: logo, website, sector (the description is the native one).
 */
final class Terms {

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		foreach ( array( Content::TYPE, Content::CLIENT ) as $taxonomy ) {
			add_action( "{$taxonomy}_add_form_fields", array( __CLASS__, 'add_fields' ) );
			add_action( "{$taxonomy}_edit_form_fields", array( __CLASS__, 'edit_fields' ), 10, 2 );
			add_action( "created_{$taxonomy}", array( __CLASS__, 'save' ), 10, 3 );
			add_action( "edited_{$taxonomy}", array( __CLASS__, 'save' ), 10, 3 );
		}
		add_filter( 'manage_edit-' . Content::CLIENT . '_columns', array( __CLASS__, 'client_columns' ) );
		add_filter( 'manage_' . Content::CLIENT . '_custom_column', array( __CLASS__, 'client_column' ), 10, 3 );
		add_filter( 'manage_edit-' . Content::TYPE . '_columns', array( __CLASS__, 'type_columns' ) );
		add_filter( 'manage_' . Content::TYPE . '_custom_column', array( __CLASS__, 'type_column' ), 10, 3 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Media picker on the client screens.
	 *
	 * @param string $hook Admin page.
	 * @return void
	 */
	public static function enqueue( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || Content::CLIENT !== $screen->taxonomy || ! in_array( $hook, array( 'edit-tags.php', 'term.php' ), true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'projectarium-terms', Plugin::url( 'js/terms.js' ), array( 'jquery', 'wp-i18n' ), Plugin::asset_version( 'js/terms.js' ), true );
		wp_set_script_translations( 'projectarium-terms', 'projectarium', dirname( PROJECTARIUM_FILE ) . '/languages' );
	}

	/**
	 * Labels and descriptions of the fields.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @return array<string,array{label:string,description:string}>
	 */
	private static function labels( $taxonomy ) {
		if ( Content::TYPE === $taxonomy ) {
			return array(
				'singular_label' => array(
					'label'       => __( 'Singular label', 'projectarium' ),
					'description' => __( 'Shown on the page of a project of this type, e.g. "Desktop application" for "Desktop". Empty: the name.', 'projectarium' ),
				),
				'order'          => array(
					'label'       => __( 'Order', 'projectarium' ),
					'description' => __( 'Position among the types in the filters of the index (lowest first).', 'projectarium' ),
				),
			);
		}
		return array(
			'logo'      => array(
				'label'       => __( 'Logo', 'projectarium' ),
				'description' => __( 'Ideally on a transparent background: shown in the logo walls and in the clients strip of the index.', 'projectarium' ),
			),
			'logo_wall' => array(
				'label'       => __( 'Show in logo walls', 'projectarium' ),
				'description' => __( 'Off: the client never appears in a logo wall, for example when the work is confidential.', 'projectarium' ),
			),
			'url'       => array(
				'label'       => __( 'Website', 'projectarium' ),
				'description' => '',
			),
			'sector'    => array(
				'label'       => __( 'Sector', 'projectarium' ),
				'description' => __( 'E.g. "Publishing", "Healthcare".', 'projectarium' ),
			),
		);
	}

	/**
	 * Input of a field.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @param string $name     Field name.
	 * @param mixed  $value    Current value.
	 * @return void
	 */
	private static function input( $taxonomy, $name, $value ) {
		$id   = 'projectarium-term-' . $name;
		$attr = 'projectarium_term[' . $name . ']';
		if ( 'logo' === $name ) {
			$image = $value ? wp_get_attachment_image( (int) $value, 'thumbnail', false, array( 'style' => 'max-width:150px;height:auto' ) ) : '';
			echo '<div class="projectarium-logo" data-empty="' . ( $value ? '0' : '1' ) . '">';
			echo '<input type="hidden" name="' . esc_attr( $attr ) . '" id="' . esc_attr( $id ) . '" value="' . esc_attr( (string) (int) $value ) . '" />';
			echo '<div class="projectarium-logo__preview">' . wp_kses_post( $image ) . '</div>';
			echo '<button type="button" class="button projectarium-logo__choose">' . esc_html__( 'Choose logo', 'projectarium' ) . '</button> ';
			echo '<button type="button" class="button-link projectarium-logo__remove"' . ( $value ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'projectarium' ) . '</button>';
			echo '</div>';
			return;
		}
		if ( 'logo_wall' === $name ) {
			echo '<input type="hidden" name="' . esc_attr( $attr ) . '" value="0" />';
			echo '<label><input type="checkbox" name="' . esc_attr( $attr ) . '" id="' . esc_attr( $id ) . '" value="1"' . checked( '' === $value || (bool) $value, true, false ) . ' /> ' . esc_html__( 'Show in logo walls', 'projectarium' ) . '</label>';
			return;
		}
		$type = 'order' === $name ? 'number' : ( 'url' === $name ? 'url' : 'text' );
		echo '<input type="' . esc_attr( $type ) . '" name="' . esc_attr( $attr ) . '" id="' . esc_attr( $id ) . '" value="' . esc_attr( (string) $value ) . '"' . ( 'number' === $type ? ' class="small-text" step="1"' : ' class="regular-text"' ) . ' />';
		unset( $taxonomy );
	}

	/**
	 * Fields of the "Add" form.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @return void
	 */
	public static function add_fields( $taxonomy ) {
		wp_nonce_field( 'projectarium_term', 'projectarium_term_nonce' );
		foreach ( self::labels( $taxonomy ) as $name => $text ) {
			echo '<div class="form-field term-projectarium-' . esc_attr( $name ) . '-wrap">';
			echo '<label for="projectarium-term-' . esc_attr( $name ) . '">' . esc_html( $text['label'] ) . '</label>';
			self::input( $taxonomy, $name, '' );
			if ( '' !== $text['description'] ) {
				echo '<p>' . esc_html( $text['description'] ) . '</p>';
			}
			echo '</div>';
		}
	}

	/**
	 * Fields of the "Edit" form.
	 *
	 * @param \WP_Term $term     Term.
	 * @param string   $taxonomy Taxonomy.
	 * @return void
	 */
	public static function edit_fields( $term, $taxonomy ) {
		wp_nonce_field( 'projectarium_term', 'projectarium_term_nonce' );
		foreach ( self::labels( $taxonomy ) as $name => $text ) {
			$value = Fields::get_term( $term->term_id, $taxonomy, $name );
			echo '<tr class="form-field term-projectarium-' . esc_attr( $name ) . '-wrap"><th scope="row"><label for="projectarium-term-' . esc_attr( $name ) . '">' . esc_html( $text['label'] ) . '</label></th><td>';
			self::input( $taxonomy, $name, 'order' === $name || 'logo' === $name ? ( $value ? $value : '' ) : $value );
			if ( '' !== $text['description'] ) {
				echo '<p class="description">' . esc_html( $text['description'] ) . '</p>';
			}
			echo '</td></tr>';
		}
	}

	/**
	 * Saves the fields of a term from the term forms.
	 *
	 * @param int   $term_id Term ID.
	 * @param int   $tt_id   Term taxonomy ID.
	 * @param array $args    Arguments of the save (WordPress 6.1+).
	 * @return void
	 */
	public static function save( $term_id, $tt_id = 0, $args = array() ) {
		if ( ! isset( $_POST['projectarium_term_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['projectarium_term_nonce'] ) ), 'projectarium_term' ) || ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}
		$term = get_term( $term_id );
		if ( ! $term instanceof \WP_Term ) {
			return;
		}
		$fields = Fields::term_fields();
		$values = isset( $_POST['projectarium_term'] ) && is_array( $_POST['projectarium_term'] ) ? wp_unslash( $_POST['projectarium_term'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned per field below.
		foreach ( $fields[ $term->taxonomy ] ?? array() as $name => $field ) {
			if ( ! array_key_exists( $name, $values ) ) {
				continue;
			}
			$value = Fields::sanitize( $values[ $name ], $field );
			if ( '' === $value || 0 === $value || Fields::default_value( $field ) === $value ) {
				delete_term_meta( $term_id, Fields::key( $name ) );
			} else {
				update_term_meta( $term_id, Fields::key( $name ), $value );
			}
		}
		unset( $tt_id, $args );
	}

	/**
	 * Logo column of the clients list.
	 *
	 * @param string[] $columns Columns.
	 * @return string[]
	 */
	public static function client_columns( $columns ) {
		$out = array();
		foreach ( $columns as $key => $label ) {
			if ( 'name' === $key ) {
				$out['projectarium_logo'] = __( 'Logo', 'projectarium' );
			}
			$out[ $key ] = $label;
		}
		return $out;
	}

	/**
	 * Content of the logo column.
	 *
	 * @param string $content Column content.
	 * @param string $column  Column.
	 * @param int    $term_id Term ID.
	 * @return string
	 */
	public static function client_column( $content, $column, $term_id ) {
		if ( 'projectarium_logo' !== $column ) {
			return $content;
		}
		$logo = (int) Fields::get_term( $term_id, Content::CLIENT, 'logo' );
		return $logo ? wp_get_attachment_image( $logo, array( 48, 48 ), false, array( 'style' => 'max-height:48px;width:auto' ) ) : '—';
	}

	/**
	 * Order column of the project types list.
	 *
	 * @param string[] $columns Columns.
	 * @return string[]
	 */
	public static function type_columns( $columns ) {
		$columns['projectarium_order'] = __( 'Order', 'projectarium' );
		return $columns;
	}

	/**
	 * Content of the order column.
	 *
	 * @param string $content Column content.
	 * @param string $column  Column.
	 * @param int    $term_id Term ID.
	 * @return string
	 */
	public static function type_column( $content, $column, $term_id ) {
		return 'projectarium_order' === $column ? (string) (int) Fields::get_term( $term_id, Content::TYPE, 'order' ) : $content;
	}
}
