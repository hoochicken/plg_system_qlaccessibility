<?php

/**
 * @package        plg_system_qlaccessibility
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\System\Qlaccessibility\Parameter;

use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Typed access to the plugin params – the only place that reads the Registry.
 * One getter per manifest field, the default argument is the manifest default; values outside the allowed
 * options / range fall back to the default (lists, colors) or are clamped (numbers).
 * New field in the manifest → new getter here (PackageTest checks it).
 */
final class ParameterBag
{
    public const POSITION_LEFT = 'left';
    public const POSITION_RIGHT = 'right';
    public const POSITIONS = [self::POSITION_LEFT, self::POSITION_RIGHT];

    public const VERTICAL_TOP = 'top';
    public const VERTICAL_MIDDLE = 'middle';
    public const VERTICAL_BOTTOM = 'bottom';
    public const VERTICALS = [self::VERTICAL_TOP, self::VERTICAL_MIDDLE, self::VERTICAL_BOTTOM];

    public const ICON_SVG = 'svg';
    public const ICON_CUSTOM = 'custom';
    /** emoji icons: option value => character */
    public const ICON_EMOJIS = ['wheelchair' => '♿', 'eye' => '👁', 'hand' => '✋', 'help' => '❓', 'gear' => '⚙'];

    public const READING_SPEEDS = ['0.75', '1', '1.25'];

    /** #rgb, #rrggbb, #rrggbbaa, rgb(r, g, b), rgba(r, g, b, a) */
    private const COLOR_PATTERN = '/^(#[0-9a-f]{3}|#[0-9a-f]{6}|#[0-9a-f]{8}'
        . '|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\)'
        . '|rgba\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*(0|1|0?\.\d+)\s*\))$/i';

    public function __construct(private readonly Registry $params) {}

    // ---- fieldset basic ----

    public function getPosition(string $default = self::POSITION_RIGHT): string
    {
        return $this->oneOf('position', $default, self::POSITIONS);
    }

    public function getVertical(string $default = self::VERTICAL_BOTTOM): string
    {
        return $this->oneOf('vertical', $default, self::VERTICALS);
    }

    /** distance to the left / right edge in rem */
    public function getOffsetX(float $default = 1.25): float
    {
        return $this->float('offset_x', $default, 0, 20);
    }

    /** distance to the top / bottom edge in rem (ignored for "middle") */
    public function getOffsetY(float $default = 1.25): float
    {
        return $this->float('offset_y', $default, 0, 40);
    }

    public function getZIndex(int $default = 9999): int
    {
        return $this->int('z_index', $default, 1, 2147483000);
    }

    /** load Joomla's Bootstrap CSS (off: the template brings Bootstrap 5) */
    public function getLoadBootstrap(bool $default = false): bool
    {
        return $this->bool('load_bootstrap', $default);
    }

    // ---- fieldset button ----

    /** width = height of the round button in rem */
    public function getButtonSize(float $default = 3.75): float
    {
        return $this->float('button_size', $default, 1.5, 10);
    }

    public function getButtonBackground(string $default = 'rgb(13, 110, 253)'): string
    {
        return $this->color('button_background', $default);
    }

    /** color of the icon on the button */
    public function getButtonColor(string $default = 'rgb(255, 255, 255)'): string
    {
        return $this->color('button_color', $default);
    }

    /** corner radius in percent: 50 = round, 0 = square */
    public function getButtonRadius(int $default = 50): int
    {
        return $this->int('button_radius', $default, 0, 50);
    }

    public function getButtonShadow(bool $default = true): bool
    {
        return $this->bool('button_shadow', $default);
    }

    /** title / aria-label of the button, '' = language string */
    public function getButtonLabel(string $default = ''): string
    {
        return $this->text('button_label', $default, 100);
    }

    /** self::ICON_SVG, self::ICON_CUSTOM or a key of self::ICON_EMOJIS */
    public function getIconType(string $default = self::ICON_SVG): string
    {
        return $this->oneOf('icon_type', $default, [self::ICON_SVG, self::ICON_CUSTOM, ...array_keys(self::ICON_EMOJIS)]);
    }

    /** icon size in rem */
    public function getIconSize(float $default = 2.0): float
    {
        return $this->float('icon_size', $default, 0.75, 8);
    }

    /** media field value (may carry "#joomlaImage://…"), '' = none */
    public function getCustomIcon(string $default = ''): string
    {
        $value = trim((string) $this->params->get('custom_icon', $default));

        return preg_match('/[<>"\'\s]/', $value) ? $default : $value;
    }

    // ---- fieldset panel ----

    /** width of the slide-in panel in rem */
    public function getPanelWidth(float $default = 22.0): float
    {
        return $this->float('panel_width', $default, 12, 60);
    }

    public function getPanelBackground(string $default = 'rgb(255, 255, 255)'): string
    {
        return $this->color('panel_background', $default);
    }

    public function getPanelColor(string $default = 'rgb(33, 37, 41)'): string
    {
        return $this->color('panel_color', $default);
    }

    /** header of the panel and active tool buttons */
    public function getAccentColor(string $default = 'rgb(13, 110, 253)'): string
    {
        return $this->color('accent_color', $default);
    }

    /** text color on the accent color */
    public function getAccentContrastColor(string $default = 'rgb(255, 255, 255)'): string
    {
        return $this->color('accent_contrast_color', $default);
    }

