<?php
/**
 * Plugin Name:       Backdrop Manager
 * Plugin URI:        https://github.com/techkodeninja/backdrop-manager
 * Description:       The home for your Backdrop plugins. One admin menu with an overview of every Backdrop plugin on the site and a catalog to install them; other Backdrop plugins will nest their own screens under it.
 * Version:           0.1.0
 * Requires CP:       2.0
 * Requires PHP:      7.4
 * Author:            Benjamin Lu
 * Author URI:        https://luthemes.com/
 * License:           GPL-2.0+
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       backdrop-manager
 * Domain Path:       /languages
 *
 * @package Backdrop_Manager
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BACKDROP_MANAGER_VERSION', '0.1.0' );
define( 'BACKDROP_MANAGER_FILE', __FILE__ );
define( 'BACKDROP_MANAGER_DIR', plugin_dir_path( __FILE__ ) );
define( 'BACKDROP_MANAGER_URL', plugin_dir_url( __FILE__ ) );

/**
 * Load the plugin text domain.
 */
function backdrop_manager_load_textdomain() {
	load_plugin_textdomain( 'backdrop-manager', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}

add_action( 'plugins_loaded', 'backdrop_manager_load_textdomain' );

/**
 * Bootstrap the Backdrop framework.
 *
 * The plugin bundles Backdrop framework 2.0 in `vendor/`. Loading a second
 * copy alongside a theme's copy fatals, so the bundled copy is only loaded
 * when no framework is already present. A Backdrop theme loads its own
 * framework in functions.php, before `after_setup_theme` runs, so by the
 * time this runs the theme's copy is already there and this plugin reuses
 * it — one application per request.
 *
 * Runs late (priority 20) so a Backdrop theme has already booted its
 * application when there is one. If `after_setup_theme` has already fired
 * (for example, while the plugin is being activated), bootstrap right away.
 */
if ( did_action( 'after_setup_theme' ) ) {
	backdrop_manager_bootstrap();
} else {
	add_action( 'after_setup_theme', 'backdrop_manager_bootstrap', 20 );
}

function backdrop_manager_bootstrap(): void {

	// A framework is already loaded (the active theme's). Use it and
	// never touch the bundled copy.
	if ( class_exists( 'Backdrop\Core\Application' ) ) {
		backdrop_manager_register_autoloader();
	} else {
		// No theme framework: fall back to the bundled copy.
		$manager_autoload = plugin_dir_path( __FILE__ ) . 'vendor/autoload.php';

		if ( ! file_exists( $manager_autoload ) ) {
			add_action( 'admin_notices', function() {
				// Make sure the string is translated even if this runs
				// before the text domain loads on init.
				backdrop_manager_load_textdomain();

				printf(
					'<div class="notice notice-error"><p>%s</p></div>',
					esc_html__( 'Backdrop Manager is missing its dependencies. Run "composer install" in the plugin folder, or install a release ZIP.', 'backdrop-manager' )
				);
			} );

			return;
		}

		require_once $manager_autoload;
	}

	$manager = function_exists( 'Backdrop\booted' ) && Backdrop\booted() ? Backdrop\app() : new Backdrop\Core\Application();

	// The overview page only exists in the admin.
	if ( is_admin() ) {
		$manager->provider( BackdropManager\Manager\Provider::class );
		$manager->provider( BackdropManager\Catalog\Provider::class );
	}

	do_action( 'backdrop-manager/bootstrap', $manager );

	$manager->boot();
}

/**
 * Registers a PSR-4 autoloader for the plugin's own classes (`BackdropManager\`).
 *
 * Used when the theme's framework is reused, so the bundled autoloader — which
 * would also load the bundled framework — is never required.
 */
function backdrop_manager_register_autoloader(): void {

	spl_autoload_register( function( $class ) {

		if ( 0 !== strpos( $class, 'BackdropManager\\' ) ) {
			return;
		}

		$file = plugin_dir_path( __FILE__ ) . 'app/' . str_replace( '\\', '/', substr( $class, 16 ) ) . '.php';

		if ( file_exists( $file ) ) {
			require $file;
		}
	} );
}
