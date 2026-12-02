<?php
/**
 * Accessibility Aid -- storefront functions.
 *
 * Builds the one tag the plugin adds to a page:
 *
 *   <script src=".../accessibility-aid.js" data-settings="{...}" defer></script>
 *
 * The settings travel as JSON in an attribute, escaped once, so the page gets no inline
 * script (stores with a Content Security Policy keep working). Every value is checked
 * here against a fixed list or pattern, and checked again by the widget itself.
 *
 * @package  AccessibilityAid
 * @license  https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License v2.0
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

/**
 * Widget label key => this plugin's language constant. Only constants the store's
 * language file defines are sent; the widget has English built in for the rest.
 */
function aaid_label_constants()
{
    return [
        'title' => 'ACCESSIBILITY_AID_LABEL_TITLE',
        'close' => 'ACCESSIBILITY_AID_LABEL_CLOSE',
        'reset' => 'ACCESSIBILITY_AID_LABEL_RESET',
        'statement' => 'ACCESSIBILITY_AID_LABEL_STATEMENT',
        'creditBy' => 'ACCESSIBILITY_AID_LABEL_CREDIT_BY',
        'off' => 'ACCESSIBILITY_AID_LABEL_OFF',
        'level' => 'ACCESSIBILITY_AID_LABEL_LEVEL',
        'textSize' => 'ACCESSIBILITY_AID_LABEL_TEXT_SIZE',
        'lineSpacing' => 'ACCESSIBILITY_AID_LABEL_LINE_SPACING',
        'letterSpacing' => 'ACCESSIBILITY_AID_LABEL_LETTER_SPACING',
        'contrast' => 'ACCESSIBILITY_AID_LABEL_CONTRAST',
        'contrast1' => 'ACCESSIBILITY_AID_LABEL_CONTRAST_MORE',
        'contrast2' => 'ACCESSIBILITY_AID_LABEL_CONTRAST_DARK',
        'contrast3' => 'ACCESSIBILITY_AID_LABEL_CONTRAST_LIGHT',
        'grayscale' => 'ACCESSIBILITY_AID_LABEL_GRAYSCALE',
        'links' => 'ACCESSIBILITY_AID_LABEL_LINKS',
        'font' => 'ACCESSIBILITY_AID_LABEL_FONT',
        'animations' => 'ACCESSIBILITY_AID_LABEL_ANIMATIONS',
    ];
}

/**
 * @param string $key
 * @param string $default
 * @return string
 */
function aaid_config($key, $default = '')
{
    return defined($key) ? (string)constant($key) : $default;
}

/**
 * @return bool
 */
function aaid_is_enabled()
{
    return aaid_config('ACCESSIBILITY_AID_STATUS', 'false') === 'true';
}

/**
 * Accessibility Aid Pro is installed and enabled in Plugin Manager: its storefront
 * observer class is loaded (Zen Cart loads observers only for enabled plugins). Pro
 * prints its own button then, so this plugin stands aside and a page never gets two.
 * Uninstalling or disabling Pro brings this plugin's button straight back.
 *
 * @return bool
 */
function aaid_pro_is_active()
{
    return class_exists('zcObserverAccessibilityAidPro', false);
}

/**
 * @return string
 */
function aaid_charset()
{
    return defined('CHARSET') ? (string)CHARSET : 'utf-8';
}

/**
 * Plain text from a language constant or setting: entities decoded (Zen Cart's admin
 * stores & as &amp;), converted to UTF-8 for JSON.
 *
 * @param string $value
 * @return string
 */
function aaid_plain($value)
{
    $charset = aaid_charset();
    $text = html_entity_decode((string)$value, ENT_QUOTES | ENT_HTML5, $charset);
    if (strtolower($charset) !== 'utf-8' && function_exists('mb_convert_encoding')) {
        $text = (string)mb_convert_encoding($text, 'UTF-8', $charset);
    }

    return trim($text);
}

/**
 * @param string $value
 * @return string one of the four corners
 */
