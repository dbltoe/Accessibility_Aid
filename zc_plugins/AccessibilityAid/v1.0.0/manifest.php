<?php
/**
 * Accessibility Aid -- plugin manifest.
 *
 * @package  AccessibilityAid
 * @license  https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License v2.0
 */

// Only ever read inside the admin, where this is defined.
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

/**
 * Links shown in Plugin Manager beside Install / Uninstall / Disable, styled like
 * Plugin Manager's own buttons. Zen Cart stores `pluginDescription` in
 * plugin_control.description and prints it unescaped in the info panel (v1.5.8
 * through v3.0.0), so markup here shows once, where the store owner is looking.
 *
 * ReadMe opens README.md through the plugin's own admin page
 * (index.php?cmd=accessibility_aid_readme): behind the admin login, superusers only,
 * in its own window. Forum Thread and GitHub open off-site in a new window with
 * rel="noopener noreferrer". Forum Thread renders nothing until the forum thread
 * exists and its address is filled in below.
 *
 * v2.2 and later refresh the description from this file on every Plugin Manager
 * visit; v1.5.8, v2.0 and v2.1 keep the one they saw first, so the installer saves it
 * again at Install, Upgrade and Uninstall.
 */
$aaidReadmeUrl = 'index.php?cmd=accessibility_aid_readme';
// Zen Cart 3.0.0 reads every manifest on every admin page, early, before admin access
// is set up: zen_is_superuser() there would be a fatal on every admin page. Ask only
// once SUPERUSER_PROFILE exists.
$aaidShowReadme = true;
if (function_exists('zen_is_superuser') && defined('SUPERUSER_PROFILE')) {
    $aaidShowReadme = zen_is_superuser();
}
$aaidGithubUrl = 'https://github.com/dbltoe/Accessibility_Aid';
$aaidForumUrl = 'https://www.zen-cart.com/threads/207582?page=1#post-1348484';

/**
 * "Installed, but switched off" goes in the NAME, not the description, which v1.5.8 to
 * v2.1 freeze. v2.2 and later refresh the name from here; on v1.5.8 to v2.1 the admin
 * observer auto.accessibility_aid_admin.php corrects it. Plain text:
 * plugin_control.name is varchar(64), printed unescaped.
 */
$aaidName = 'Accessibility Aid';
if (defined('ACCESSIBILITY_AID_STATUS') && ACCESSIBILITY_AID_STATUS !== 'true') {
    $aaidName .= ' - Mod Not Turned On';
}

/**
 * Settings: this plugin's Configuration page, once installed. Its gID is assigned at
 * install, so it is read from the admin page the installer registers
 * (configAccessibilityAid). Relative, so it survives an admin-folder rename. Guarded
 * so a read with no database just leaves the button out; cheap, because 3.0.0 runs
 * this on every admin page.
 */
$aaidSettingsUrl = '';
if (defined('IS_ADMIN_FLAG') && IS_ADMIN_FLAG === true && defined('TABLE_ADMIN_PAGES')
    && isset($GLOBALS['db']) && is_object($GLOBALS['db'])) {
    $aaidPage = $GLOBALS['db']->Execute(
        "SELECT main_page, page_params FROM " . TABLE_ADMIN_PAGES
        . " WHERE page_key = 'configAccessibilityAid' LIMIT 1"
    );
    if (!$aaidPage->EOF && defined($aaidPage->fields['main_page'])) {
        $aaidSettingsUrl = 'index.php?cmd=' . constant($aaidPage->fields['main_page'])
            . '&' . $aaidPage->fields['page_params'];
    }
}

/**
 * One row: ReadMe | Settings | Forum Thread | GitHub, 4px gaps and 8px side padding so
 * all four fit from a 1366px window up.
 */
$aaidButtonStyle = ' style="margin:0 4px 0 0;padding-left:8px;padding-right:8px"';
$aaidButton = static function ($url, $label, $newTab) use ($aaidButtonStyle) {
    return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"'
        . ($newTab ? ' target="_blank" rel="noopener noreferrer"' : '')
        . ' class="btn btn-primary" role="button"' . $aaidButtonStyle . '>' . $label . '</a>';
};

$aaidLinks =
    '<div style="margin:10px 0 0;padding:0 0 0 4px">'
    . ($aaidShowReadme ? $aaidButton($aaidReadmeUrl, 'ReadMe', true) : '')
    . ($aaidSettingsUrl !== '' ? $aaidButton($aaidSettingsUrl, 'Settings', false) : '')
    . ($aaidForumUrl !== '' ? $aaidButton($aaidForumUrl, 'Forum Thread', true) : '')
    . $aaidButton($aaidGithubUrl, 'GitHub', true)
    . '</div>';

return [
    'pluginVersion' => 'v1.0.0',
    'pluginName' => $aaidName,
    'pluginDescription' =>
        'Adds a small accessibility button to every storefront page. Visitors can make text bigger, '
        . 'add line and letter spacing, switch to high contrast or grayscale, highlight links, use an '
        . 'easier-to-read font and stop animations. Their choices stay in their own browser; nothing is '
        . 'tracked or sent anywhere. An aid for visitors: it does not make a store accessible or compliant.'
        . $aaidLinks,
    // Shown as the Author in Plugin Manager (varchar(64)).
    'pluginAuthor' => 'myZenCartZone.com (dbltoe)',
    // Zen Cart Plugins Library ID; zero until the Library assigns one. On v1.5.8 to v2.1
    // it is written only when a store first sees the plugin, so it must be right then.
    'pluginId' => 0,
    'zcVersions' => ['v1.5.8', 'v2.0.0', 'v2.0.1', 'v2.0.2', 'v2.1.0', 'v2.1.1', 'v2.2.0', 'v2.2.1', 'v2.2.2', 'v2.2.3', 'v2.3.0', 'v3.0.0'],
    'changelog' => 'changelog.txt',
    'github_repo' => $aaidGithubUrl,
    'pluginGroups' => [],
];
