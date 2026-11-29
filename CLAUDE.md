# plg_system_qlaccessibility – notes for Claude

System plugin: accessibility toolbar on the site. User docs `README.md`, history `CHANGELOG.md`.
Rebuild of `plugins/system/barrierfree` (third party, Mertsch-Web) on carolushaus – same tools, more params,
no blog link.

## Structure

- `services/provider.php`, namespace `Hoochicken\Plugin\System\Qlaccessibility`.
- `src/Extension/Qlaccessibility.php`: subscriber. `onBeforeCompileHead` → assets (WebAssetManager,
  `media/joomla.asset.json`), params as CSS variables (inline style) and script options
  (`Joomla.getOptions('plg_system_qlaccessibility')`); `onAfterRender` → layout `tmpl/toolbar.php` before
  the last `</body>`. Only site + HTML + not `tmpl=component` + at least one tool on.
- `src/Parameter/ParameterBag.php`: **the only place that reads params**. Getter `get<CamelCase(param)>(<manifest default>)`.
  Colors: hex or rgb()/rgba() (channels ≤ 255), anything else → default. Numbers clamped.
- `src/Helper/Style.php`: params → `--qla-*` custom properties; the CSS uses only these variables.
- `tmpl/toolbar.php`: Bootstrap 5 offcanvas markup; `data-qla-toggle` / `data-qla-action` / `data-qla-value`.
- `media/js/qlaccessibility.js`: vanilla JS, loaded in head **without defer** (applies stored settings to
  `<html>` before the first paint). Slide-in by toggling Bootstrap's `showing` / `show` / `hiding` classes.
  Settings in localStorage key `qlaccessibility`; effects = classes `qla-*` on `<html>`.
- `media/css/qlaccessibility.css`: toolbar look + page effects.

## Tests

`scripts/test.sh plg_system_qlaccessibility` (ql-extensions): ParameterBagTest, StyleTest, PackageTest
(manifest ↔ files/media/asset registry, every field has a getter **with the manifest default**, list options
accepted, language keys of manifest/src/tmpl translated in en-GB + de-DE, `_jupdate`, lint).
JS: `docker.exe run --rm -v "$(wslpath -w media/js):/js:ro" node:22-alpine node --check /js/qlaccessibility.js`.

## Release

Version in `qlaccessibility.xml`, `_jupdate/plg_system_qlaccessibility.xml` and `media/joomla.asset.json`
(PackageTest checks all three), CHANGELOG entry, tag `vX.Y.Z`.
