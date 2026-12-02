<?php
/**
 * Backdrop Manager catalog component.
 *
 * A "Catalog" submenu page under the Backdrop Manager menu: every
 * Backdrop plugin and theme Benjamin ships, with the latest release
 * version from GitHub, what is installed on this site, and one button
 * per item — Install, Update, or Activate.
 *
 * The list is curated here, not fetched from anywhere: a filterable
 * array, so it can be extended later without touching this file. The
 * release versions come from the GitHub API and are cached for 12
 * hours, so the page does not hit GitHub on every load.
 *
 * Installs and updates use WordPress's own Plugin_Upgrader and
 * Theme_Upgrader with the release zip. A GitHub archive zip unpacks
 * to a `{repo}-{tag}` folder, so the `upgrader_source_selection`
 * filter renames it to the item slug first — the same fix the Update
 * Manager client uses.
 *
 * @package   Backdrop Manager
 * @author    Benjamin Lu <benlumia007@gmail.com>
 * @copyright 2026. Benjamin Lu
 * @license   https://www.gnu.org/licenses/gpl-2.0.html
 * @link      https://github.com/techkodeninja/backdrop-manager
 */

namespace BackdropManager\Catalog;

use Backdrop\Contracts\Bootable;

/**
 * Catalog component.
 *
 * @since  0.1.0
 * @access public
 */
class Component implements Bootable {

	/**
	 * Catalog page hook suffix.
	 *
	 * @since  0.1.0
	 * @access public
	 * @var    string
	 */
	public $catalog_hook = '';

	/**
	 * Slug the current upgrader run is installing or updating.
	 *
	 * The `upgrader_source_selection` filter reads this so it knows
	 * what folder name the unpacked zip should end up with. Set just
	 * before an upgrader run and cleared right after.
	 *
	 * @since  0.1.0
	 * @access protected
	 * @var    string
	 */
	protected $expected_slug = '';

	/**
	 * Sets up the catalog page.
	 *
	 * @since  0.1.0
	 * @access public
	 * @return void
	 */
	public function boot(): void {
		add_action( 'admin_menu', [ $this, 'admin_menu' ], 10 );
	}

	/**
	 * Adds the catalog submenu page.
	 *
	 * @since  0.1.0
	 * @access public
	 * @return void
	 */
	public function admin_menu(): void {

		$this->catalog_hook = add_submenu_page(
			'backdrop-manager',
			esc_html__( 'Catalog', 'backdrop-manager' ),
			esc_html__( 'Catalog', 'backdrop-manager' ),
			'manage_options',
			'backdrop-manager-catalog',
			[ $this, 'catalog_page' ]
		);

		// Install, update, and activate run here, before the page
		// renders, so they can redirect back to the list.
		add_action( "load-{$this->catalog_hook}", [ $this, 'handle_actions' ] );
	}

