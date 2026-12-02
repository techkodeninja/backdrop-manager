# Backdrop Manager

The home for your Backdrop plugins. One top-level admin menu — **Backdrop Manager** — with an overview page listing every Backdrop plugin installed on the site: name, version, and whether it is active.

The list is found, not written by hand: any installed plugin whose Name starts with "Backdrop" shows up. That includes this plugin itself. Nothing else is listed, and nothing on the page changes any plugin.

## Install

1. Upload the `backdrop-manager` folder to your `/wp-content/plugins/` directory.
2. Activate the plugin through the Plugins screen.
3. Go to **Backdrop Manager** in the admin menu to see the overview.

If the plugin was installed from the repo rather than a release zip, run `composer install` in the plugin folder first (the framework lives in `vendor/`, which is not in the repo).

## The overview page

One table, three columns: Plugin, Version, Status (Active or Inactive), sorted by name. There is no settings page and no content to manage — the page only reads the installed plugins list.

## Nesting other plugins under Backdrop Manager

Other Backdrop plugins will nest their own admin screens under this menu later. They are not wired in yet — this version adds no submenu for any other plugin and changes no other plugin's code.

The contract, for when that work happens:

- The parent menu slug is `backdrop-manager`. Another plugin adds its screen with `add_submenu_page( 'backdrop-manager', ... )`.
- It only does that when this plugin is active. The check is `defined( 'BACKDROP_MANAGER_VERSION' )` — the constant this plugin's main file defines.
- When this plugin is not active, the other plugin keeps its own top-level menu instead, so nothing breaks on sites without Backdrop Manager.
