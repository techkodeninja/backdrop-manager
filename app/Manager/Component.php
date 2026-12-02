<?php
/**
 * Backdrop Manager component.
 *
 * The top-level "Backdrop Manager" admin menu and its overview page: a
 * list of every Backdrop plugin installed on the site. This plugin owns
 * the menu and nothing else — it does not register screens for other
 * plugins.
 *
 * Future nesting contract (see readme.md): another Backdrop plugin nests
 * its own screen under this menu with
 * `add_submenu_page( 'backdrop-manager', ... )`, but only when this
 * plugin is active — check `defined( 'BACKDROP_MANAGER_VERSION' )`.
 * When this plugin is not active, the other plugin keeps its own
 * top-level menu instead, so nothing breaks on sites without it.
 *
 * @package   Backdrop Manager
 * @author    Benjamin Lu <benlumia007@gmail.com>
 * @copyright 2026. Benjamin Lu
 * @license   https://www.gnu.org/licenses/gpl-2.0.html
 * @link      https://github.com/techkodeninja/backdrop-manager
 */

namespace BackdropManager\Manager;

use Backdrop\Contracts\Bootable;

/**
 * Manager component.
 *
 * @since  0.1.0
 * @access public
 */
class Component implements Bootable {

	/**
	 * Top-level menu hook suffix.
	 *
	 * @since  0.1.0
	 * @access public
	 * @var    string
	 */
	public $menu_hook = '';

	/**
	 * Sets up the Backdrop Manager menu and the overview page.
	 *
	 * @since  0.1.0
	 * @access public
	 * @return void
	 */
	public function boot(): void {
		add_action( 'admin_menu', [ $this, 'admin_menu' ], 9 );
	}

	/**
	 * Adds the top-level menu and the overview page.
	 *
	 * @since  0.1.0
	 * @access public
	 * @return void
	 */
	public function admin_menu(): void {

		// The top-level page is the overview.
		$this->menu_hook = add_menu_page(
			esc_html__( 'Backdrop Manager', 'backdrop-manager' ),
			esc_html__( 'Backdrop Manager', 'backdrop-manager' ),
			'manage_options',
			'backdrop-manager',
			[ $this, 'overview_page' ],
			'dashicons-networking'
		);

		// The overview again as the first submenu, so it appears in the
		// submenu as well as the top-level menu.
		add_submenu_page(
			'backdrop-manager',
			esc_html__( 'Backdrop Manager', 'backdrop-manager' ),
			esc_html__( 'Overview', 'backdrop-manager' ),
			'manage_options',
			'backdrop-manager',
			[ $this, 'overview_page' ]
		);
	}

	/**
	 * Renders the overview page: every Backdrop plugin on the site.
	 *
	 * @since  0.1.0
	 * @access public
	 * @return void
	 */
	public function overview_page(): void {

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'backdrop-manager' ) );
		}

		$plugins = $this->backdrop_plugins();

		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Backdrop Manager', 'backdrop-manager' ); ?></h1>

			<p><?php esc_html_e( 'Backdrop Manager is the home for your Backdrop plugins. The plugins below are the ones installed on this site.', 'backdrop-manager' ); ?></p>

			<?php if ( empty( $plugins ) ) : ?>
				<p><?php esc_html_e( 'No Backdrop plugins were found on this site.', 'backdrop-manager' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Plugin', 'backdrop-manager' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Version', 'backdrop-manager' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Status', 'backdrop-manager' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $plugins as $plugin ) : ?>
							<tr>
								<td><?php echo esc_html( $plugin['name'] ); ?></td>
								<td><?php echo esc_html( $plugin['version'] ); ?></td>
								<td>
									<?php
									if ( $plugin['active'] ) {
										esc_html_e( 'Active', 'backdrop-manager' );
									} else {
										esc_html_e( 'Inactive', 'backdrop-manager' );
									}
									?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Finds the Backdrop plugins installed on the site.
	 *
	 * A plugin counts when its Name starts with "Backdrop". Nothing is
	 * hardcoded: any plugin with a Backdrop name shows up, active or not.
	 *
	 * @since  0.1.0
	 * @access protected
	 * @return array[] Each item has name, version, and active keys,
	 *                 sorted by name.
	 */
	protected function backdrop_plugins(): array {

		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$found = [];

		foreach ( get_plugins() as $file => $data ) {

			if ( 0 !== strpos( $data['Name'], 'Backdrop' ) ) {
				continue;
			}

			$found[] = [
				'name'    => $data['Name'],
				'version' => $data['Version'],
				'active'  => is_plugin_active( $file ),
			];
		}

		usort( $found, function( $a, $b ) {
			return strcmp( $a['name'], $b['name'] );
		} );

		return $found;
	}
}
