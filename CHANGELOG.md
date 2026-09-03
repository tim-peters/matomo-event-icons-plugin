# Changelog

## Unreleased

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
