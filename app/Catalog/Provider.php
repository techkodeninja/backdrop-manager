<?php
/**
 * Catalog service provider.
 *
 * @package   Backdrop Manager
 * @author    Benjamin Lu <benlumia007@gmail.com>
 * @copyright 2026. Benjamin Lu
 * @license   https://www.gnu.org/licenses/gpl-2.0.html
 * @link      https://github.com/techkodeninja/backdrop-manager
 */

namespace BackdropManager\Catalog;

use Backdrop\Core\ServiceProvider;

/**
 * Catalog provider.
 *
 * @since  0.1.0
 * @access public
 */
class Provider extends ServiceProvider {

	/**
	 * Binds the catalog to the container.
	 *
	 * @since  0.1.0
	 * @access public
	 * @return void
	 */
	public function register(): void {
		$this->app->singleton( 'backdrop-manager/catalog', Component::class );
	}

	/**
	 * Boots the catalog.
	 *
	 * @since  0.1.0
	 * @access public
	 * @return void
	 */
	public function boot(): void {
		$this->app->resolve( 'backdrop-manager/catalog' )->boot();
	}
}
