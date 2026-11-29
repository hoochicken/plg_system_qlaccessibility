<?php

/**
 * @package        plg_system_qlaccessibility
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\System\Qlaccessibility\Tests\Unit\Parameter;

use Hoochicken\Plugin\System\Qlaccessibility\Parameter\ParameterBag;
use Joomla\Registry\Registry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ParameterBag::class)]
final class ParameterBagTest extends TestCase
{
    private static function bag(array $params): ParameterBag
    {
        return new ParameterBag(new Registry($params));
    }

    public function testDefaults(): void
    {
        $bag = self::bag([]);

        $this->assertSame('right', $bag->getPosition());
        $this->assertSame('bottom', $bag->getVertical());
        $this->assertSame(3.75, $bag->getButtonSize());
        $this->assertSame('rgb(13, 110, 253)', $bag->getButtonBackground());
        $this->assertSame(50, $bag->getButtonRadius());
        $this->assertTrue($bag->getButtonShadow());
        $this->assertFalse($bag->getLoadBootstrap());
        $this->assertSame('svg', $bag->getIconType());
        $this->assertSame(1.0, $bag->getReadingSpeed());
        $this->assertSame(['', 70, 200, 10], [$bag->getContentSelector(), $bag->getFontSizeMin(), $bag->getFontSizeMax(), $bag->getFontSizeStep()]);
        $this->assertTrue($bag->hasTools());
    }

    public function testValuesAsJoomlaSavesThem(): void
    {
        // the backend saves everything as strings
        $bag = self::bag([
            'position' => 'left', 'vertical' => 'middle', 'offset_x' => '0.5', 'offset_y' => '2', 'z_index' => '100',
            'load_bootstrap' => '1', 'button_size' => '4,5', 'button_background' => 'rgb(40, 167, 69)',
            'button_color' => '#fff', 'button_radius' => '10', 'button_shadow' => '0', 'button_label' => ' Hilfe <b>!</b> ',
            'icon_type' => 'eye', 'icon_size' => '2.875', 'reading_speed' => '0.75', 'content_selector' => '#content main',
            'show_tts' => '0', 'panel_background' => 'rgba(0, 0, 0, .2)',
        ]);

        $this->assertSame('left', $bag->getPosition());
        $this->assertSame('middle', $bag->getVertical());
        $this->assertSame([0.5, 2.0, 100], [$bag->getOffsetX(), $bag->getOffsetY(), $bag->getZIndex()]);
        $this->assertTrue($bag->getLoadBootstrap());
        $this->assertSame(4.5, $bag->getButtonSize());
        $this->assertSame('rgb(40, 167, 69)', $bag->getButtonBackground());
        $this->assertSame('#fff', $bag->getButtonColor());
        $this->assertSame(10, $bag->getButtonRadius());
        $this->assertFalse($bag->getButtonShadow());
        $this->assertSame('Hilfe !', $bag->getButtonLabel());
        $this->assertSame('eye', $bag->getIconType());
        $this->assertSame(2.875, $bag->getIconSize());
        $this->assertSame(0.75, $bag->getReadingSpeed());
        $this->assertSame('#content main', $bag->getContentSelector());
        $this->assertFalse($bag->getShowTts());
        $this->assertSame('rgba(0, 0, 0, .2)', $bag->getPanelBackground());
    }

    public function testNumbersAreClamped(): void
    {
        $bag = self::bag(['button_size' => '99', 'icon_size' => '0', 'button_radius' => '-5', 'font_size_min' => '10', 'font_size_max' => '1000', 'slide_duration' => '-1', 'z_index' => '0']);

        $this->assertSame(10.0, $bag->getButtonSize());
        $this->assertSame(0.75, $bag->getIconSize());
        $this->assertSame(0, $bag->getButtonRadius());
        $this->assertSame(50, $bag->getFontSizeMin());
        $this->assertSame(300, $bag->getFontSizeMax());
        $this->assertSame(0, $bag->getSlideDuration());
        $this->assertSame(1, $bag->getZIndex());
    }

    public function testInvalidValuesFallBackToTheDefault(): void
    {
        $bag = self::bag([
            'position' => 'center', 'vertical' => '', 'button_size' => 'big', 'icon_type' => 'skull',
            'reading_speed' => '2', 'content_selector' => 'main{color:red}', 'custom_icon' => 'x" onerror="alert(1)',
        ]);

        $this->assertSame('right', $bag->getPosition());
        $this->assertSame('bottom', $bag->getVertical());
        $this->assertSame(3.75, $bag->getButtonSize());
        $this->assertSame('svg', $bag->getIconType());
        $this->assertSame(1.0, $bag->getReadingSpeed());
        $this->assertSame('', $bag->getContentSelector());
        $this->assertSame('', $bag->getCustomIcon());
    }

    /** @return iterable<string, array{string, bool}> */
    public static function colors(): iterable
    {
        yield 'rgb' => ['rgb(40, 167, 69)', true];
        yield 'rgb no spaces' => ['rgb(0,0,0)', true];
        yield 'rgba' => ['rgba(255, 193, 7, 0.35)', true];
        yield 'hex 3' => ['#abc', true];
        yield 'hex 6' => ['#28A745', true];
        yield 'hex 8' => ['#28a74580', true];
        yield 'channel > 255' => ['rgb(256, 0, 0)', false];
        yield 'alpha > 1' => ['rgba(0, 0, 0, 2)', false];
        yield 'name' => ['red', false];
        yield 'css injection' => ['red;}body{display:none', false];
        yield 'url' => ['url(x)', false];
        yield 'empty' => ['', false];
    }

    #[DataProvider('colors')]
    public function testColors(string $color, bool $valid): void
    {
        $this->assertSame($valid ? $color : 'rgb(13, 110, 253)', self::bag(['accent_color' => $color])->getAccentColor());
    }

    public function testHasToolsIsFalseWhenEverythingIsSwitchedOff(): void
    {
        $off = array_fill_keys(['show_tts', 'show_fontsize', 'show_letterspacing', 'show_grayscale', 'show_invert', 'show_highlight_links', 'show_underline_links', 'show_big_cursor'], '0');

        $this->assertFalse(self::bag($off)->hasTools());
        $this->assertTrue(self::bag(['show_big_cursor' => '1'] + $off)->hasTools());
    }

    public function testCustomIconKeepsTheMediaFieldSuffix(): void
    {
        $value = 'images/icons/a11y.svg#joomlaImage://local-images/icons/a11y.svg?width=0&height=0';

        $this->assertSame($value, self::bag(['custom_icon' => $value])->getCustomIcon());
    }
}
