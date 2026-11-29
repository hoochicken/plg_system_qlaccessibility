<?php

/**
 * @package        plg_system_qlaccessibility
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 *
 * The toolbar: button + slide-in panel (Bootstrap 5 offcanvas markup, opened by media/js/qlaccessibility.js
 * without Bootstrap's JS). Override: templates/<template>/html/plg_system_qlaccessibility/toolbar.php
 *
 * Buttons: data-qla-toggle="<feature>" switches a feature on/off (aria-pressed),
 *          data-qla-action="<action>" runs an action, data-qla-value="<setting>" shows a value.
 *
 * @var \Hoochicken\Plugin\System\Qlaccessibility\Parameter\ParameterBag $parameters
 * @var array{type: string, value: string}                               $icon
 * @var string                                                           $label
 */

use Hoochicken\Plugin\System\Qlaccessibility\Parameter\ParameterBag;
use Joomla\CMS\Language\Text;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

$e = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
$isLeft = ParameterBag::POSITION_LEFT === $parameters->getPosition();
// switch buttons per section: feature => language key (only the switched-on ones, empty sections are left out)
$sections = array_filter(array_map('array_filter', [
    'PLG_SYSTEM_QLACCESSIBILITY_SECTION_VISUAL' => [
        'grayscale' => $parameters->getShowGrayscale() ? 'PLG_SYSTEM_QLACCESSIBILITY_GRAYSCALE' : '',
        'invert' => $parameters->getShowInvert() ? 'PLG_SYSTEM_QLACCESSIBILITY_INVERT' : '',
    ],
    'PLG_SYSTEM_QLACCESSIBILITY_SECTION_LINKS' => [
        'highlight-links' => $parameters->getShowHighlightLinks() ? 'PLG_SYSTEM_QLACCESSIBILITY_HIGHLIGHT_LINKS' : '',
        'underline-links' => $parameters->getShowUnderlineLinks() ? 'PLG_SYSTEM_QLACCESSIBILITY_UNDERLINE_LINKS' : '',
    ],
    'PLG_SYSTEM_QLACCESSIBILITY_SECTION_MORE' => [
        'big-cursor' => $parameters->getShowBigCursor() ? 'PLG_SYSTEM_QLACCESSIBILITY_BIG_CURSOR' : '',
        'ruler' => $parameters->getShowRuler() ? 'PLG_SYSTEM_QLACCESSIBILITY_RULER' : '',
    ],
]));
$toggle = static fn(string $feature, string $key): string => '<button type="button" class="btn btn-sm qla-tool" data-qla-toggle="' . $feature . '" aria-pressed="false">'
    . $e(Text::_($key)) . '</button>';