function aaid_position($value)
{
    $allowed = ['bottom-right', 'bottom-left', 'top-right', 'top-left'];

    return in_array($value, $allowed, true) ? $value : 'bottom-right';
}

/**
 * @param string $value
 * @return string a #rrggbb color
 */
function aaid_color($value)
{
    $value = trim((string)$value);

    return preg_match('~^#[0-9a-fA-F]{6}$~', $value) === 1 ? $value : '#1a4fa0';
}

/**
 * The statement link: a full http(s) address, or one relative to the store
 * ("index.php?...", "/..."). Anything else, including other schemes and
 * protocol-relative "//host" addresses, gives no link.
 *
 * @param string $value
 * @return string '' for none
 */
function aaid_statement_url($value)
{
    $url = aaid_plain($value);
    if ($url === '' || strlen($url) > 500 || preg_match('~[\s<>"\'\\\\]~', $url) === 1) {
        return '';
    }
    if (preg_match('~^https?://[^/?#]+~i', $url) === 1) {
        return $url;
    }
    if (strpos($url, '//') === 0) {
        return '';
    }
    if (strpos($url, ':') !== false) {
        return '';
    }
    if ($url[0] === '/') {
        return $url;
    }
    // "index.php?..." is anchored to the store's own folder, so it points to the same
    // page from every URL, including search-engine-friendly ones in subfolders.
    if (stripos($url, 'index.php?') === 0) {
        return (defined('DIR_WS_CATALOG') ? DIR_WS_CATALOG : '/') . $url;
    }

    return '';
}

/**
 * Everything the widget is told.
 *
 * @return array
 */
function aaid_settings()
{
    $settings = [
        'position' => aaid_position(aaid_config('ACCESSIBILITY_AID_POSITION', 'bottom-right')),
        'color' => aaid_color(aaid_config('ACCESSIBILITY_AID_COLOR', '#1a4fa0')),
    ];

    $statement = aaid_statement_url(aaid_config('ACCESSIBILITY_AID_STATEMENT', ''));
    if ($statement !== '') {
        $settings['statement'] = $statement;
    }

    $labels = [];
    foreach (aaid_label_constants() as $key => $constant) {
        if (!defined($constant)) {
            continue;
        }
        $text = aaid_plain(constant($constant));
        if ($text !== '' && strlen($text) <= 240) {
            $labels[$key] = $text;
        }
    }
    if ($labels !== []) {
        $settings['labels'] = $labels;
    }

    return $settings;
}

/**
 * The web path of the widget file shipped in this plugin, worked out from this file's
 * location so the version folder can change without an edit.
 *
 * @return string '' if the file is missing
 */
function aaid_script_href()
{
    $pluginRoot = dirname(__DIR__, 4);
    $relative = 'zc_plugins/' . basename(dirname($pluginRoot)) . '/' . basename($pluginRoot)
        . '/catalog/includes/javascript/accessibility-aid.js';
    $catalog = defined('DIR_FS_CATALOG') ? DIR_FS_CATALOG : '';
    $version = '';
    if ($catalog !== '') {
        if (!is_file($catalog . $relative)) {
            return '';
        }
        // The file's time in the address: stores that let browsers keep plugin scripts for a
        // long time still hand out a changed file the moment it is replaced.
        $mtime = @filemtime($catalog . $relative);
        if ($mtime !== false) {
            $version = '?v=' . $mtime;
        }
    }
    $base = defined('DIR_WS_CATALOG') ? DIR_WS_CATALOG : '/';

    return $base . $relative . $version;
}

/**
 * The tag, or '' when there is nothing to add.
 *
 * @return string
 */
function aaid_tag()
{
    $href = aaid_script_href();
    if ($href === '') {
        return '';
    }

    $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
    }
    $json = json_encode(aaid_settings(), $flags);
    if (!is_string($json)) {
        $json = '{}';
    }

    return '<script src="' . htmlspecialchars($href, ENT_QUOTES, aaid_charset())
        . '" data-settings="' . htmlspecialchars($json, ENT_QUOTES, 'UTF-8')
        . '" defer></script>' . "\n";
}
