<?php
/**
 * Accessibility Aid -- keeps the Plugin Manager row telling the truth.
 *
 * manifest.php adds " - Mod Not Turned On" to the name while ACCESSIBILITY_AID_STATUS
 * is not 'true'. v2.2 and later refresh the stored name from the manifest on every
 * Plugin Manager scan; v1.5.8, v2.0 and v2.1 never rewrite it, so this corrects it.
 *
 * Why an observer and not an extra_functions file: Zen Cart loads a plugin's admin
 * extra_functions in application_bootstrap.php, before init_db_config_read.php has
 * defined the configuration constants, so a check there never sees the setting (found
 * on the rig, v1.5.8, 2026-12-01). Admin observers are constructed by
 * init_observers.php, after the configuration is read, on v1.5.8 through v3.0.0.
 *
 * Runs only on the Plugin Manager page: one indexed SELECT, and an UPDATE only when
 * the stored name disagrees with the setting. The class name must be
 * 'zcObserver' . camelize('accessibility_aid_admin'); no auto_loader entry.
 *
 * @package  AccessibilityAid
 * @license  https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License v2.0
 */

if (!defined('IS_ADMIN_FLAG') || IS_ADMIN_FLAG !== true) {
    die('Illegal Access');
}

class zcObserverAccessibilityAidAdmin extends base
{
    public function __construct()
    {
        $this->syncPluginName();
    }

    protected function syncPluginName()
    {
        global $db;

        $page = isset($_GET['cmd']) ? (string)$_GET['cmd'] : '';
        if ($page !== 'plugin_manager' || !defined('TABLE_PLUGIN_CONTROL') || !defined('ACCESSIBILITY_AID_STATUS')
            || !isset($db) || !is_object($db)) {
            return;
        }

        $expected = 'Accessibility Aid';
        if (ACCESSIBILITY_AID_STATUS !== 'true') {
            $expected .= ' - Mod Not Turned On';
        }

        $result = $db->Execute(
            "SELECT name FROM " . TABLE_PLUGIN_CONTROL . "
              WHERE unique_key = 'AccessibilityAid'
              LIMIT 1"
        );
        if ($result->EOF || $result->fields['name'] === $expected) {
            return;
        }

        $db->Execute(
            "UPDATE " . TABLE_PLUGIN_CONTROL . "
                SET name = '" . zen_db_input($expected) . "'
              WHERE unique_key = 'AccessibilityAid'
              LIMIT 1"
        );
    }
}
