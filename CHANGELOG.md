# Changelog

## 2.0.0

- Compatible with Matomo 6 (requires Matomo >=6.0.0-b1,<7.0.0-b1 and PHP 8.1 or newer)
- JSON controller actions use Matomo 6's `#[JsonResponse]` attribute
- Includes the security fixes of 1.0.4
- Matomo 5 is supported by the 1.x versions (branch `5.x-dev`)

## 1.0.4

Security fixes – updating is recommended.

- `EventIcons.setIconMapping` now requires super user access; previously any user could overwrite the global icon mapping through the HTTP API
- `EventIcons.getDetectedEventTypes` now requires view access to the requested website
- `EventIcons.getIconMapping` now requires view access to at least one website
- `EventIcons.getVisitActionTimes` only returns actions of visits that belong to the requested website
- Removed the debug API method `EventIcons.debugTest`, which exposed event data of any website
- The settings page no longer returns a stack trace when event detection fails
- Saving the settings page now drops invalid entries and icon names that are not bundled with the plugin
- Action times in the Live widget tooltip now also load for users without super user access

## 1.0.3

- Icons are served as static SVG files (`icons/material/`) instead of one PHP request per icon – opening the icon picker no longer fires 2,000+ server-side requests
- Icon picker: lazy image loading and debounced search input
- New `scripts/generate-icons.php` to regenerate static SVGs from `material-paths.json` (`--prune` removes orphaned files)

## 1.0.2

- Cmd-/Alt-click an event icon to copy its tooltip text instead of opening the linked page

## 1.0.0

Initial release.

- Replace generic event icons with Material Design icons in Visitor Log and Live widget
- Settings page with icon picker, bulk assign, and auto-detection of event types
- 2,100+ Material Design icons bundled as compact JSON
- Per-website detection, global icon mapping
- MutationObserver-based dynamic DOM handling
- German and English translations
