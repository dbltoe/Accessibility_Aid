<?php
/**
 * Accessibility Aid -- its own Configuration page only: larger type, and one short
 * note under the heading on what Accessibility Aid Pro adds.
 *
 * admin/includes/admin_html_head.php requires every installed plugin's
 * admin/includes/css/<page>_*.php inside <head> (v1.5.8 through v3.0.0). Being PHP,
 * this prints nothing unless the group being viewed is this plugin's. Visitors never
 * see the note; it is never shown anywhere else in the admin.
 *
 * The note's words come from the admin language file and go into the page with
 * textContent, never as HTML.
 *
 * @package  AccessibilityAid
 * @license  https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License v2.0
 */

if (!defined('IS_ADMIN_FLAG') || IS_ADMIN_FLAG !== true) {
    die('Illegal Access');
}

$aaidViewedGroup = isset($_GET['gID']) ? (int)$_GET['gID'] : 0;

if ($aaidViewedGroup > 0 && isset($db)) {
    // Looked up by title: the id is assigned per store at install.
    $aaidGroup = $db->Execute(
        "SELECT configuration_group_id
           FROM " . TABLE_CONFIGURATION_GROUP . "
          WHERE configuration_group_title = 'Accessibility Aid'
          LIMIT 1"
    );

    if (!$aaidGroup->EOF && (int)$aaidGroup->fields['configuration_group_id'] === $aaidViewedGroup) {
        $aaidJsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES;
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $aaidJsonFlags |= JSON_INVALID_UTF8_SUBSTITUTE;
        }
        // With Accessibility Aid Pro installed and enabled, the storefront button is Pro's
        // and these settings aren't used: say so, and leave out the upgrade link.
        $aaidProActive = false;
        if (defined('TABLE_PLUGIN_CONTROL')) {
            $aaidPro = $db->Execute(
                "SELECT status FROM " . TABLE_PLUGIN_CONTROL . "
                  WHERE unique_key = 'AccessibilityAidPro'
                  LIMIT 1"
            );
            $aaidProActive = (!$aaidPro->EOF && (int)$aaidPro->fields['status'] === 1);
        }
        $aaidNoteKey = $aaidProActive ? 'ACCESSIBILITY_AID_PRO_ACTIVE_NOTE' : 'ACCESSIBILITY_AID_PRO_NOTE';
        $aaidNote = json_encode(defined($aaidNoteKey) ? constant($aaidNoteKey) : '', $aaidJsonFlags);
        $aaidLinkText = json_encode((!$aaidProActive && defined('ACCESSIBILITY_AID_PRO_LINK_TEXT')) ? ACCESSIBILITY_AID_PRO_LINK_TEXT : '', $aaidJsonFlags);
        $aaidLinkUrl = (defined('ACCESSIBILITY_AID_PRO_LINK_URL') && preg_match('~^https://[a-z0-9.-]+(/[^\s"\'<>]*)?$~i', ACCESSIBILITY_AID_PRO_LINK_URL) === 1)
            ? ACCESSIBILITY_AID_PRO_LINK_URL : 'https://myzencartzone.com/';
        $aaidLinkUrl = json_encode($aaidLinkUrl, $aaidJsonFlags);

        /* 1.2rem floor. Form controls are listed explicitly: font-size does not inherit
         * into input, select, textarea or button. */
        echo '<style>' . "\n"
            . '.container-fluid{font-size:1.2rem}' . "\n"
            . '.container-fluid input,.container-fluid select,.container-fluid textarea,'
            . '.container-fluid button,.container-fluid .btn{font-size:1.2rem;line-height:1.4}' . "\n"
            . '.container-fluid td,.container-fluid th,.container-fluid label,.container-fluid p,'
            . '.container-fluid a{font-size:1.2rem}' . "\n"
            . '.container-fluid .configurationDescription{font-size:1.2rem;line-height:1.5}' . "\n"
            . '.aaid-pro-note{margin:8px 0 16px;padding:10px 14px;border:2px solid #0b3d91;border-radius:6px;'
            . 'background:#f2f6fc;color:#111;font-size:1.2rem;line-height:1.5;max-width:60em}' . "\n"
            . '.aaid-pro-note a{color:#0b3d91;font-weight:bold;text-decoration:underline}' . "\n"
            . '</style>' . "\n";

        if ($aaidNote !== '""' && is_string($aaidNote) && is_string($aaidLinkText) && is_string($aaidLinkUrl)) {
            echo '<script>document.addEventListener("DOMContentLoaded",function(){'
                . 'var h=document.querySelector("h1");if(!h||document.querySelector(".aaid-pro-note")){return;}'
                . 'var p=document.createElement("p");p.className="aaid-pro-note";'
                . 'var t=' . $aaidLinkText . ';p.appendChild(document.createTextNode(' . $aaidNote . '+(t?" ":"")));'
                . 'if(t){var a=document.createElement("a");a.href=' . $aaidLinkUrl . ';a.target="_blank";a.rel="noopener noreferrer";'
                . 'a.textContent=t;p.appendChild(a);}'
                . 'h.parentNode.insertBefore(p,h.nextSibling);});</script>' . "\n";
        }
    }
}
