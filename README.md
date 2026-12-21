# Accessibility Aid

Version 1.0.0 · Zen Cart 1.5.8 through 3.0.0 · PHP 7.4 through 8.5 · GPL v2 · by myZenCartZone.com (dbltoe)

Adds a small accessibility button to every storefront page. Visitors who find a page hard to read can make the text bigger, space it out, change the contrast and more, and their choices follow them from page to page. No template file is changed.

## An aid, not a fix

Accessibility Aid helps visitors adjust how your pages look and read. It does not make a store accessible or compliant with any law or standard, and it does not change how your pages are built. A store that needs to meet a standard still needs its own pages, images, forms and checkout to meet it.

## What it does

A round button sits in a corner of every storefront page. It opens a panel with these tools:

| Tool | What it does |
| --- | --- |
| Bigger Text | Four steps, from 20% to 80% larger. It reaches text sized in pixels too, which most page zoom settings miss, and text that appears after the page loads. |
| Line Spacing | Three steps of extra space between lines. |
| Letter Spacing | Three steps of extra space between letters and words. |
| High Contrast | More Contrast, then Dark Contrast (white text, yellow links on black), then Light Contrast (black text, blue links on white). |
| Grayscale | Removes color from the page. |
| Highlight Links | Underlines every link and gives it a yellow background. |
| Readable Font | Switches the page to a plain, easy-to-read font. Icon fonts are left alone. |
| Stop Animations | Ends moving effects, pauses videos that play by themselves, and pauses Bootstrap slideshows. |
| Reset All | Turns everything off. |

The panel also shows an **Accessibility Statement** link if you give it one, and a small "by myZenCartZone.com" credit line.

Choices are saved in the visitor's own browser for your store, so they carry from page to page and visit to visit. Nothing is tracked, no cookie is set, and nothing is sent anywhere: the button only loads one file from your own store.

The button and panel work fully from the keyboard: Tab reaches the button, Enter or Space opens the panel and moves to the first tool, Escape closes it and puts focus back on the button. Every control is a real button with a visible focus ring, and the panel's colors meet WCAG AAA contrast.

## Installing

1. Upload the `zc_plugins/AccessibilityAid/` directory from this package so it lands at `<your store>/zc_plugins/AccessibilityAid/v1.0.0/`. Nothing goes anywhere else.
2. In your admin, go to **Modules → Plugin Manager**, select **Accessibility Aid**, and click **Install**.
3. Open your storefront. The button is in the bottom right corner.

The installer creates an **Accessibility Aid** group under **Configuration**. If the menu entry doesn't show straight away, log out of the admin and back in; Zen Cart caches the menu per session.

Once it's installed, a superuser can open this guide from the **ReadMe** button in Plugin Manager.

> Always make backups before adding or editing any mod. As always, no warranty or guarantee is applied or implied.

## Settings

Under **Configuration → Accessibility Aid**, or the **Settings** button in Plugin Manager.

