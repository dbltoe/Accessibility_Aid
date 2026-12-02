<?php
/**
 * Accessibility Aid -- Plugin Manager installer.
 *
 * Uses only what every supported Zen Cart release has (v1.5.8 through v3.0.0):
 * executeInstallerSql() for all database work (the addConfigurationKey() helpers are
 * 2.x only), and executeUpgrade() with an optional argument (v1.5.8 passes none).
 * Every step is idempotent, so an upgrade is a re-run of the install.
 *
 * @package  AccessibilityAid
 * @license  https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License v2.0
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    public const CONFIG_GROUP_TITLE = 'Accessibility Aid';
    public const ADMIN_PAGE_KEYS = ['configAccessibilityAid'];
    public const PLUGIN_KEY = 'AccessibilityAid';
    public const PLUGIN_BASE_NAME = 'Accessibility Aid';
    public const PLUGIN_OFF_SUFFIX = ' - Mod Not Turned On';

    protected function executeInstall()
    {
        $configGroupId = $this->aaidGetOrCreateConfigGroup();
        if ($configGroupId === 0) {
            $this->errorContainer->addError(0, 'Accessibility Aid could not create its configuration group.', true);
            return false;
        }

        if ($this->aaidAddConfigurationKeys($configGroupId) === false) {
            $this->errorContainer->addError(0, 'Accessibility Aid could not save its settings.', true);
            return false;
        }
        $this->aaidRegisterAdminPages($configGroupId);
        $this->aaidSyncPluginControlName(false);
        $this->aaidRefreshPluginDescription();

        // No quotes in log messages: zen_record_admin_activity() backslashes them.
        $this->aaidLog('Accessibility Aid: installed/upgraded. The button shows on every storefront page while Enable Accessibility Aid is true.', 'warning');

        return true;
    }

    /**
     * v1.5.8 calls this with no argument; v2.x and v3.x pass $oldVersion.
     */
    protected function executeUpgrade($oldVersion = null)
    {
        return $this->executeInstall();
    }

    protected function executeUninstall()
    {
        zen_deregister_admin_pages(self::ADMIN_PAGE_KEYS);

        $groupId = $this->aaidGetConfigGroupId();
        if ($groupId > 0) {
            $this->executeInstallerSql(
                "DELETE FROM " . TABLE_CONFIGURATION . " WHERE configuration_group_id = " . $groupId
            );
            $this->executeInstallerSql(
                "DELETE FROM " . TABLE_CONFIGURATION_GROUP . " WHERE configuration_group_id = " . $groupId
            );
        }
        // Keys are also removed by name, in case a store moved one to another group.
        // Accessibility Aid Pro's keys (ACCESSIBILITY_AID_PRO_*) share the prefix and
        // must survive: a store uninstalls this plugin once Pro is in.
        $this->executeInstallerSql(
            "DELETE FROM " . TABLE_CONFIGURATION . "
              WHERE configuration_key LIKE 'ACCESSIBILITY\_AID\_%'
                AND configuration_key NOT LIKE 'ACCESSIBILITY\_AID\_PRO\_%'"
        );

        // Put the plain name back: v1.5.8 to v2.1 never rewrite it for an existing row,
        // and the admin file that keeps it current stops loading once uninstalled.
        $this->aaidSyncPluginControlName(true);
        $this->aaidRefreshPluginDescription();

        $this->aaidLog('Accessibility Aid: uninstalled. Settings removed; no template file was ever changed. Visitor choices stay only in their own browsers, unused.', 'warning');

        return true;
    }

    /**
     * Guarded: a missing logger must never fail an install or uninstall.
     */
    protected function aaidLog($message, $severity = 'info')
    {
        if (function_exists('zen_record_admin_activity')) {
            zen_record_admin_activity($message, $severity);
        }
    }

    /**
     * @param bool $clean true forces the plain name (uninstall)
     */
    protected function aaidSyncPluginControlName($clean = false)
    {
        if (!defined('TABLE_PLUGIN_CONTROL')) {
            return true;
        }

        $name = self::PLUGIN_BASE_NAME;
        if (!$clean && $this->aaidGetConfigValue('ACCESSIBILITY_AID_STATUS', 'true') !== 'true') {
            $name .= self::PLUGIN_OFF_SUFFIX;
        }

        return $this->executeInstallerSql(
            "UPDATE " . TABLE_PLUGIN_CONTROL . "
                SET name = '" . $this->dbConn->prepare_input($name) . "'
              WHERE unique_key = '" . $this->dbConn->prepare_input(self::PLUGIN_KEY) . "'
              LIMIT 1"
        );
    }

    /**
     * Save the manifest's description again now the Settings page is registered or
     * removed. Needed on v1.5.8, v2.0 and v2.1, which keep the description they saw
     * first; harmless on v2.2 and later.
     */
    protected function aaidRefreshPluginDescription()
    {
        if (!defined('TABLE_PLUGIN_CONTROL')) {
            return true;
        }
        $manifest = require dirname(__DIR__) . '/manifest.php';
        if (!is_array($manifest) || !isset($manifest['pluginDescription'])) {
            return true;
        }

        return $this->executeInstallerSql(
            "UPDATE " . TABLE_PLUGIN_CONTROL . "
                SET description = '" . $this->dbConn->prepare_input($manifest['pluginDescription']) . "'
              WHERE unique_key = '" . $this->dbConn->prepare_input(self::PLUGIN_KEY) . "'
              LIMIT 1"
        );
    }

    protected function aaidGetConfigGroupId()
    {
        $check = $this->dbConn->Execute(
            "SELECT configuration_group_id
               FROM " . TABLE_CONFIGURATION_GROUP . "
              WHERE configuration_group_title = '" . $this->dbConn->prepare_input(self::CONFIG_GROUP_TITLE) . "'
              LIMIT 1"
        );

        return ($check->EOF) ? 0 : (int)$check->fields['configuration_group_id'];
    }

    protected function aaidGetOrCreateConfigGroup()
    {
        $groupId = $this->aaidGetConfigGroupId();
        if ($groupId > 0) {
            return $groupId;
        }

        $created = $this->executeInstallerSql(
            "INSERT INTO " . TABLE_CONFIGURATION_GROUP . "
                (configuration_group_title, configuration_group_description, sort_order, visible)
             VALUES
                ('" . $this->dbConn->prepare_input(self::CONFIG_GROUP_TITLE) . "',
                 'Settings for the Accessibility Aid button on the storefront.',
                 0, 1)"
        );
        if ($created === false) {
            return 0;
        }

        $groupId = $this->aaidGetConfigGroupId();
        if ($groupId > 0) {
            // Zen Cart convention: a configuration group's sort_order matches its id.
            $this->executeInstallerSql(
                "UPDATE " . TABLE_CONFIGURATION_GROUP . "
                    SET sort_order = $groupId
                  WHERE configuration_group_id = $groupId
                  LIMIT 1"
            );
        }

        return $groupId;
    }

    protected function aaidGetConfigValue($key, $default = '')
    {
        $check = $this->dbConn->Execute(
            "SELECT configuration_value
               FROM " . TABLE_CONFIGURATION . "
              WHERE configuration_key = '" . $this->dbConn->prepare_input($key) . "'
              LIMIT 1"
        );

        return ($check->EOF) ? $default : $check->fields['configuration_value'];
    }

    protected function aaidRegisterAdminPages($configGroupId)
    {
        // zen_register_admin_page() is a plain INSERT, so clear first.
        zen_deregister_admin_pages(self::ADMIN_PAGE_KEYS);

        zen_register_admin_page(
            'configAccessibilityAid',
            'BOX_CONFIGURATION_ACCESSIBILITY_AID',
            'FILENAME_CONFIGURATION',
            'gID=' . $configGroupId,
            'configuration',
            'Y',
            $configGroupId
        );
    }

    protected function aaidSqlOrNull($value)
    {
        if ($value === '' || $value === null) {
            return 'NULL';
        }

        return "'" . $this->dbConn->prepare_input($value) . "'";
    }

    /**
     * INSERT IGNORE never resets a value the store owner set (configuration_key is
     * UNIQUE in every release); the second statement then refreshes only what belongs
     * to the plugin: title, help text, order and input type.
     */
    protected function aaidAddConfigurationKeys($configGroupId)
    {
        foreach ($this->aaidConfigurationKeys() as $key) {
            $insert =
                "INSERT IGNORE INTO " . TABLE_CONFIGURATION . "
                    (configuration_title, configuration_key, configuration_value, configuration_description,
                     configuration_group_id, sort_order, date_added, use_function, set_function, val_function)
                 VALUES
                    ('" . $this->dbConn->prepare_input($key['title']) . "',
                     '" . $this->dbConn->prepare_input($key['key']) . "',
                     '" . $this->dbConn->prepare_input($key['value']) . "',
                     '" . $this->dbConn->prepare_input($key['description']) . "',
                     " . (int)$configGroupId . ",
                     " . (int)$key['sort_order'] . ",
                     now(),
                     NULL,
                     " . $this->aaidSqlOrNull($key['set_function']) . ",
                     NULL)";
            if ($this->executeInstallerSql($insert) === false) {
                return false;
            }

            $update =
                "UPDATE " . TABLE_CONFIGURATION . "
                    SET configuration_title = '" . $this->dbConn->prepare_input($key['title']) . "',
                        configuration_description = '" . $this->dbConn->prepare_input($key['description']) . "',
                        configuration_group_id = " . (int)$configGroupId . ",
                        sort_order = " . (int)$key['sort_order'] . ",
                        set_function = " . $this->aaidSqlOrNull($key['set_function']) . ",
                        last_modified = now()
                  WHERE configuration_key = '" . $this->dbConn->prepare_input($key['key']) . "'
                  LIMIT 1";
            if ($this->executeInstallerSql($update) === false) {
                return false;
            }
        }

        return true;
    }

    /**
     * Titles are Title Case and end in a colon, or a question mark for yes/no.
     */
    protected function aaidConfigurationKeys()
    {
        return [
            [
                'key' => 'ACCESSIBILITY_AID_STATUS',
                'title' => 'Enable Accessibility Aid?',
                'value' => 'true',
                'description' => '<strong>true</strong> shows the Accessibility Aid button on every storefront page; <strong>false</strong> hides it without uninstalling. Visitors\' saved choices stay in their own browsers either way.',
                'sort_order' => 10,
                'set_function' => "zen_cfg_select_option(array('true', 'false'), ",
            ],
            [
                'key' => 'ACCESSIBILITY_AID_POSITION',
                'title' => 'Button Position:',
                'value' => 'bottom-right',
                'description' => 'Which corner of the screen the button sits in. The panel opens from the same corner.',
                'sort_order' => 20,
                'set_function' => "zen_cfg_select_option(array('bottom-right', 'bottom-left', 'top-right', 'top-left'), ",
            ],
            [
                'key' => 'ACCESSIBILITY_AID_COLOR',
                'title' => 'Button Color:',
                'value' => '#1a4fa0',
                'description' => 'A six-digit color code such as <code>#1a4fa0</code> (the default, a dark blue). The icon on the button turns white or black, whichever stands out more, and the button always has a white and dark ring so it shows on any background. Anything that is not a six-digit color code uses the default.',
                'sort_order' => 30,
                'set_function' => '',
            ],
            [
                'key' => 'ACCESSIBILITY_AID_STATEMENT',
                'title' => 'Accessibility Statement Link:',
                'value' => '',
                'description' => 'The address of your store\'s own accessibility statement page, for example an EZ-Page: either a full address starting with <code>https://</code>, or one starting with <code>index.php?</code> (taken from your store\'s own folder, so it works from every page) or <code>/</code>. The panel shows an <em>Accessibility Statement</em> link to it. Leave empty for no link.',
                'sort_order' => 40,
                'set_function' => '',
            ],
        ];
    }
}
