<?php
/**
 * Accessibility Aid -- admin language strings (English).
 *
 * BOX_CONFIGURATION_ACCESSIBILITY_AID is the language_key the installer writes into
 * admin_pages, so it must exist before the menus are drawn: hence extra_definitions.
 * The Pro note is plain text; the settings page puts it in with textContent.
 *
 * @package  AccessibilityAid
 * @license  https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License v2.0
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$define = [
    'BOX_CONFIGURATION_ACCESSIBILITY_AID' => 'Accessibility Aid',
    'ACCESSIBILITY_AID_PRO_NOTE' => 'Accessibility Aid Pro adds a reading guide, a reading mask, a bigger cursor, hide images, mute media, read aloud and an optional translate menu, plus more button choices: offset, icon, size and hiding the credit line.',
    'ACCESSIBILITY_AID_PRO_LINK_TEXT' => 'Accessibility Aid Pro on myZenCartZone.com',
    'ACCESSIBILITY_AID_PRO_LINK_URL' => 'https://myzencartzone.com/',
    'ACCESSIBILITY_AID_PRO_ACTIVE_NOTE' => 'Accessibility Aid Pro is installed, so the button on your store is Pro\'s and these settings aren\'t used. Pro\'s own settings are under Configuration, Accessibility Aid Pro. You can uninstall this plugin; Pro keeps working without it.',
];

return $define;
