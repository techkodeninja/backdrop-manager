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

// Version 0.1.0 stores nothing: no options, no transients, nothing to
// delete. The overview page only reads the installed plugins list.