    /** duration of the slide-in in milliseconds, 0 = no animation */
    public function getSlideDuration(int $default = 300): int
    {
        return $this->int('slide_duration', $default, 0, 3000);
    }

    public function getCloseOnOutsideClick(bool $default = true): bool
    {
        return $this->bool('close_on_outside_click', $default);
    }

    // ---- fieldset features ----

    public function getShowTts(bool $default = true): bool
    {
        return $this->bool('show_tts', $default);
    }

    /** let the visitor choose the reading speed */
    public function getShowReadingSpeed(bool $default = true): bool
    {
        return $this->bool('show_reading_speed', $default);
    }

    public function getReadingSpeed(float $default = 1.0): float
    {
        $value = (string) $this->params->get('reading_speed', '');

        return \in_array($value, self::READING_SPEEDS, true) ? (float) $value : $default;
    }

    /** CSS selector of the area "read page" reads, '' = automatic (main, #content, …) */
    public function getContentSelector(string $default = ''): string
    {
        $value = $this->text('content_selector', $default, 200);

        return preg_match('/^[\w\s\-#.,:>+~*()\[\]="\']*$/u', $value) ? $value : $default;
    }

    public function getShowFontsize(bool $default = true): bool
    {
        return $this->bool('show_fontsize', $default);
    }

    /** smallest font size in percent */
    public function getFontSizeMin(int $default = 70): int
    {
        return $this->int('font_size_min', $default, 50, 100);
    }

    /** largest font size in percent */
    public function getFontSizeMax(int $default = 200): int
    {
        return $this->int('font_size_max', $default, 100, 300);
    }

    /** font size step in percent */
    public function getFontSizeStep(int $default = 10): int
    {
        return $this->int('font_size_step', $default, 5, 50);
    }

    public function getShowLetterspacing(bool $default = true): bool
    {
        return $this->bool('show_letterspacing', $default);
    }

    public function getShowGrayscale(bool $default = true): bool
    {
        return $this->bool('show_grayscale', $default);
    }

    public function getShowInvert(bool $default = true): bool
    {
        return $this->bool('show_invert', $default);
    }

    public function getShowHighlightLinks(bool $default = true): bool
    {
        return $this->bool('show_highlight_links', $default);
    }

    public function getShowUnderlineLinks(bool $default = true): bool
    {
        return $this->bool('show_underline_links', $default);
    }

    public function getShowBigCursor(bool $default = true): bool
    {
        return $this->bool('show_big_cursor', $default);
    }

    public function getShowRuler(bool $default = true): bool
    {
        return $this->bool('show_ruler', $default);
    }

    public function getRulerColor(string $default = 'rgba(255, 193, 7, 0.35)'): string
    {
        return $this->color('ruler_color', $default);
    }

    /** height of the reading ruler in rem */
    public function getRulerHeight(float $default = 2.5): float
    {
        return $this->float('ruler_height', $default, 0.25, 10);
    }

    public function getShowReset(bool $default = true): bool
    {
        return $this->bool('show_reset', $default);
    }

    // ---- derived ----

    /** at least one tool is switched on */
    public function hasTools(): bool
    {
        return $this->getShowTts() || $this->getShowFontsize() || $this->getShowLetterspacing() || $this->getShowGrayscale()
            || $this->getShowInvert() || $this->getShowHighlightLinks() || $this->getShowUnderlineLinks()
            || $this->getShowBigCursor() || $this->getShowRuler();
    }

    // ---- helpers ----

    private function bool(string $name, bool $default): bool
    {
        $value = $this->params->get($name, null);
        if (null === $value || '' === $value) {
            return $default;
        }

        return \in_array((string) $value, ['1', 'true', 'yes', 'on'], true);
    }

    private function int(string $name, int $default, int $min, int $max): int
    {
        $value = $this->params->get($name, null);
        if (!is_numeric($value)) {
            return $default;
        }

        return max($min, min($max, (int) $value));
    }

    private function float(string $name, float $default, float $min, float $max): float
    {
        $value = $this->params->get($name, null);
        if (\is_string($value)) {
            $value = str_replace(',', '.', trim($value));
        }
        if (!is_numeric($value)) {
            return $default;
        }

        return max($min, min($max, round((float) $value, 3)));
    }

    /** @param list<string> $allowed */
    private function oneOf(string $name, string $default, array $allowed): string
    {
        $value = (string) $this->params->get($name, $default);

        return \in_array($value, $allowed, true) ? $value : $default;
    }

    private function color(string $name, string $default): string
    {
        $value = trim((string) $this->params->get($name, ''));
        if (!preg_match(self::COLOR_PATTERN, $value)) {
            return $default;
        }
        // rgb channels above 255 are not a color
        preg_match_all('/\d+(?![.\d])/', preg_replace('/,\s*(0|1|0?\.\d+)\s*\)$/', ')', $value) ?? '', $channels);
        if (str_starts_with(strtolower($value), 'rgb') && array_filter($channels[0], static fn(string $c): bool => 255 < (int) $c)) {
            return $default;
        }

        return $value;
    }

    private function text(string $name, string $default, int $maxLength): string
    {
        $value = trim(strip_tags((string) $this->params->get($name, $default)));

        return mb_substr($value, 0, $maxLength);
    }
}