| Setting | What it does |
| --- | --- |
| Enable Accessibility Aid? | **true** shows the button on every storefront page; **false** hides it without uninstalling. |
| Button Position: | Which corner the button sits in: bottom-right (the default), bottom-left, top-right or top-left. The panel opens from the same corner. |
| Button Color: | A six-digit color code such as `#1a4fa0` (the default, a dark blue). The icon turns white or black, whichever stands out more. Anything else uses the default. |
| Accessibility Statement Link: | The address of your own accessibility statement page, for example an EZ-Page. A full address starting with `https://`, or one starting with `index.php?` (taken from your store's own folder, so it works from every page, search-engine-friendly URLs included) or `/`. Leave it empty for no link. |

## Changing the words

The words on the button and panel are in `zc_plugins/AccessibilityAid/v1.0.0/catalog/includes/languages/english/extra_definitions/lang.accessibility_aid.php`. To translate them, copy that file to the same place under your other language's folder (for example `.../languages/spanish/extra_definitions/lang.accessibility_aid.php`) and change the words on the right. Use plain text only. In the Level label, `{n}` and `{m}` become the step and the number of steps.

## Accessibility Aid Pro

Accessibility Aid Pro has everything here plus a reading guide, a reading mask, a bigger cursor, hide images, mute media, read aloud with the browser's own voice, and an optional translate menu, along with more button choices: offset from the corner, icon, size and hiding the credit line. It is sold on myZenCartZone.com. The free plugin's settings page carries one short note about it; your visitors never see it.

Pro installs beside this plugin and copies its four settings. While Pro is installed and enabled, this plugin stands aside so a page never shows two buttons, and its settings page says so. You can then uninstall this plugin; uninstalling it never touches Pro's settings. If Pro is later disabled or uninstalled, this plugin's button comes back.

## How it works

On every storefront page the plugin adds one tag just before `</head>`: a script from the plugin's own folder, with your settings in a `data-settings` attribute. There is no inline script, so a store with a Content Security Policy that allows its own scripts keeps working. If a custom template has dropped the `</head>` notifier, the tag goes just before `</body>` instead.

The panel lives in its own shadow root, so your template's styles can't change it and its styles can't leak into your template. The page tools work by adding classes to the page's `<html>` element and are removed again by Reset All or by turning a tool off.

## Upgrading the plugin

Put the new version folder beside the old one under `zc_plugins/AccessibilityAid/`, then click **Upgrade** in Plugin Manager. Your settings are kept; only labels and help text are refreshed. Remove the old version folder afterwards.

## Uninstalling

Click **Uninstall** in Plugin Manager. The settings and the Configuration group are removed and the button disappears from the storefront. No template file was ever changed, so there is nothing else to undo. Visitors' saved choices stay unused in their own browsers.

## Troubleshooting

### The button doesn't appear

Check that **Enable Accessibility Aid?** is **true**. If it is, view the page source and look for `accessibility-aid.js`. If it isn't there at all, your template's `common/html_header.php` and `common/tpl_main_page.php` may predate the notifiers Zen Cart has used since 1.5.8 (`NOTIFY_HTML_HEAD_END` and `NOTIFY_FOOTER_END`); compare them with `template_default`. If the tag is there, open the browser's console for an error.

### The script file gives a 404 or 403

The file is served from `zc_plugins/AccessibilityAid/v1.0.0/catalog/includes/javascript/`. Zen Cart's own `zc_plugins/.htaccess` allows `.js` files there. If your server ignores `.htaccess` files, it needs the same rule.

### Plugin Manager says "Mod Not Turned On"

That means **Enable Accessibility Aid?** is **false**. Set it to **true** and the note goes away.

## Support

Questions and reports are welcome in the Zen Cart forum support thread (https://www.zen-cart.com/threads/207582?page=1#post-1348484), which the Forum Thread button in Plugin Manager also opens. It helps to say your Zen Cart version, your template, the browser and device, and what you see.

## Compatibility

| Item | What is supported |
| --- | --- |
| Zen Cart | v1.5.8 through v3.0.0, one codebase |
| PHP | 7.4 through 8.5 |
| Templates | Any template that fires the stock head or footer notifiers |
| Browsers | Current Chrome and Edge (tested). Firefox and Safari have not been tested yet |
| Database | Four rows in `configuration` and one group. No tables of its own. |
| Assets | One script, served from the plugin directory. No CDN, no external services, no cookies. |

## Donations

This plugin is free. If it has saved you time or money, a donation is always welcome.

- Donate to JEANDRET, who maintains this plugin: https://myzencartzone.com/index.php?main_page=page&id=215
- Donate to Zen Cart, the free, open-source software this plugin runs on: https://www.zen-cart.com/donate

## Changelog

See `CHANGELOG.md`. Version 1.0.0 is the first release.

## License

Accessibility Aid is free software under the GNU General Public License, version 2 (https://www.gnu.org/licenses/old-licenses/gpl-2.0.html); the full text is in `LICENSE`. Copyright © 2026 myZenCartZone.com (dbltoe).
