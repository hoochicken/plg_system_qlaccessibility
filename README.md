# plg_system_qlaccessibility

Joomla 6 system plugin: an accessibility toolbar on every page of the site. A button (position, size and
colors configurable) slides in a panel with:

- **Read aloud**: whole page (content area only), selected text, stop; reading speed
- **Font size** (range and step configurable), **letter spacing**
- **Grayscale**, **invert colors** (photos and videos stay natural)
- **Highlight links**, **underline links**
- **Big cursor**, **reading ruler** (follows the mouse)
- **Reset all**

The visitor's choices are kept in the browser (localStorage) and applied on every page before it is drawn.

## Requirements

Joomla 6, PHP 8.3+. The panel uses Bootstrap 5 classes: the template has to bring Bootstrap 5 CSS
(Cassiopeia does) – otherwise switch on "Load Bootstrap CSS".

## Settings

| Tab | Params |
|---|---|
| Basic | position left/right, top/middle/bottom, distances (rem), z-index, load Bootstrap CSS |
| Button | size (rem), button color, icon color (rgb), corner radius, shadow, label, icon (SVG, emoji or own image), icon size (rem) |
| Panel | width (rem), background, text color, accent color + text on accent, slide duration, close on click outside |
| Tools | every tool on/off, reading speed, content area (CSS selector), font size min/max/step, ruler color/height |

## Template override

Copy `plugins/system/qlaccessibility/tmpl/toolbar.php` to `templates/<template>/html/plg_system_qlaccessibility/toolbar.php`.
Keep the `data-qla-*` attributes and the classes `qla-root`, `qla-toggle`, `qla-panel`, `qla-ruler` – the script uses them.

## Development

See `CLAUDE.md`. Tests: `scripts/test.sh plg_system_qlaccessibility` in ql-extensions.
