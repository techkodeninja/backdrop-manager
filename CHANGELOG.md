# Changelog

## 0.1.0 - 2026-12-02

- Initial release. One top-level "Backdrop Manager" admin menu with an overview page listing every Backdrop plugin installed on the site (name, version, active or inactive). Runs on the Backdrop framework 2.0.
- A Catalog page listing every Backdrop plugin and theme with its latest GitHub release, installed version, and one button per item: Install, Update, or Activate. Release versions are cached for 12 hours.
- No other plugin is wired in yet: the menu, overview, and catalog are this plugin's only screens. Other Backdrop plugins will nest under it later, using the contract in the readme.
