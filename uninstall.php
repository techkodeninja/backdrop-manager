<?php
/**
 * Uninstall Backdrop Manager.
 *
 * @package Backdrop_Manager
 */

// If uninstall is not called from ClassicPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Version 0.1.0 stores no options. The catalog caches GitHub release
// versions in transients, which expire on their own — nothing to delete.
