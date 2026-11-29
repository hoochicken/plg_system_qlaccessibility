# Changelog

## 1.1.0 – 2026-11-29

- Panel wider (default 26rem instead of 22rem).
- Read aloud: "Read page" and "Read selection" as one button group, "Stop" below; reading speed as a
  button group instead of a select.
- Colors, links and "more": the buttons of a section side by side in one button group.
- Reading ruler removed (params `show_ruler`, `ruler_color`, `ruler_height`) – it made the site unusable.

## 1.0.0 – 2026-11-29

First release. Rebuild of the toolbar of "BarrierFree" (plg_system_barrierfree 2.0.x, Mertsch-Web) as a
native Joomla 6 plugin:

- Same tools: read page / read selection / stop (Web Speech API), reading speed, font size, letter spacing,
  grayscale, invert colors, highlight links, underline links, big cursor, reading ruler; plus "reset all".
- Bootstrap 5 markup (offcanvas, btn, btn-group, form-select); the slide-in is vanilla JS (no Bootstrap JS,
  no jQuery). Layout `tmpl/toolbar.php` can be overridden in the template.
- New params: button size / icon size / offsets in rem, button + icon color (rgb), corner radius, shadow,
  vertical position, panel width and colors, accent color, slide duration, every tool switchable,
  font size range, reading ruler color and height, content area for reading aloud, z-index.
- Removed: the link block to the author's blog, the "premium" activation code, the UI language switch
  (the panel uses the site language, reading aloud the page language), debug mode, Ctrl+R (that is the
  browser's reload).
- Params only via `Parameter\ParameterBag` (typed getters, validated colors, clamped numbers).
- Accessible itself: `aria-expanded`, `aria-pressed`, Escape closes, focus moves into the panel and back,
  `prefers-reduced-motion`.
