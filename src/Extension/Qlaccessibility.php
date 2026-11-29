<?php

/**
 * @package        plg_system_qlaccessibility
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\System\Qlaccessibility\Extension;

use Hoochicken\Plugin\System\Qlaccessibility\Helper\Style;
use Hoochicken\Plugin\System\Qlaccessibility\Parameter\ParameterBag;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\SubscriberInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Accessibility toolbar on every site page: a button that slides in a panel with tools
 * (read aloud, font size, letter spacing, grayscale, invert, links, big cursor, reading ruler).
 *
 * - onBeforeCompileHead: CSS / JS (WebAssetManager), the params as CSS variables and as script options
 * - onAfterRender: the toolbar HTML (layout tmpl/toolbar.php, overridable in the template) before </body>
 */
final class Qlaccessibility extends CMSPlugin implements SubscriberInterface
{
    public const ASSET = 'plg_system_qlaccessibility';

    protected $autoloadLanguage = true;

    private ?ParameterBag $parameters = null;

    public static function getSubscribedEvents(): array
    {
        return [
            'onBeforeCompileHead' => 'onBeforeCompileHead',
            'onAfterRender' => 'onAfterRender',
        ];
    }

    public function getParameters(): ParameterBag
    {
        return $this->parameters ??= new ParameterBag($this->params);
    }

    public function onBeforeCompileHead(): void
    {
        if (!$this->isActive()) {
            return;
        }
        /** @var HtmlDocument $document */
        $document = $this->getApplication()->getDocument();
        $parameters = $this->getParameters();

        $wa = $document->getWebAssetManager();
        $wa->getRegistry()->addExtensionRegistryFile(self::ASSET);
        if ($parameters->getLoadBootstrap()) {
            $wa->useStyle('bootstrap.css');
        }
        $wa->useStyle(self::ASSET)->useScript(self::ASSET);
        $wa->addInlineStyle(Style::inline($parameters));

        $document->addScriptOptions(self::ASSET, $this->scriptOptions($parameters));
    }

    public function onAfterRender(): void
    {
        if (!$this->isActive()) {
            return;
        }
        $body = (string) $this->getApplication()->getBody();
        $position = strripos($body, '</body>');
        if (false === $position) {
            return;
        }
        $toolbar = $this->renderToolbar();
        $this->getApplication()->setBody(substr($body, 0, $position) . $toolbar . substr($body, $position));
    }

    /** site, HTML document, not a print / modal view (tmpl=component), at least one tool switched on */
    private function isActive(): bool
    {
        $app = $this->getApplication();

        return $app->isClient('site')
            && 'html' === $app->getDocument()?->getType()
            && 'component' !== $app->getInput()->getCmd('tmpl', '')
            && $this->getParameters()->hasTools();
    }

    /** @return array<string, mixed> */
    private function scriptOptions(ParameterBag $parameters): array
    {
        return [
            'fontSize' => ['min' => $parameters->getFontSizeMin(), 'max' => $parameters->getFontSizeMax(), 'step' => $parameters->getFontSizeStep()],
            'readingSpeed' => $parameters->getReadingSpeed(),
            'contentSelector' => $parameters->getContentSelector(),
            'duration' => $parameters->getSlideDuration(),
            'closeOnOutsideClick' => $parameters->getCloseOnOutsideClick(),
            'text' => [
                'readPage' => Text::_('PLG_SYSTEM_QLACCESSIBILITY_READ_PAGE'),
                'readSelection' => Text::_('PLG_SYSTEM_QLACCESSIBILITY_READ_SELECTION'),
                'noSpeech' => Text::_('PLG_SYSTEM_QLACCESSIBILITY_NO_SPEECH'),
            ],
        ];
    }

    private function renderToolbar(): string
    {
        $parameters = $this->getParameters();
        $icon = $this->icon($parameters);
        $label = $parameters->getButtonLabel() ?: Text::_('PLG_SYSTEM_QLACCESSIBILITY_OPEN');

        ob_start();
        (static function (string $file, ParameterBag $parameters, array $icon, string $label): void {
            require $file;
        })(PluginHelper::getLayoutPath('system', 'qlaccessibility', 'toolbar'), $parameters, $icon, $label);

        return (string) ob_get_clean();
    }

    /** @return array{type: string, value: string} type svg | emoji | image; value = character or image URL */
    private function icon(ParameterBag $parameters): array
    {
        $type = $parameters->getIconType();
        if (ParameterBag::ICON_CUSTOM === $type) {
            $image = HTMLHelper::_('cleanImageURL', $parameters->getCustomIcon())->url ?? '';
            if ('' !== $image) {
                return ['type' => 'image', 'value' => preg_match('#^(https?:)?//#i', $image) ? $image : Uri::root(true) . '/' . ltrim($image, '/')];
            }
            $type = ParameterBag::ICON_SVG;
        }
        if (isset(ParameterBag::ICON_EMOJIS[$type])) {
            return ['type' => 'emoji', 'value' => ParameterBag::ICON_EMOJIS[$type]];
        }

        return ['type' => 'svg', 'value' => ''];
    }
}
