<?php
/**
 * Settings screen.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium\Admin;

use Ryadel\Projectarium\Content;
use Ryadel\Projectarium\Migration\Jetpack;
use Ryadel\Projectarium\Settings;
use Ryadel\Projectarium\Templates;

defined( 'ABSPATH' ) || exit;

/**
 * Projectarium › Settings: index page, URL bases, uninstall, Jetpack Portfolio migration.
 */
final class Settings_Page {

	/** Page slug. */
	const SLUG = 'projectarium-settings';

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_projectarium_save_settings', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_projectarium_jetpack', array( __CLASS__, 'jetpack' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PROJECTARIUM_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'display_post_states', array( __CLASS__, 'post_states' ), 10, 2 );
	}

	/**
	 * URL of the screen.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'edit.php?post_type=' . Content::POST_TYPE . '&page=' . self::SLUG );
	}

	/**
	 * Adds the screen under the Projectarium menu.
	 *
	 * @return void
	 */
	public static function menu() {
		add_submenu_page(
			'edit.php?post_type=' . Content::POST_TYPE,
			__( 'Projectarium Settings', 'projectarium' ),
			__( 'Settings', 'projectarium' ),
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'projectarium' ) . '</a>' );
		return $links;
	}

	/**
	 * "Portfolio Index" state of the index page in the Pages list.
	 *
	 * @param string[] $states States.
	 * @param \WP_Post $post   Page.
	 * @return string[]
	 */
	public static function post_states( $states, $post ) {
		$page = (int) Settings::get( 'index_page' );
		if ( $page && 'page' === $post->post_type ) {
			$ids = function_exists( 'pll_get_post_translations' ) ? array_map( 'intval', (array) pll_get_post_translations( $page ) ) : array();
			if ( in_array( (int) $post->ID, $ids ? $ids : array( $page ), true ) ) {
				$states['projectarium_index'] = __( 'Portfolio Index', 'projectarium' );
			}
		}
		return $states;
	}

	/**
	 * Prints the screen.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = Settings::all();
		$status   = Jetpack::status();
		$notice   = get_transient( 'projectarium_notice_' . get_current_user_id() );
		delete_transient( 'projectarium_notice_' . get_current_user_id() );
		$home = trailingslashit( home_url() );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Projectarium Settings', 'projectarium' ); ?></h1>
			<?php if ( is_array( $notice ) ) : ?>
				<div class="notice notice-<?php echo esc_attr( $notice['ok'] ? 'success' : 'error' ); ?>">
					<?php foreach ( (array) $notice['messages'] as $message ) : ?>
						<p><?php echo esc_html( $message ); ?></p>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="projectarium_save_settings" />
				<?php wp_nonce_field( 'projectarium_save_settings' ); ?>
				<h2><?php esc_html_e( 'Index and URLs', 'projectarium' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="projectarium-index-page"><?php esc_html_e( 'Index page', 'projectarium' ); ?></label></th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => 'projectarium[index_page]',
									'id'                => 'projectarium-index-page',
									'selected'          => (int) $settings['index_page'],
									'show_option_none'  => esc_html__( '— None (archive of the projects) —', 'projectarium' ),
									'option_none_value' => '0',
									'post_status'       => array( 'publish', 'draft', 'private' ),
								)
							);
							?>
							<p class="description"><?php esc_html_e( 'The page that lists the projects, like the posts page for the blog. With Polylang, each language uses its translation of this page.', 'projectarium' ); ?></p>
						</td>
					</tr>
					<?php
					$bases = array(
						'base'      => __( 'Projects base', 'projectarium' ),
						'type_base' => __( 'Project types base', 'projectarium' ),
						'tag_base'  => __( 'Technologies base', 'projectarium' ),
					);
					foreach ( $bases as $key => $label ) :
						?>
						<tr>
							<th scope="row"><label for="projectarium-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
							<td>
								<code><?php echo esc_html( $home ); ?></code><input name="projectarium[<?php echo esc_attr( $key ); ?>]" id="projectarium-<?php echo esc_attr( $key ); ?>" type="text" class="regular-text code" value="<?php echo esc_attr( $settings[ $key ] ); ?>" /><code>/…/</code>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
				<h2><?php esc_html_e( 'Uninstall', 'projectarium' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Data', 'projectarium' ); ?></th>
						<td>
							<label><input name="projectarium[delete_data]" type="checkbox" value="1" <?php checked( $settings['delete_data'] ); ?> /> <?php esc_html_e( 'Delete every project, project type, technology and client when the plugin is deleted', 'projectarium' ); ?></label>
							<p class="description"><?php esc_html_e( 'Off by default: the projects are content, and stay in the database when the plugin is removed.', 'projectarium' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<h2><?php esc_html_e( 'Theme and templates', 'projectarium' ); ?></h2>
			<?php self::render_templates(); ?>

			<h2><?php esc_html_e( 'Migration from Jetpack Portfolio', 'projectarium' ); ?></h2>
			<?php self::render_jetpack( $status ); ?>
		</div>
		<?php
	}

	/**
	 * Prints the theme section: whether the theme presents the portfolio, and the templates it overrides.
	 *
	 * @return void
	 */
	private static function render_templates() {
		$overrides = Templates::overrides();
		?>
		<p>
			<?php
			if ( current_theme_supports( 'projectarium' ) ) {
				esc_html_e( 'The active theme presents the portfolio itself: the plugin prints nothing on the front end, apart from the blocks you place.', 'projectarium' );
			} else {
				esc_html_e( 'The active theme does not present the portfolio itself: each project shows a details box after its content, and the Projectarium blocks are available.', 'projectarium' );
			}
			?>
		</p>
		<p class="description">
			<?php
			printf(
				/* translators: 1: folder of the plugin templates, 2: folder in the theme. */
				esc_html__( 'To change the HTML of the details box and of the blocks, copy a file from %1$s to %2$s in your theme and edit it.', 'projectarium' ),
				'<code>wp-content/plugins/' . esc_html( basename( dirname( PROJECTARIUM_FILE ) ) ) . '/templates/</code>',
				'<code>projectarium/</code>'
			);
			?>
		</p>
		<?php if ( $overrides ) : ?>
			<table class="widefat striped" style="max-width:60em">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Template', 'projectarium' ); ?></th>
						<th scope="col"><?php esc_html_e( 'File in the theme', 'projectarium' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Version', 'projectarium' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $overrides as $override ) : ?>
						<tr>
							<td><?php echo esc_html( Templates::names()[ $override['name'] ] ); ?></td>
							<td><code><?php echo esc_html( str_replace( wp_normalize_path( get_theme_root() ) . '/', '', wp_normalize_path( $override['path'] ) ) ); ?></code></td>
							<td>
								<?php echo esc_html( '' !== $override['version'] ? $override['version'] : '—' ); ?>
								<?php if ( $override['outdated'] ) : ?>
									<br /><span style="color:#b32d2e">
									<?php
									/* translators: %s: version of the template in the plugin. */
									echo esc_html( sprintf( __( 'Outdated: the plugin has version %s. Compare the two files and update the copy in the theme.', 'projectarium' ), $override['current'] ) );
									?>
									</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<?php
	}

	/**
	 * Prints the migration section.
	 *
	 * @param array $status Migration status.
	 * @return void
	 */
	private static function render_jetpack( array $status ) {
		if ( $status['migrated'] ) {
			echo '<p>' . esc_html(
				sprintf(
					/* translators: 1: date, 2: number of entries. */
					__( 'Migrated on %1$s: %2$d entries.', 'projectarium' ),
					wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $status['migrated']['time'] ),
					count( (array) $status['migrated']['posts'] )
				)
			) . '</p>';
			self::jetpack_form( 'revert', __( 'Revert the migration', 'projectarium' ), true );
			return;
		}
		if ( ! $status['total'] ) {
			echo '<p>' . esc_html__( 'No Jetpack Portfolio entries found.', 'projectarium' ) . '</p>';
			return;
		}
		echo '<p>' . esc_html(
			sprintf(
				/* translators: 1: entries, 2: project types, 3: technologies. */
				__( 'Found %1$d Jetpack Portfolio entries, %2$d project types and %3$d technologies.', 'projectarium' ),
				$status['total'],
				$status['terms']['jetpack-portfolio-type'],
				$status['terms']['jetpack-portfolio-tag']
			)
		) . '</p>';
		echo '<p>' . esc_html__( 'The entries become projects in place: same IDs, same URLs, same translations. The URL bases are set to the ones of Jetpack. Back up the database first.', 'projectarium' ) . '</p>';
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="projectarium_jetpack" />
			<?php wp_nonce_field( 'projectarium_jetpack' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="projectarium-solutions"><?php esc_html_e( 'Custom solutions', 'projectarium' ); ?></label></th>
					<td>
						<input name="solutions" id="projectarium-solutions" type="text" class="regular-text code" value="" />
						<p class="description"><?php esc_html_e( 'Comma-separated slugs of the entries made for clients. The others become products; you can change it later in the editor.', 'projectarium' ); ?></p>
					</td>
				</tr>
				<?php if ( $status['jetpack_active'] ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Jetpack', 'projectarium' ); ?></th>
						<td><label><input name="disable_jetpack" type="checkbox" value="1" /> <?php esc_html_e( 'Turn the Jetpack Portfolio module off', 'projectarium' ); ?></label></td>
					</tr>
				<?php endif; ?>
			</table>
			<p>
				<button type="submit" name="operation" value="dry-run" class="button"><?php esc_html_e( 'Check (dry run)', 'projectarium' ); ?></button>
				<button type="submit" name="operation" value="migrate" class="button button-primary"><?php esc_html_e( 'Migrate', 'projectarium' ); ?></button>
			</p>
		</form>
		<?php
	}

	/**
	 * A one-button form of the migration section.
	 *
	 * @param string $operation Operation.
	 * @param string $label     Button label.
	 * @param bool   $secondary Secondary button.
	 * @return void
	 */
	private static function jetpack_form( $operation, $label, $secondary = false ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="projectarium_jetpack" />
			<input type="hidden" name="operation" value="<?php echo esc_attr( $operation ); ?>" />
			<?php wp_nonce_field( 'projectarium_jetpack' ); ?>
			<?php submit_button( $label, $secondary ? 'secondary' : 'primary', 'submit', false ); ?>
		</form>
		<?php
	}

	/**
	 * Saves the settings form.
	 *
	 * @return void
	 */
	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage these settings.', 'projectarium' ), 403 );
		}
		check_admin_referer( 'projectarium_save_settings' );
		$values                = isset( $_POST['projectarium'] ) && is_array( $_POST['projectarium'] ) ? wp_unslash( $_POST['projectarium'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned by Settings::sanitize().
		$values['delete_data'] = ! empty( $values['delete_data'] );
		Settings::update( Settings::sanitize( $values ) );
		self::notice(
			array(
				'ok'       => true,
				'messages' => array( __( 'Settings saved.', 'projectarium' ) ),
			)
		);
	}

	/**
	 * Runs a migration operation from the screen.
	 *
	 * @return void
	 */
	public static function jetpack() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage these settings.', 'projectarium' ), 403 );
		}
		check_admin_referer( 'projectarium_jetpack' );
		$operation = isset( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : '';
		if ( 'revert' === $operation ) {
			$result = Jetpack::revert();
		} else {
			$solutions = isset( $_POST['solutions'] ) ? sanitize_text_field( wp_unslash( $_POST['solutions'] ) ) : '';
			$result    = Jetpack::migrate(
				array(
					'dry_run'         => 'migrate' !== $operation,
					'solutions'       => array_filter( array_map( 'trim', explode( ',', $solutions ) ) ),
					'disable_jetpack' => ! empty( $_POST['disable_jetpack'] ),
				)
			);
		}
		self::notice( $result );
	}

	/**
	 * Stores a notice for the screen and goes back to it.
	 *
	 * @param array $result { ok, messages }.
	 * @return void
	 */
	private static function notice( array $result ) {
		set_transient( 'projectarium_notice_' . get_current_user_id(), $result, MINUTE_IN_SECONDS );
		wp_safe_redirect( self::url() );
		exit;
	}
}
