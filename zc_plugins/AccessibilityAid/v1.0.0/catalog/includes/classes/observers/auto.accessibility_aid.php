<?php
/**
 * Accessibility Aid -- storefront observer.
 *
 * Found and constructed by includes/init_includes/init_observers.php for every
 * installed plugin; the class name must be 'zcObserver' . camelize('accessibility_aid').
 * No auto_loader entry: one would load this file twice and fatal.
 *
 * The tag goes in just before </head> (NOTIFY_HTML_HEAD_END). A template that dropped
 * that notifier still gets it just before </body> (NOTIFY_FOOTER_END). It is printed
 * once at most. Both notifiers exist in stock templates from v1.5.8 through v3.0.0; a
 * very old custom template with neither gets no button (see the README).
 *
 * @package  AccessibilityAid
 * @license  https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License v2.0
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

if (!function_exists('aaid_tag')) {
    require_once dirname(__DIR__, 2) . '/functions/extra_functions/accessibility_aid_functions.php';
}

class zcObserverAccessibilityAid extends base
{
    /**
     * @var bool
     */
    protected $printed = false;

    public function __construct()
    {
        $this->attach($this, ['NOTIFY_HTML_HEAD_END', 'NOTIFY_FOOTER_END']);
    }

    public function updateNotifyHtmlHeadEnd($class, $eventID, $param1 = null)
    {
        $this->printTag();
    }

    public function updateNotifyFooterEnd($class, $eventID, $param1 = null)
    {
        $this->printTag();
    }

    protected function printTag()
    {
        // Pro, when installed and enabled, prints the one button instead.
        if ($this->printed || !aaid_is_enabled() || aaid_pro_is_active()) {
            return;
        }
        $this->printed = true;
        echo aaid_tag();
    }
}
