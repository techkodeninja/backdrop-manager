=== Backdrop Manager ===
Contributors:      techkodeninja
Tags:              manager, backdrop, plugins, classicpress
Requires at least: 2.0
Tested up to:      2.7
Requires PHP:      7.4
Stable tag:        0.1.0
License:           GPLv2 or later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

The home for your Backdrop plugins. One admin menu with an overview of every Backdrop plugin on the site and a catalog to install them.

== Description ==

Backdrop Manager is the home for your Backdrop plugins. It adds one top-level admin menu — Backdrop Manager — with an overview page listing every Backdrop plugin installed on the site: name, version, and whether it is active.

The list is found, not written by hand: any installed plugin whose Name starts with "Backdrop" shows up, including this plugin itself. Nothing else is listed, and nothing on the page changes any plugin. There is no settings page and no content to manage. It runs on the Backdrop framework 2.0, bundled with the plugin and shared with the active theme when one is present.

The Catalog page lists every Backdrop plugin and theme — Backdrop Custom Portfolio, Update Manager, Post Type Manager, Manager itself, and the Beyond Expectations, Amicable, Momentum, and Workfolio themes — with the latest release version from each repo's latest GitHub release, what version (if any) is installed here, and one button per item: Install, Update, or Activate. Release versions are cached for 12 hours.

Other Backdrop plugins will nest their own admin screens under this menu later. They are not wired in yet: this version adds no submenu for any other plugin and changes no other plugin's code.

== Installation ==

1. Upload the `backdrop-manager` folder to your `/wp-content/plugins/` directory.
2. Activate the plugin through the Plugins screen.
3. Go to Backdrop Manager in the admin menu to see the overview.

If the plugin was installed from the repo rather than a release zip, run `composer install` in the plugin folder first: the framework lives in `vendor/`, which is not in the repo.

== Frequently Asked Questions ==

= How do other plugins nest under Backdrop Manager? =

They will use `add_submenu_page( 'backdrop-manager', ... )`, but only when this plugin is active — the check is `defined( 'BACKDROP_MANAGER_VERSION' )`. When this plugin is not active, the other plugin keeps its own top-level menu instead, so nothing breaks on sites without Backdrop Manager. That wiring is not built yet.

= Why does the overview list this plugin itself? =

Because its Name starts with "Backdrop", like every other plugin in the suite. The list is generic: it shows any installed plugin with a Backdrop name, active or not.

== Changelog ==

= 0.1.0 =
* Initial release. One top-level "Backdrop Manager" admin menu with an overview page listing every Backdrop plugin installed on the site (name, version, active or inactive). Runs on the Backdrop framework 2.0.
* A Catalog page listing every Backdrop plugin and theme with its latest GitHub release, installed version, and one button per item: Install, Update, or Activate. Release versions are cached for 12 hours.
* No other plugin is wired in yet: the menu, overview, and catalog are this plugin's only screens. Other Backdrop plugins will nest under it later, using the contract in the readme.