	/**
	 * The catalog: every Backdrop plugin and theme available to install.
	 *
	 * Keyed by slug (the folder the item installs into, which is the
	 * repo name for every item). Filterable, so the list can grow
	 * without touching this file.
	 *
	 * @since  0.1.0
	 * @access public
	 * @return array[] Each item has slug, name, type, repo, and
	 *                 description keys.
	 */
	public function catalog_items(): array {

		$items = [
			'backdrop-custom-portfolio' => [
				'slug'        => 'backdrop-custom-portfolio',
				'name'        => 'Backdrop Custom Portfolio',
				'type'        => 'plugin',
				'repo'        => 'techkodeninja/backdrop-custom-portfolio',
				'description' => 'A portfolio post type for your work — screenshots, types, and an archive.',
			],
			'backdrop-update-manager'   => [
				'slug'        => 'backdrop-update-manager',
				'name'        => 'Backdrop Update Manager',
				'type'        => 'plugin',
				'repo'        => 'techkodeninja/backdrop-update-manager',
				'description' => 'Updates for your custom themes and plugins, served from your own server.',
			],
			'backdrop-post-type-manager' => [
				'slug'        => 'backdrop-post-type-manager',
				'name'        => 'Backdrop Post Type Manager',
				'type'        => 'plugin',
				'repo'        => 'techkodeninja/backdrop-post-type-manager',
				'description' => 'Create and manage custom post types. Add as many types as you need.',
			],
			'backdrop-manager'          => [
				'slug'        => 'backdrop-manager',
				'name'        => 'Backdrop Manager',
				'type'        => 'plugin',
				'repo'        => 'techkodeninja/backdrop-manager',
				'description' => 'The home for your Backdrop plugins — overview and catalog.',
			],
			'beyond-expectations'       => [
				'slug'        => 'beyond-expectations',
				'name'        => 'Beyond Expectations',
				'type'        => 'theme',
				'repo'        => 'luthemes/beyond-expectations',
				'description' => 'The flagship ClassicPress theme.',
			],
			'amicable'                  => [
				'slug'        => 'amicable',
				'name'        => 'Amicable',
				'type'        => 'theme',
				'repo'        => 'luthemes/amicable',
				'description' => 'A friendly ClassicPress theme.',
			],
			'momentum'                  => [
				'slug'        => 'momentum',
				'name'        => 'Momentum',
				'type'        => 'theme',
				'repo'        => 'backdrop-dev/momentum',
				'description' => 'A starter theme for building Backdrop themes.',
			],
			'workfolio'                 => [
				'slug'        => 'workfolio',
				'name'        => 'Workfolio',
				'type'        => 'theme',
				'repo'        => 'techkodeninja/workfolio',
				'description' => 'A personal site theme.',
			],
		];

		/**
		 * Filters the catalog items.
		 *
		 * @since 0.1.0
		 * @param array[] $items The catalog items, keyed by slug.
		 */
		return apply_filters( 'backdrop_manager_catalog_items', $items );
	}

