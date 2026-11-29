<?php

/**
 * @package        plg_system_qlaccessibility
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\System\Qlaccessibility\Tests\Unit\Helper;

use Hoochicken\Plugin\System\Qlaccessibility\Helper\Style;
use Hoochicken\Plugin\System\Qlaccessibility\Parameter\ParameterBag;
use Joomla\Registry\Registry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Style::class)]
final class StyleTest extends TestCase
{
    public function testVariablesOfTheDefaults(): void
    {
        $variables = Style::variables(new ParameterBag(new Registry([])));

        $this->assertSame('3.75rem', $variables['--qla-btn-size']);
        $this->assertSame('rgb(13, 110, 253)', $variables['--qla-btn-bg']);
        $this->assertSame('50%', $variables['--qla-btn-radius']);
        $this->assertSame('auto', $variables['--qla-top']);
        $this->assertSame('1.25rem', $variables['--qla-bottom']);
        $this->assertSame('300ms', $variables['--qla-duration']);
    }

    public function testVerticalPositions(): void
    {
        $top = Style::variables(new ParameterBag(new Registry(['vertical' => 'top', 'offset_y' => '3'])));
        $middle = Style::variables(new ParameterBag(new Registry(['vertical' => 'middle'])));

        $this->assertSame(['3rem', 'auto', '0'], [$top['--qla-top'], $top['--qla-bottom'], $top['--qla-translate-y']]);
        $this->assertSame(['50%', 'auto', '-50%'], [$middle['--qla-top'], $middle['--qla-bottom'], $middle['--qla-translate-y']]);
    }

    public function testEveryVariableIsUsedInTheStylesheet(): void
    {
        $css = (string) file_get_contents(__DIR__ . '/../../../media/css/qlaccessibility.css');

        foreach (array_keys(Style::variables(new ParameterBag(new Registry([])))) as $variable) {
            $this->assertStringContainsString("var($variable", $css, "$variable is never used");
        }
    }

    public function testInlineCss(): void
    {
        $css = Style::inline(new ParameterBag(new Registry(['button_background' => 'rgb(40, 167, 69)', 'button_size' => '4'])));

        $this->assertStringStartsWith(':root{', $css);
        $this->assertStringContainsString('--qla-btn-bg:rgb(40, 167, 69);', $css);
        $this->assertStringContainsString('--qla-btn-size:4rem;', $css);
        $this->assertStringEndsWith('}', $css);
        $this->assertSame(1, substr_count($css, '}'), 'a param value must never close the rule');
    }

    public function testRem(): void
    {
        $this->assertSame(['2rem', '1.5rem', '0.125rem', '0rem'], [Style::rem(2.0), Style::rem(1.5), Style::rem(0.125), Style::rem(0.0)]);
    }
}
