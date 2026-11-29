<?php

/**
 * @package        plg_system_qlaccessibility
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\System\Qlaccessibility\Helper;

use Hoochicken\Plugin\System\Qlaccessibility\Parameter\ParameterBag;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The params as CSS custom properties (pure PHP). The stylesheet media/css/qlaccessibility.css only uses
 * these variables, so every look is set here – values are validated by the ParameterBag.
 */
final class Style
{
    /** @return array<string, string> custom property => value */
    public static function variables(ParameterBag $parameters): array
    {
        $vertical = $parameters->getVertical();
        $offsetY = self::rem($parameters->getOffsetY());

        return [
            '--qla-z-index' => (string) $parameters->getZIndex(),
            '--qla-offset-x' => self::rem($parameters->getOffsetX()),
            '--qla-top' => match ($vertical) {
                ParameterBag::VERTICAL_TOP => $offsetY,
                ParameterBag::VERTICAL_MIDDLE => '50%',
                default => 'auto',
            },
            '--qla-bottom' => ParameterBag::VERTICAL_BOTTOM === $vertical ? $offsetY : 'auto',
            '--qla-translate-y' => ParameterBag::VERTICAL_MIDDLE === $vertical ? '-50%' : '0',
            '--qla-btn-size' => self::rem($parameters->getButtonSize()),
            '--qla-btn-bg' => $parameters->getButtonBackground(),
            '--qla-btn-color' => $parameters->getButtonColor(),
            '--qla-btn-radius' => $parameters->getButtonRadius() . '%',
            '--qla-btn-shadow' => $parameters->getButtonShadow() ? '0 .25rem .75rem rgba(0, 0, 0, .3)' : 'none',
            '--qla-icon-size' => self::rem($parameters->getIconSize()),
            '--qla-panel-width' => self::rem($parameters->getPanelWidth()),
            '--qla-panel-bg' => $parameters->getPanelBackground(),
            '--qla-panel-color' => $parameters->getPanelColor(),
            '--qla-accent' => $parameters->getAccentColor(),
            '--qla-accent-contrast' => $parameters->getAccentContrastColor(),
            '--qla-duration' => $parameters->getSlideDuration() . 'ms',
            '--qla-ruler-color' => $parameters->getRulerColor(),
            '--qla-ruler-height' => self::rem($parameters->getRulerHeight()),
        ];
    }

    /** inline CSS block for the WebAssetManager */
    public static function inline(ParameterBag $parameters): string
    {
        $lines = [];
        foreach (self::variables($parameters) as $property => $value) {
            $lines[] = $property . ':' . $value;
        }

        return ':root{' . implode(';', $lines) . '}';
    }

    /** 1.5 → "1.5rem", 2.0 → "2rem" */
    public static function rem(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.') . 'rem';
    }
}