	/**
	 * Renders the catalog page.
	 *
	 * @since  0.1.0
	 * @access public
	 * @return void
	 */
	public function catalog_page(): void {

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'backdrop-manager' ) );
		}

		$items = $this->catalog_items();

		$this->render_notice();

		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Catalog', 'backdrop-manager' ); ?></h1>

			<p><?php esc_html_e( 'Every Backdrop plugin and theme, ready to install. The latest version comes from the latest GitHub release of each repo.', 'backdrop-manager' ); ?></p>

			<table class="widefat striped">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Item', 'backdrop-manager' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Type', 'backdrop-manager' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Latest', 'backdrop-manager' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Installed', 'backdrop-manager' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'backdrop-manager' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Action', 'backdrop-manager' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $items as $slug => $item ) : ?>
						<?php
						$item['slug'] = $slug;
						$release      = $this->fetch_release( $item['repo'] );
						$installed    = $this->installed_status( $item );
						?>
						<tr>
							<td>
								<strong>
									<?php if ( ! is_wp_error( $release ) && ! empty( $release['url'] ) ) : ?>
										<a href="<?php echo esc_url( $release['url'] ); ?>"><?php echo esc_html( $item['name'] ); ?></a>
									<?php else : ?>
										<?php echo esc_html( $item['name'] ); ?>
									<?php endif; ?>
								</strong>
								<br>
								<span class="description"><?php echo esc_html( $item['description'] ); ?></span>
							</td>
							<td>
								<?php
								if ( 'theme' === $item['type'] ) {
									esc_html_e( 'Theme', 'backdrop-manager' );
								} else {
									esc_html_e( 'Plugin', 'backdrop-manager' );
								}
								?>
							</td>
							<td>
								<?php
								if ( is_wp_error( $release ) ) {
									if ( 'no_release' === $release->get_error_code() ) {
										esc_html_e( 'No release yet', 'backdrop-manager' );
									} else {
										esc_html_e( 'Check failed', 'backdrop-manager' );
									}
								} else {
									echo esc_html( $release['version'] );
								}
								?>
							</td>
							<td>
								<?php
								if ( $installed['installed'] ) {
									echo esc_html( $installed['version'] );
								} else {
									echo '&mdash;';
								}
								?>
							</td>
							<td>
								<?php
								if ( ! $installed['installed'] ) {
									esc_html_e( 'Not installed', 'backdrop-manager' );
								} elseif ( $installed['active'] ) {
									esc_html_e( 'Active', 'backdrop-manager' );
								} else {
									esc_html_e( 'Inactive', 'backdrop-manager' );
								}

								if ( ! is_wp_error( $release ) && $installed['installed'] && '' !== $installed['version'] && version_compare( $release['version'], $installed['version'], '>' ) ) {
									echo '<br><span class="description">' . esc_html__( 'Update available', 'backdrop-manager' ) . '</span>';
								}
								?>
							</td>
							<td><?php $this->render_action( $item, $release, $installed ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Renders the one action button (or label) for a catalog item.
	 *
	 * Not installed with a release: Install. Installed with a newer
	 * release: Update. Installed but inactive: Activate. Installed
	 * and active and up to date: "Active". No release: nothing.
	 *
	 * @since  0.1.0
	 * @access protected
	 * @param  array             $item      The catalog item.
	 * @param  array|\WP_Error   $release   The release, or an error.
	 * @param  array             $installed The installed status.
	 * @return void
	 */
	protected function render_action( $item, $release, $installed ): void {

		if ( is_wp_error( $release ) ) {
			echo '&mdash;';
			return;
		}

		$slug = $item['slug'];

		if ( $installed['installed'] && '' !== $installed['version'] && version_compare( $release['version'], $installed['version'], '>' ) ) {
			$url = wp_nonce_url(
				admin_url( 'admin.php?page=backdrop-manager-catalog&bm_action=update&item=' . $slug ),
				'backdrop_manager_catalog_update_' . $slug
			);

			printf(
				'<a href="%s" class="button">%s</a>',
				esc_url( $url ),
				esc_html__( 'Update', 'backdrop-manager' )
			);

			return;
		}

		if ( $installed['installed'] ) {

			if ( $installed['active'] ) {
				esc_html_e( 'Active', 'backdrop-manager' );
				return;
			}

			$url = wp_nonce_url(
				admin_url( 'admin.php?page=backdrop-manager-catalog&bm_action=activate&item=' . $slug ),
				'backdrop_manager_catalog_activate_' . $slug
			);

			printf(
				'<a href="%s" class="button">%s</a>',
				esc_url( $url ),
				esc_html__( 'Activate', 'backdrop-manager' )
			);

			return;
		}

		$url = wp_nonce_url(
			admin_url( 'admin.php?page=backdrop-manager-catalog&bm_action=install&item=' . $slug ),
			'backdrop_manager_catalog_install_' . $slug
		);

		printf(
			'<a href="%s" class="button button-primary">%s</a>',
			esc_url( $url ),
			esc_html__( 'Install', 'backdrop-manager' )
		);
	}

	/**
	 * Handles the catalog action links: install, update, activate.
	 *
	 * Runs on the catalog page load, before anything renders, so it
	 * can redirect back to the list with a notice.
	 *
	 * @since  0.1.0
	 * @access public
	 * @return void
	 */
	public function handle_actions(): void {

		if ( empty( $_GET['bm_action'] ) || empty( $_GET['item'] ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_GET['bm_action'] ) );
		$slug   = sanitize_key( wp_unslash( $_GET['item'] ) );

		if ( ! in_array( $action, [ 'install', 'update', 'activate' ], true ) ) {
			return;
		}

		check_admin_referer( 'backdrop_manager_catalog_' . $action . '_' . $slug );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'backdrop-manager' ) );
		}

		$items = $this->catalog_items();

		if ( ! isset( $items[ $slug ] ) ) {
			wp_die( esc_html__( 'That catalog item does not exist.', 'backdrop-manager' ) );
		}

		$item      = $items[ $slug ];
		$item['slug'] = $slug;
		$installed = $this->installed_status( $item );

		$notice = 'failed';

		if ( 'activate' === $action ) {

			if ( $installed['active'] ) {
				$notice = 'already-active';
			} elseif ( ! $installed['installed'] ) {
				$notice = 'not-installed';
			} else {
				$notice = $this->activate_item( $item ) ? 'activated' : 'failed';
			}
		} else {

			if ( 'install' === $action && $installed['installed'] ) {
				$notice = 'already-installed';
			} elseif ( 'update' === $action && ! $installed['installed'] ) {
				$notice = 'not-installed';
			} else {
				$release = $this->fetch_release( $item['repo'] );

				if ( is_wp_error( $release ) ) {
					$notice = 'no-release';
				} elseif ( 'install' === $action ) {
					$notice = $this->install_item( $item, $release ) ? 'installed' : 'failed';
				} else {
					$notice = $this->update_item( $item, $release ) ? 'updated' : 'failed';
				}
			}
		}

		wp_safe_redirect( add_query_arg( 'bm_notice', $notice, admin_url( 'admin.php?page=backdrop-manager-catalog' ) ) );
		exit;
	}

	/**
	 * Renders the notice left by a catalog action, if any.
	 *
	 * @since  0.1.0
	 * @access protected
	 * @return void
	 */
	protected function render_notice(): void {

		if ( empty( $_GET['bm_notice'] ) ) {
			return;
		}

		$notice = sanitize_key( wp_unslash( $_GET['bm_notice'] ) );

		$messages = [
			'installed'         => [ 'success', __( 'Installed. Use Activate to turn it on.', 'backdrop-manager' ) ],
			'updated'           => [ 'success', __( 'Updated.', 'backdrop-manager' ) ],
			'activated'         => [ 'success', __( 'Activated.', 'backdrop-manager' ) ],
			'already-installed' => [ 'warning', __( 'That item is already installed.', 'backdrop-manager' ) ],
			'already-active'    => [ 'warning', __( 'That item is already active.', 'backdrop-manager' ) ],
			'not-installed'     => [ 'error', __( 'That item is not installed.', 'backdrop-manager' ) ],
			'no-release'        => [ 'error', __( 'No release is available for that item yet.', 'backdrop-manager' ) ],
			'failed'            => [ 'error', __( 'Something went wrong. See below for the detail.', 'backdrop-manager' ) ],
		];

		if ( ! isset( $messages[ $notice ] ) ) {
			return;
		}

		list( $type, $text ) = $messages[ $notice ];

		printf(
			'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
			esc_attr( $type ),
			esc_html( $text )
		);

		if ( 'failed' === $notice ) {
			$error = get_transient( 'backdrop_manager_catalog_error' );

			if ( is_string( $error ) && '' !== $error ) {
				printf(
					'<div class="notice notice-error"><p>%s</p></div>',
					esc_html( $error )
				);
			}

			delete_transient( 'backdrop_manager_catalog_error' );
		}
	}

	/**
	 * Finds the latest release of a repo on GitHub.
	 *
	 * Cached in a transient for 12 hours, so the catalog page does
	 * not hit the GitHub API on every load. A repo with no releases
	 * is cached too (as "no release"), so it is not re-checked every
	 * load either. Other failures are not cached.
	 *
	 * @since  0.1.0
	 * @access public
	 * @param  string $repo The repo as "owner/repo".
	 * @return array|\WP_Error The release (version, package, url), or
	 *                         an error. 'no_release' when the repo has
	 *                         no releases yet.
	 */
	public function fetch_release( $repo ) {

		$parts = explode( '/', $repo, 2 );
		$owner = isset( $parts[0] ) ? $parts[0] : '';
		$name  = isset( $parts[1] ) ? $parts[1] : '';

		if ( '' === $owner || '' === $name ) {
			return new \WP_Error( 'invalid_repo', __( 'That repo does not look like owner/repo.', 'backdrop-manager' ) );
		}

		$key    = 'backdrop_manager_release_' . sanitize_key( $owner ) . '_' . sanitize_key( $name );
		$cached = get_transient( $key );

		if ( false !== $cached ) {
			if ( isset( $cached['version'] ) && false === $cached['version'] ) {
				return new \WP_Error( 'no_release', __( 'No release found for this repo yet.', 'backdrop-manager' ) );
			}

			return $cached;
		}

		$response = wp_remote_get(
			'https://api.github.com/repos/' . $owner . '/' . $name . '/releases/latest',
			[
				'timeout' => 15,
				'headers' => [
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'Backdrop-Manager/0.1.0',
				],
			]
		);

		if ( is_wp_error( $response ) ) {
			return new \WP_Error( 'github_unreachable', __( 'GitHub could not be reached. Check the connection and try again.', 'backdrop-manager' ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( 404 === $code ) {
			set_transient( $key, [ 'version' => false ], 12 * HOUR_IN_SECONDS );

			return new \WP_Error( 'no_release', __( 'No release found for this repo yet.', 'backdrop-manager' ) );
		}

		if ( 200 !== $code ) {
			return new \WP_Error(
				'github_error',
				sprintf(
					/* translators: %s: HTTP status code. */
					__( 'GitHub returned an error (HTTP %s). Try again.', 'backdrop-manager' ),
					$code
				)
			);
		}

		$release = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $release ) || empty( $release['tag_name'] ) ) {
			return new \WP_Error( 'github_error', __( 'GitHub returned a release without a version. Try again.', 'backdrop-manager' ) );
		}

		$tag     = $release['tag_name'];
		$version = ( 0 === strpos( $tag, 'v' ) ) ? substr( $tag, 1 ) : $tag;

		// The release zip if the release ships one, else the tag
		// archive. The release zips are built by each repo's export
		// script and already carry the right folder name.
		$package = 'https://github.com/' . $owner . '/' . $name . '/archive/refs/tags/' . rawurlencode( $tag ) . '.zip';

		if ( ! empty( $release['assets'] ) && is_array( $release['assets'] ) ) {
			foreach ( $release['assets'] as $asset ) {
				if ( ! empty( $asset['name'] ) && '.zip' === strtolower( substr( $asset['name'], -4 ) ) && ! empty( $asset['browser_download_url'] ) ) {
					$package = $asset['browser_download_url'];
					break;
				}
			}
		}

		$data = [
			'version' => $version,
			'package' => $package,
			'url'     => isset( $release['html_url'] ) ? $release['html_url'] : '',
		];

		set_transient( $key, $data, 12 * HOUR_IN_SECONDS );

		return $data;
	}

	/**
	 * Finds what version of a catalog item is installed, if any.
	 *
	 * Plugins are found by folder name (any main file inside a folder
	 * named after the slug counts); themes by stylesheet.
	 *
	 * @since  0.1.0
	 * @access protected
	 * @param  array $item The catalog item.
	 * @return array installed, version, active, and file (plugins)
	 *               keys.
	 */
	protected function installed_status( $item ): array {

		if ( 'theme' === $item['type'] ) {
			$themes = wp_get_themes();

			if ( ! isset( $themes[ $item['slug'] ] ) ) {
				return [
					'installed' => false,
					'version'   => '',
					'active'    => false,
					'file'      => '',
				];
			}

			$theme = $themes[ $item['slug'] ];

			return [
				'installed' => true,
				'version'   => (string) $theme->get( 'Version' ),
				'active'    => get_stylesheet() === $item['slug'],
				'file'      => '',
			];
		}

		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		foreach ( get_plugins() as $file => $data ) {
			$folder = dirname( $file );

			// Dev installs live in a "{slug}-develop" folder; they are
			// the same plugin, so they count as installed too.
			if ( $folder === $item['slug'] || $folder === $item['slug'] . '-develop' || ( '.' === $folder && basename( $file, '.php' ) === $item['slug'] ) ) {
				return [
					'installed' => true,
					'version'   => (string) $data['Version'],
					'active'    => is_plugin_active( $file ),
					'file'      => $file,
				];
			}
		}

		return [
			'installed' => false,
			'version'   => '',
			'active'    => false,
			'file'      => '',
		];
	}

	/**
	 * Activates an installed catalog item.
	 *
	 * Plugins use the standard activation; themes switch to the item
	 * with switch_theme().
	 *
	 * @since  0.1.0
	 * @access protected
	 * @param  array $item The catalog item.
	 * @return bool True when the item ends up active.
	 */
	protected function activate_item( $item ): bool {

		if ( 'theme' === $item['type'] ) {
			if ( ! current_user_can( 'switch_themes' ) ) {
				return false;
			}

			switch_theme( $item['slug'] );

			return get_stylesheet() === $item['slug'];
		}

		if ( ! current_user_can( 'activate_plugins' ) ) {
			return false;
		}

		if ( ! function_exists( 'activate_plugin' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$status = $this->installed_status( $item );

		if ( ! $status['installed'] || '' === $status['file'] ) {
			return false;
		}

		$result = activate_plugin( $status['file'] );

		return ! is_wp_error( $result );
	}

	/**
	 * Installs a catalog item from its release zip.
	 *
	 * Does not activate afterwards: the list then shows an Activate
	 * button for it instead.
	 *
	 * @since  0.1.0
	 * @access protected
	 * @param  array $item    The catalog item.
	 * @param  array $release The release (version, package, url).
	 * @return bool True when the install succeeded.
	 */
	protected function install_item( $item, $release ): bool {

		if ( ! $this->can_install( $item ) ) {
			return false;
		}

		$this->require_upgrader();

		$skin = new \Automatic_Upgrader_Skin();

		$this->expected_slug = $item['slug'];
		add_filter( 'upgrader_source_selection', [ $this, 'fix_source_folder' ], 10, 4 );

		if ( 'theme' === $item['type'] ) {
			$upgrader = new \Theme_Upgrader( $skin );
			$result   = $upgrader->install( $release['package'] );
		} else {
			$upgrader = new \Plugin_Upgrader( $skin );
			$result   = $upgrader->install( $release['package'] );
		}

		remove_filter( 'upgrader_source_selection', [ $this, 'fix_source_folder' ], 10 );
		$this->expected_slug = '';

		if ( ! $result || is_wp_error( $result ) ) {
			$this->store_upgrader_error( $skin, $result );
			return false;
		}

		return true;
	}

	/**
	 * Updates an installed catalog item to its latest release.
	 *
	 * The upgraders take their package from the update transients,
	 * not from a URL, so the release is injected there first and the
	 * original transient put back afterwards when the update fails.
	 * On success the upgrader clears the update cache itself, so
	 * nothing is put back.
	 *
	 * @since  0.1.0
	 * @access protected
	 * @param  array $item    The catalog item.
	 * @param  array $release The release (version, package, url).
	 * @return bool True when the update succeeded.
	 */
	protected function update_item( $item, $release ): bool {

		if ( ! $this->can_install( $item ) ) {
			return false;
		}

		$status = $this->installed_status( $item );

		if ( ! $status['installed'] ) {
			return false;
		}

		$this->require_upgrader();

		if ( 'theme' === $item['type'] ) {
			$transient = 'update_themes';
			$key       = $item['slug'];
			$entry     = (object) [
				'theme'       => $item['slug'],
				'new_version' => $release['version'],
				'package'     => $release['package'],
				'url'         => $release['url'],
			];
		} else {
			$transient = 'update_plugins';
			$key       = $status['file'];
			$entry     = (object) [
				'slug'        => $item['slug'],
				'plugin'      => $status['file'],
				'new_version' => $release['version'],
				'package'     => $release['package'],
				'url'         => $release['url'],
			];
		}

		$original = get_site_transient( $transient );

		$current = is_object( $original ) ? $original : new \stdClass();

		if ( ! isset( $current->response ) || ! is_array( $current->response ) ) {
			$current->response = [];
		}

		$current->response[ $key ] = $entry;
		set_site_transient( $transient, $current );

		$skin = new \Automatic_Upgrader_Skin();

		$this->expected_slug = $item['slug'];
		add_filter( 'upgrader_source_selection', [ $this, 'fix_source_folder' ], 10, 4 );

		if ( 'theme' === $item['type'] ) {
			$upgrader = new \Theme_Upgrader( $skin );
			$result   = $upgrader->upgrade( $item['slug'] );
		} else {
			$upgrader = new \Plugin_Upgrader( $skin );
			$result   = $upgrader->upgrade( $status['file'] );
		}

		remove_filter( 'upgrader_source_selection', [ $this, 'fix_source_folder' ], 10 );
		$this->expected_slug = '';

		if ( ! $result || is_wp_error( $result ) ) {
			$this->store_upgrader_error( $skin, $result );

			// Put the update check back the way it was, so the
			// injected entry does not linger as an offered update.
			if ( false === $original ) {
				delete_site_transient( $transient );
			} else {
				set_site_transient( $transient, $original );
			}

			return false;
		}

		return true;
	}

	/**
	 * Whether the current user may install this kind of item.
	 *
	 * @since  0.1.0
	 * @access protected
	 * @param  array $item The catalog item.
	 * @return bool
	 */
	protected function can_install( $item ): bool {
		return current_user_can( 'theme' === $item['type'] ? 'install_themes' : 'install_plugins' );
	}

	/**
	 * Loads the upgrader classes.
	 *
	 * @since  0.1.0
	 * @access protected
	 * @return void
	 */
	protected function require_upgrader(): void {
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader-skins.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}

	/**
	 * Saves an upgrader failure for the notice on the next page load.
	 *
	 * @since  0.1.0
	 * @access protected
	 * @param  \Automatic_Upgrader_Skin $skin   The upgrader skin.
	 * @param  mixed                    $result The upgrader result.
	 * @return void
	 */
	protected function store_upgrader_error( $skin, $result ): void {

		$message = '';

		if ( is_wp_error( $result ) ) {
			$message = $result->get_error_message();
		} elseif ( is_object( $skin ) && method_exists( $skin, 'get_errors' ) ) {
			$errors = $skin->get_errors();

			if ( is_wp_error( $errors ) ) {
				$message = $errors->get_error_message();
			}
		}

		if ( '' === $message ) {
			$message = __( 'The install did not complete. The server may not allow direct file writes.', 'backdrop-manager' );
		}

		set_transient( 'backdrop_manager_catalog_error', $message, 5 * MINUTE_IN_SECONDS );
	}

	/**
	 * Renames an unpacked zip folder to the item slug when needed.
	 *
	 * A GitHub archive zip unpacks to a `{repo}-{tag}` folder; the
	 * release zips already carry the right folder name and are left
	 * alone. Only a folder that starts with `{slug}-` is renamed.
	 *
	 * @since  0.1.0
	 * @access public
	 * @param  string $source        Path to the unpacked package.
	 * @param  string $remote_source Remote path (unused).
	 * @param  object $upgrader      The upgrader (unused).
	 * @param  array  $hook_extra    Extra data (unused).
	 * @return string|\WP_Error The (possibly renamed) source path.
	 */
	public function fix_source_folder( $source, $remote_source, $upgrader, $hook_extra ) {

		$expected = $this->expected_slug;

		if ( '' === $expected ) {
			return $source;
		}

		$folder = basename( untrailingslashit( $source ) );

		if ( $folder === $expected ) {
			return $source;
		}

		if ( 0 !== strpos( $folder, $expected . '-' ) ) {
			return $source;
		}

		$new_source = trailingslashit( dirname( untrailingslashit( $source ) ) ) . $expected . '/';

		global $wp_filesystem;

		if ( is_object( $wp_filesystem ) && method_exists( $wp_filesystem, 'move' ) ) {
			if ( $wp_filesystem->move( $source, $new_source, true ) ) {
				return $new_source;
			}
		} elseif ( @rename( untrailingslashit( $source ), untrailingslashit( $new_source ) ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			return $new_source;
		}

		return new \WP_Error(
			'backdrop_manager_rename_failed',
			__( 'Could not rename the update folder to match the theme or plugin slug.', 'backdrop-manager' )
		);
	}
}