?>
<div id="qlaccessibility" class="qla-root qla-<?= $isLeft ? 'left' : 'right' ?>">
    <button type="button" class="qla-toggle" aria-controls="qla-panel" aria-expanded="false"
            title="<?= $e($label) ?>" aria-label="<?= $e($label) ?>">
        <?php if ('image' === $icon['type']) : ?>
            <img class="qla-icon" src="<?= $e($icon['value']) ?>" alt="">
        <?php elseif ('emoji' === $icon['type']) : ?>
            <span class="qla-icon qla-icon-emoji" aria-hidden="true"><?= $e($icon['value']) ?></span>
        <?php else : ?>
            <svg class="qla-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <circle cx="12" cy="4.25" r="2.25" fill="currentColor"/>
                <path fill="currentColor" d="M4.2 7.6a1 1 0 0 1 1.2-.75c2.2.5 4.4.75 6.6.75s4.4-.25 6.6-.75a1 1 0 1 1 .45 1.95c-1.7.4-3.45.65-5.2.75v3.35l1.95 7.4a1 1 0 1 1-1.95.5L12.1 14.6h-.2l-1.75 6.2a1 1 0 1 1-1.95-.5l1.95-7.4V9.55c-1.75-.1-3.5-.35-5.2-.75a1 1 0 0 1-.75-1.2Z"/>
            </svg>
        <?php endif; ?>
    </button>

    <div id="qla-panel" class="offcanvas offcanvas-<?= $isLeft ? 'start' : 'end' ?> qla-panel" tabindex="-1"
         role="dialog" aria-modal="false" aria-labelledby="qla-title">
        <div class="offcanvas-header qla-header">
            <h2 id="qla-title" class="offcanvas-title h5 mb-0"><?= $e(Text::_('PLG_SYSTEM_QLACCESSIBILITY_TITLE')) ?></h2>
            <button type="button" class="btn-close qla-close" data-qla-action="close"
                    aria-label="<?= $e(Text::_('JCLOSE')) ?>"></button>
        </div>
        <div class="offcanvas-body">

            <?php if ($parameters->getShowTts()) : ?>
                <section class="qla-section mb-3" data-qla-feature="tts">
                    <h3 class="h6"><?= $e(Text::_('PLG_SYSTEM_QLACCESSIBILITY_SECTION_TTS')) ?></h3>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm qla-tool" data-qla-action="read-page"><?= $e(Text::_('PLG_SYSTEM_QLACCESSIBILITY_READ_PAGE')) ?></button>
                        <button type="button" class="btn btn-sm qla-tool" data-qla-action="read-selection" disabled><?= $e(Text::_('PLG_SYSTEM_QLACCESSIBILITY_READ_SELECTION')) ?></button>
                        <button type="button" class="btn btn-sm qla-tool" data-qla-action="stop" disabled><?= $e(Text::_('PLG_SYSTEM_QLACCESSIBILITY_STOP_READING')) ?></button>
                    </div>
                    <?php if ($parameters->getShowReadingSpeed()) : ?>
                        <div class="mt-2">
                            <label class="form-label small mb-1" for="qla-speed"><?= $e(Text::_('PLG_SYSTEM_QLACCESSIBILITY_READING_SPEED')) ?></label>
                            <select id="qla-speed" class="form-select form-select-sm" data-qla-setting="speed">
                                <?php foreach (ParameterBag::READING_SPEEDS as $speed) : ?>
                                    <option value="<?= $speed ?>"<?= (float) $speed === $parameters->getReadingSpeed() ? ' selected' : '' ?>><?= $speed ?>×</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <p class="form-text small mb-0"><?= $e(Text::_('PLG_SYSTEM_QLACCESSIBILITY_SELECTION_INFO')) ?></p>
                </section>
            <?php endif; ?>

            <?php if ($parameters->getShowFontsize()) : ?>
                <section class="qla-section mb-3">
                    <h3 class="h6"><?= $e(Text::_('PLG_SYSTEM_QLACCESSIBILITY_SECTION_FONTSIZE')) ?></h3>
                    <div class="btn-group w-100" role="group" aria-label="<?= $e(Text::_('PLG_SYSTEM_QLACCESSIBILITY_SECTION_FONTSIZE')) ?>">
                        <button type="button" class="btn btn-sm qla-tool" data-qla-action="font-decrease" aria-label="<?= $e(Text::_('PLG_SYSTEM_QLACCESSIBILITY_DECREASE')) ?>">A−</button>
                        <button type="button" class="btn btn-sm qla-tool" data-qla-action="font-reset" aria-label="<?= $e(Text::_('PLG_SYSTEM_QLACCESSIBILITY_RESET')) ?>"><output data-qla-value="font-size">100 %</output></button>
                        <button type="button" class="btn btn-sm qla-tool" data-qla-action="font-increase" aria-label="<?= $e(Text::_('PLG_SYSTEM_QLACCESSIBILITY_INCREASE')) ?>">A+</button>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($parameters->getShowLetterspacing()) : ?>
                <section class="qla-section mb-3">
                    <h3 class="h6"><?= $e(Text::_('PLG_SYSTEM_QLACCESSIBILITY_SECTION_LETTER_SPACING')) ?></h3>
                    <div class="btn-group w-100" role="group" aria-label="<?= $e(Text::_('PLG_SYSTEM_QLACCESSIBILITY_SECTION_LETTER_SPACING')) ?>">
                        <button type="button" class="btn btn-sm qla-tool" data-qla-action="spacing-decrease" aria-label="<?= $e(Text::_('PLG_SYSTEM_QLACCESSIBILITY_DECREASE')) ?>">a&thinsp;b−</button>
                        <button type="button" class="btn btn-sm qla-tool" data-qla-action="spacing-reset" aria-label="<?= $e(Text::_('PLG_SYSTEM_QLACCESSIBILITY_RESET')) ?>"><output data-qla-value="spacing">0</output></button>
                        <button type="button" class="btn btn-sm qla-tool" data-qla-action="spacing-increase" aria-label="<?= $e(Text::_('PLG_SYSTEM_QLACCESSIBILITY_INCREASE')) ?>">a&ensp;b+</button>
                    </div>
                </section>
            <?php endif; ?>

            <?php foreach ($sections as $title => $features) : ?>
                <section class="qla-section mb-3">
                    <h3 class="h6"><?= $e(Text::_($title)) ?></h3>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($features as $feature => $key) : ?>
                            <?= $toggle($feature, $key) ?>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>

            <?php if ($parameters->getShowReset()) : ?>
                <button type="button" class="btn btn-sm w-100 qla-tool qla-reset" data-qla-action="reset-all"><?= $e(Text::_('PLG_SYSTEM_QLACCESSIBILITY_RESET_ALL')) ?></button>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php if ($parameters->getShowRuler()) : ?>
    <div class="qla-ruler" aria-hidden="true" hidden></div>
<?php endif; ?>
