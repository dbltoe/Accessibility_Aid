<?php
/**
 * Accessibility Aid -- storefront labels (English).
 *
 * The words on the button and panel. To translate, copy this file into the same place
 * under your language's folder (for example .../languages/spanish/extra_definitions/)
 * and change the words on the right. Plain text only: no HTML. In the Level label,
 * {n} and {m} are replaced by the step and the number of steps.
 *
 * @package  AccessibilityAid
 * @license  https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License v2.0
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$define = [
    'ACCESSIBILITY_AID_LABEL_TITLE' => 'Accessibility Aid',
    'ACCESSIBILITY_AID_LABEL_CLOSE' => 'Close',
    'ACCESSIBILITY_AID_LABEL_RESET' => 'Reset All',
    'ACCESSIBILITY_AID_LABEL_STATEMENT' => 'Accessibility Statement',
    'ACCESSIBILITY_AID_LABEL_CREDIT_BY' => 'by',
    'ACCESSIBILITY_AID_LABEL_OFF' => 'Off',
    'ACCESSIBILITY_AID_LABEL_LEVEL' => 'Level {n} of {m}',
    'ACCESSIBILITY_AID_LABEL_TEXT_SIZE' => 'Bigger Text',
    'ACCESSIBILITY_AID_LABEL_LINE_SPACING' => 'Line Spacing',
    'ACCESSIBILITY_AID_LABEL_LETTER_SPACING' => 'Letter Spacing',
    'ACCESSIBILITY_AID_LABEL_CONTRAST' => 'High Contrast',
    'ACCESSIBILITY_AID_LABEL_CONTRAST_MORE' => 'More Contrast',
    'ACCESSIBILITY_AID_LABEL_CONTRAST_DARK' => 'Dark Contrast',
    'ACCESSIBILITY_AID_LABEL_CONTRAST_LIGHT' => 'Light Contrast',
    'ACCESSIBILITY_AID_LABEL_GRAYSCALE' => 'Grayscale',
    'ACCESSIBILITY_AID_LABEL_LINKS' => 'Highlight Links',
    'ACCESSIBILITY_AID_LABEL_FONT' => 'Readable Font',
    'ACCESSIBILITY_AID_LABEL_ANIMATIONS' => 'Stop Animations',
];

return $define;
