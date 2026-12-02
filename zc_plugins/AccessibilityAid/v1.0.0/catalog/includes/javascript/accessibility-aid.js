/*!
 * Accessibility Aid 1.0.0 (free) - https://myzencartzone.com/
 * Copyright (C) 2026 myZenCartZone.com (dbltoe)
 * License: GNU General Public License v2 - https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 *
 * An aid that lets visitors adjust how a page looks and reads. It does not make a site accessible
 * or compliant, and it does not change how the site is built.
 */
(function () {
  'use strict';

  if (window.AccessibilityAid) {
    return;
  }

  var VERSION = '1.0.0';
  var EDITION = 'free';
  var HOST_ID = 'accessibility-aid';
  var STORE_KEY = 'accessibilityAid';
  // Statement page used when a site gives none. Empty until that page exists on myzencartzone.com.
  var STATEMENT_FALLBACK = '';
  var CREDIT_URL = 'https://myzencartzone.com/';
  var SVG_NS = 'http://www.w3.org/2000/svg';
  var thisScript = document.currentScript;

  /* ------------------------------------------------------------------ labels */

  var LANGUAGES = {
    en: {
      title: 'Accessibility Aid',
      close: 'Close',
      reset: 'Reset All',
      statement: 'Accessibility Statement',
      creditBy: 'by',
      off: 'Off',
      level: 'Level {n} of {m}',
      textSize: 'Bigger Text',
      lineSpacing: 'Line Spacing',
      letterSpacing: 'Letter Spacing',
      contrast: 'High Contrast',
      contrast1: 'More Contrast',
      contrast2: 'Dark Contrast',
      contrast3: 'Light Contrast',
      grayscale: 'Grayscale',
      links: 'Highlight Links',
      font: 'Readable Font',
      animations: 'Stop Animations',
      guide: 'Reading Guide',
      mask: 'Reading Mask',
      cursor: 'Bigger Cursor',
      images: 'Hide Images',
      mute: 'Mute Media',
      speech: 'Read Aloud',
      translate: 'Translate Page',
      original: 'Original Language'
    }
  };

  /* ---------------------------------------------------------------- settings */

  // Every setting is checked against a fixed list or pattern. Nothing from the settings is ever
  // written as HTML: labels go in with textContent and the statement is only ever a link address.
  function readSettings() {
    // Settings come from window.AccessibilityAidSettings, or from a data-settings attribute holding
    // JSON on this script's own tag (what the Zen Cart plugins print: no inline script needed).
    var raw = window.AccessibilityAidSettings;
    if ((!raw || typeof raw !== 'object') && thisScript && thisScript.dataset && thisScript.dataset.settings) {
      try {
        raw = JSON.parse(thisScript.dataset.settings);
      } catch (e) {
        raw = null;
      }
    }
    if (!raw || typeof raw !== 'object' || Array.isArray(raw)) {
      raw = {};
    }
    if (thisScript && thisScript.dataset) {
      ['position', 'color', 'statement'].forEach(function (k) {
        if (raw[k] === undefined && thisScript.dataset[k] !== undefined) {
          raw[k] = thisScript.dataset[k];
        }
      });
    }

    var s = {
      position: oneOf(raw.position, ['bottom-right', 'bottom-left', 'top-right', 'top-left'], 'bottom-right'),
      color: /^#[0-9a-f]{6}$/i.test(String(raw.color || '')) ? String(raw.color) : '#1a4fa0',
      statement: safeUrl(raw.statement) || STATEMENT_FALLBACK,
      offsetX: 20,
      offsetY: 20,
      size: 'medium',
      icon: 'person',
      language: 'en',
      hideCredit: false,
      translate: false
    };

    var base = LANGUAGES[s.language];
    var labels = {};
    var custom = raw.labels && typeof raw.labels === 'object' ? raw.labels : {};
    Object.keys(base).forEach(function (k) {
      var v = custom[k];
      labels[k] = typeof v === 'string' && v.trim() !== '' && v.length <= 80 ? v.trim() : base[k];
    });
    s.labels = labels;
    return s;
  }

  function oneOf(value, list, fallback) {
    return list.indexOf(value) !== -1 ? value : fallback;
  }

  function intRange(value, min, max, fallback) {
    var n = parseInt(value, 10);
    return isNaN(n) ? fallback : Math.min(max, Math.max(min, n));
  }

  function safeUrl(value) {
    if (typeof value !== 'string' || value.length > 500) {
      return '';
    }
    try {
      var u = new URL(value, window.location.href);
      return u.protocol === 'https:' || u.protocol === 'http:' ? u.href : '';
    } catch (e) {
      return '';
    }
  }

  /* ------------------------------------------------------------------- tools */

  // levels: how many steps a button cycles through before going back to Off.
  // names: optional label keys for each step (otherwise "Level n of m").
  var TOOLS = [
    { id: 'textSize', levels: 4, icon: 'M3 18 8 6l5 12M5 14h6M18 8v6M15 11h6' },
    { id: 'lineSpacing', levels: 3, icon: 'M10 6h11M10 12h11M10 18h11M5 4v16M3 6l2-2 2 2M3 18l2 2 2-2' },
    { id: 'letterSpacing', levels: 3, icon: 'M3 15 6.5 5 10 15M4.2 11.5h4.6M14 15l3.5-10L21 15M15.2 11.5h4.6M3 19h18' },
    { id: 'contrast', levels: 3, names: ['contrast1', 'contrast2', 'contrast3'], icon: 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 3v18', fill: 'M12 3a9 9 0 0 1 0 18z' },
    { id: 'grayscale', levels: 1, icon: 'M12 3c3 4.2 6 7.4 6 11a6 6 0 0 1-12 0c0-3.6 3-6.8 6-11z' },
    { id: 'links', levels: 1, icon: 'M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1' },
    { id: 'font', levels: 1, icon: 'M3 18 8 6l5 12M5 14h6M18.5 11a3 3 0 1 0 0 6 3 3 0 0 0 0-6zM21.5 10v8' },
    { id: 'animations', levels: 1, icon: 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM10 9v6M14 9v6' }
  ];

  var TEXT_FACTORS = [1, 1.2, 1.4, 1.6, 1.8];
  var LINE_HEIGHTS = ['', '1.5', '1.8', '2.1'];
  var LETTER_SPACING = ['', '0.06em', '0.12em', '0.18em'];
  var WORD_SPACING = ['', '0.1em', '0.16em', '0.24em'];

  var settings = readSettings();
  var L = settings.labels;
  var tools = TOOLS.filter(function (t) { return !t.needs || t.needs(); });
  var state = loadState();

  function loadState() {
    var out = {};
    try {
      var saved = JSON.parse(window.localStorage.getItem(STORE_KEY) || '{}');
      tools.forEach(function (t) {
        var v = saved && saved.t ? parseInt(saved.t[t.id], 10) : 0;
        out[t.id] = v > 0 && v <= t.levels ? v : 0;
      });
    } catch (e) {
      tools.forEach(function (t) { out[t.id] = 0; });
    }
    return out;
  }

  function saveState() {
    try {
      var any = tools.some(function (t) { return state[t.id] > 0; });
      if (any) {
        window.localStorage.setItem(STORE_KEY, JSON.stringify({ v: 1, t: state }));
      } else {
        window.localStorage.removeItem(STORE_KEY);
      }
    } catch (e) {
      // Private windows and blocked storage: the choices still work for this page.
    }
  }

  /* -------------------------------------------------------------- stylesheets */

  // Constructed stylesheets are not blocked by a Content Security Policy that forbids inline
  // <style>; older browsers fall back to a <style> element.
  function addSheet(root, css) {
    try {
      if ('adoptedStyleSheets' in root && typeof CSSStyleSheet === 'function' && CSSStyleSheet.prototype.replaceSync) {
        var sheet = new CSSStyleSheet();
        sheet.replaceSync(css);
        root.adoptedStyleSheets = root.adoptedStyleSheets.concat([sheet]);
        return;
      }
    } catch (e) {
      // fall through
    }
    var style = document.createElement('style');
    style.textContent = css;
    (root === document ? document.head : root).appendChild(style);
  }

  // The exclusion lists sit inside :where(), which gives them no selector weight, so the more
  // specific rules (links in contrast modes, Highlight Links) always win over the broad ones.
  var NOT_AID = ':where(:not(#' + HOST_ID + '))';
  var ICON_SKIP = ':where(:not(i):not([aria-hidden="true"]):not([class*="icon"]):not([class*="fa-"]):not([class^="fa"]):not([class*=" fa"]):not([class*="bi-"]):not([class*="glyphicon"]):not(.material-icons):not(.material-symbols-outlined))';
  var MEDIA_SKIP = ':where(:not(img):not(picture):not(video):not(canvas):not(svg):not(svg *))';

  function pageCss() {
    var css = '';
    for (var i = 1; i <= 3; i++) {
      css += 'html.aa-line-' + i + ' body ' + NOT_AID + '{line-height:' + LINE_HEIGHTS[i] + '!important}';
      css += 'html.aa-letter-' + i + ' body ' + NOT_AID + '{letter-spacing:' + LETTER_SPACING[i] + '!important;word-spacing:' + WORD_SPACING[i] + '!important}';
    }
    // Dark and light contrast. Yellow on black is 19.6:1 and #0000ee on white 9.4:1 (both AAA).
    css += 'html.aa-contrast-2 body,html.aa-contrast-2 body ' + NOT_AID + MEDIA_SKIP + '{background-color:#000!important;background-image:none!important;color:#fff!important;border-color:#fff!important;text-shadow:none!important;box-shadow:none!important}';
    css += 'html.aa-contrast-2 body a' + NOT_AID + ',html.aa-contrast-2 body a ' + NOT_AID + MEDIA_SKIP + '{color:#ff0!important}';
    css += 'html.aa-contrast-3 body,html.aa-contrast-3 body ' + NOT_AID + MEDIA_SKIP + '{background-color:#fff!important;background-image:none!important;color:#000!important;border-color:#000!important;text-shadow:none!important;box-shadow:none!important}';
    css += 'html.aa-contrast-3 body a' + NOT_AID + ',html.aa-contrast-3 body a ' + NOT_AID + MEDIA_SKIP + '{color:#0000ee!important}';
    css += 'html.aa-links body a[href]{text-decoration:underline!important;text-underline-offset:0.15em!important;outline:2px solid currentColor!important;outline-offset:2px!important}';
    css += 'html.aa-links body a[href]:not(:has(img)){background-color:#ff0!important;color:#000!important}';
    css += 'html.aa-font body ' + NOT_AID + ICON_SKIP + '{font-family:Verdana,"Atkinson Hyperlegible",Tahoma,Arial,Helvetica,sans-serif!important}';
    css += 'html.aa-animations *,html.aa-animations *::before,html.aa-animations *::after{animation-duration:0.001ms!important;animation-iteration-count:1!important;transition-duration:0.001ms!important;transition-delay:0s!important;scroll-behavior:auto!important}';
    return css;
  }

  /* ------------------------------------------------------------ applying tools */

  var root = document.documentElement;
  var textOriginals = [];

  function inAid(node) {
    return !!(node && node.nodeType === 1 && node.closest && node.closest('#' + HOST_ID));
  }
  var mutationTimer = 0;
  var observer = null;

  function apply() {
    tools.forEach(function (t) {
      var lv = state[t.id];
      for (var i = 1; i <= t.levels; i++) {
        var cls = t.levels > 1 ? 'aa-' + classStem(t.id) + '-' + i : 'aa-' + classStem(t.id);
        root.classList.toggle(cls, t.levels > 1 ? lv === i : lv > 0);
      }
    });

    // Filters go on <html>: the root element is the one place a filter does not break
    // position:fixed headers and menus (CSS Filter Effects, "containing block" rule).
    var filters = [];
    if (state.contrast === 1) {
      filters.push('contrast(1.4)');
    }
    if (state.grayscale) {
      filters.push('grayscale(1)');
    }
    if (filters.length) {
      root.style.setProperty('filter', filters.join(' '), 'important');
    } else {
      root.style.removeProperty('filter');
    }

    scaleText();
    pauseMotion(state.animations > 0);
    watchPage();
  }

  function classStem(id) {
    return {
      textSize: 'text', lineSpacing: 'line', letterSpacing: 'letter', contrast: 'contrast', grayscale: 'grayscale',
      links: 'links', font: 'font', animations: 'animations', guide: 'guide', mask: 'mask', cursor: 'cursor',
      images: 'images', mute: 'mute', speech: 'speech'
    }[id];
  }

  // Bigger Text: many sites size text in px, which scaling the root font does not reach, so every
  // element that holds text gets its own size: its original computed size times the factor.
  // Originals are all measured before any change, so nested sizes never compound.
  function scaleText() {
    restoreText();
    var factor = TEXT_FACTORS[state.textSize] || 1;
    if (factor === 1 || !document.body) {
      return;
    }
    var found = [];
    var walker = document.createTreeWalker(document.body, NodeFilter.SHOW_ELEMENT, {
      acceptNode: function (el) {
        if (el.id === HOST_ID || /^(SCRIPT|STYLE|NOSCRIPT|TEMPLATE|SVG|IFRAME|CANVAS)$/i.test(el.tagName)) {
          return NodeFilter.FILTER_REJECT;
        }
        return NodeFilter.FILTER_ACCEPT;
      }
    });
    var el;
    while ((el = walker.nextNode()) && found.length < 6000) {
      if (holdsText(el)) {
        found.push(el);
      }
    }
    var measured = found.map(function (e) {
      return {
        el: e,
        px: parseFloat(window.getComputedStyle(e).fontSize) || 16,
        value: e.style.getPropertyValue('font-size'),
        priority: e.style.getPropertyPriority('font-size')
      };
    });
    measured.forEach(function (m) {
      m.el.style.setProperty('font-size', (m.px * factor).toFixed(2) + 'px', 'important');
    });
    textOriginals = measured;
  }

  function holdsText(el) {
    if (/^(INPUT|TEXTAREA|SELECT|BUTTON)$/.test(el.tagName)) {
      return true;
    }
    for (var n = el.firstChild; n; n = n.nextSibling) {
      if (n.nodeType === 3 && n.nodeValue.trim() !== '') {
        return true;
      }
    }
    return false;
  }

  function restoreText() {
    textOriginals.forEach(function (m) {
      if (m.value) {
        m.el.style.setProperty('font-size', m.value, m.priority);
      } else {
        m.el.style.removeProperty('font-size');
      }
    });
    textOriginals = [];
  }

  // Stop Animations: the CSS rule ends CSS animations; this pauses videos that play by themselves
  // and Bootstrap carousels, and remembers them so turning the tool off resumes them.
  var pausedByAid = [];

  function pauseMotion(on) {
    if (on) {
      Array.prototype.forEach.call(document.querySelectorAll('video'), function (v) {
        if (!v.paused && (v.autoplay || v.loop || v.muted) && pausedByAid.indexOf(v) === -1) {
          v.pause();
          pausedByAid.push(v);
        }
      });
      carousels('pause');
    } else if (pausedByAid.length) {
      pausedByAid.forEach(function (v) {
        var p = v.play();
        if (p && p.catch) {
          p.catch(function () {});
        }
      });
      pausedByAid = [];
      carousels('cycle');
    }
  }

  function carousels(method) {
    var bs = window.bootstrap;
    if (!bs || !bs.Carousel || !bs.Carousel.getInstance) {
      return;
    }
    Array.prototype.forEach.call(document.querySelectorAll('.carousel'), function (c) {
      var inst = bs.Carousel.getInstance(c);
      if (inst && typeof inst[method] === 'function') {
        inst[method]();
      }
    });
  }


  // New content (menus, carts, lazy sections) gets the same treatment, checked at most every 400 ms.
  function watchPage() {
    var needed = state.textSize > 0 || state.animations > 0 || state.mute > 0;
    if (needed && !observer && window.MutationObserver && document.body) {
      observer = new MutationObserver(function (records) {
        var outside = records.some(function (r) { return !inAid(r.target) && r.target.id !== HOST_ID; });
        if (!outside || mutationTimer) {
          return;
        }
        mutationTimer = setTimeout(function () {
          mutationTimer = 0;
          if (state.textSize > 0) {
            scaleText();
          }
          if (state.animations > 0) {
            pauseMotion(true);
          }
        }, 400);
      });
      observer.observe(document.body, { childList: true, subtree: true });
    } else if (!needed && observer) {
      observer.disconnect();
      observer = null;
    }
  }

  /* -------------------------------------------------------------------- panel */

  function h(tag, attrs, children) {
    var el = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      if (k === 'text') {
        el.textContent = attrs[k];
      } else if (attrs[k] === true) {
        el.setAttribute(k, '');
      } else if (attrs[k] !== false && attrs[k] !== null && attrs[k] !== undefined) {
        el.setAttribute(k, attrs[k]);
      }
    });
    (children || []).forEach(function (c) {
      if (c) {
        el.appendChild(c);
      }
    });
    return el;
  }

  function icon(d, fillD) {
    var svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');
    var p = document.createElementNS(SVG_NS, 'path');
    p.setAttribute('d', d);
    svg.appendChild(p);
    if (fillD) {
      var f = document.createElementNS(SVG_NS, 'path');
      f.setAttribute('d', fillD);
      f.setAttribute('class', 'aa-fill');
      svg.appendChild(f);
    }
    return svg;
  }

  var LAUNCH_ICONS = {
    person: 'M12 2.5a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM4 8.5l8 1.5 8-1.5M12 10v5M8.5 21.5 12 15l3.5 6.5',
    circle: 'M12 1.5a10.5 10.5 0 1 0 0 21 10.5 10.5 0 0 0 0-21zM12 5a1.6 1.6 0 1 0 0 3.2A1.6 1.6 0 0 0 12 5zM6 9.5l6 1.2 6-1.2M12 10.7v3.8M9.3 19 12 14.5l2.7 4.5',
    text: 'M2.5 18 7.5 5l5 13M4.5 13.5h6M18 10a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7zM21.5 9v9'
  };
  var SIZES = { small: 44, medium: 56, large: 68 };

  function contrastText(hex) {
    var rgb = [1, 3, 5].map(function (i) {
      var c = parseInt(hex.substr(i, 2), 16) / 255;
      return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
    });
    var lum = 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
    return (1.05 / (lum + 0.05)) >= ((lum + 0.05) / 0.05) ? '#ffffff' : '#000000';
  }

  function panelCss() {
    var size = SIZES[settings.size];
    var vertical = settings.position.indexOf('top') === 0 ? 'top' : 'bottom';
    var horizontal = settings.position.indexOf('left') !== -1 ? 'left' : 'right';
    // In a bottom corner the distance includes --aa-lift: the height of a bar fixed along the bottom
    // of the screen (a template's phone toolbar, a cookie notice), set by keepClearOfBottomBars().
    var offY = vertical === 'bottom' ? 'calc(' + settings.offsetY + 'px + var(--aa-lift, 0px))' : settings.offsetY + 'px';
    var offX = settings.offsetX + 'px';
    return [
      ':host{all:initial!important;display:block!important;position:static!important}',
      '*{box-sizing:border-box;margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;line-height:1.35;letter-spacing:normal;word-spacing:normal;text-transform:none;font-style:normal;text-shadow:none}',
      '[hidden]{display:none!important}',
      '.aa-sr{position:absolute!important;width:1px!important;height:1px!important;padding:0!important;margin:-1px!important;overflow:hidden!important;clip:rect(0,0,0,0)!important;white-space:nowrap!important;border:0!important}',
      'svg{width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}',
      'svg .aa-fill{fill:currentColor;stroke:none}',
      'button,a,select{font-size:15px}',
      ':focus{outline:none}',
      ':focus-visible{outline:3px solid #111!important;outline-offset:2px!important;box-shadow:0 0 0 6px #fff!important}',
      '.aa-launch{position:fixed;' + vertical + ':' + offY + ';' + horizontal + ':' + offX + ';z-index:2147483647;width:' + size + 'px;height:' + size + 'px;border-radius:50%;border:3px solid #fff;background:' + settings.color + ';color:' + contrastText(settings.color) + ';display:flex;align-items:center;justify-content:center;cursor:pointer;box-shadow:0 0 0 2px #111,0 4px 12px rgba(0,0,0,.35);padding:0}',
      '.aa-launch svg{width:' + Math.round(size * 0.6) + 'px;height:' + Math.round(size * 0.6) + 'px;stroke-width:2.2}',
      '.aa-launch:focus-visible{outline:3px solid #111!important;outline-offset:3px!important;box-shadow:0 0 0 2px #fff,0 0 0 7px #fff!important}',
      '.aa-panel{position:fixed;' + vertical + ':calc(' + offY + ' + ' + (size + 12) + 'px);' + horizontal + ':' + offX + ';z-index:2147483647;width:min(380px,calc(100vw - 16px));max-height:calc(100vh - ' + (size + 40) + 'px - var(--aa-lift, 0px));overflow:auto;overscroll-behavior:contain;background:#fff;color:#111;border:2px solid #111;border-radius:12px;box-shadow:0 8px 28px rgba(0,0,0,.35);padding:14px}',
      '@media (max-width:420px){.aa-panel{' + horizontal + ':8px}}',
      '.aa-head{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:12px}',
      '.aa-title{font-size:18px;font-weight:700;color:#111}',
      '.aa-close,.aa-reset{min-height:44px;padding:0 14px;border:2px solid #111;border-radius:8px;background:#fff;color:#111;font-weight:600;cursor:pointer}',
      '.aa-close:hover,.aa-reset:hover{background:#eee}',
      '.aa-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}',
      '.aa-tool{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;min-height:84px;padding:8px 6px;border:2px solid #555;border-radius:10px;background:#f4f4f4;color:#111;cursor:pointer;text-align:center}',
      '.aa-tool:hover{border-color:#111;background:#e8e8e8}',
      '.aa-tool[aria-pressed="true"]{background:#0b3d91;border-color:#0b3d91;color:#fff}',
      '.aa-name{font-size:14px;font-weight:600}',
      '.aa-state{font-size:12px;min-height:16px}',
      '.aa-pips{display:flex;gap:4px;min-height:6px}',
      '.aa-pip{width:14px;height:5px;border-radius:3px;border:1px solid currentColor}',
      '.aa-pip.on{background:currentColor}',
      '.aa-row{margin-top:12px;display:flex;flex-wrap:wrap;align-items:center;gap:8px}',
      '.aa-row label{font-size:14px;font-weight:600;color:#111}',
      '.aa-row select{min-height:44px;flex:1 1 160px;border:2px solid #111;border-radius:8px;background:#fff;color:#111;padding:0 8px}',
      '.aa-foot{margin-top:12px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px}',
      '.aa-statement{color:#0b3d91;font-weight:600;text-decoration:underline;text-underline-offset:0.15em;padding:10px 2px}',
      '.aa-credit{width:100%;font-size:12px;color:#333;text-align:center;margin-top:4px}',
      '.aa-credit a{color:#333;text-decoration:underline;font-size:12px}',
      '@media (forced-colors:active){.aa-tool[aria-pressed="true"]{border:4px double ButtonText}.aa-launch{border:3px solid ButtonText}}'
    ].join('');
  }

  var host, shadow, launchBtn, panel, toolButtons = {};

  function build() {
    host = h('div', { id: HOST_ID, translate: 'no', class: 'notranslate' });
    shadow = host.attachShadow ? host.attachShadow({ mode: 'open' }) : host;
    addSheet(shadow, panelCss());

    launchBtn = h('button', { type: 'button', class: 'aa-launch', 'aria-expanded': 'false', 'aria-controls': 'aa-panel' }, [
      icon(LAUNCH_ICONS[settings.icon]),
      h('span', { class: 'aa-sr', text: L.title })
    ]);

    var grid = h('div', { class: 'aa-grid' });
    tools.forEach(function (t) {
      var b = h('button', { type: 'button', class: 'aa-tool', 'aria-pressed': 'false', 'data-tool': t.id }, [
        icon(t.icon, t.fill),
        h('span', { class: 'aa-name', text: L[t.id] }),
        t.levels > 1 ? h('span', { class: 'aa-state' }) : null,
        t.levels > 1 ? h('span', { class: 'aa-pips', 'aria-hidden': 'true' }) : null
      ]);
      b.addEventListener('click', function () {
        state[t.id] = (state[t.id] + 1) % (t.levels + 1);
        saveState();
        apply();
        refreshButtons();
      });
      toolButtons[t.id] = b;
      grid.appendChild(b);
    });

    var closeBtn = h('button', { type: 'button', class: 'aa-close', text: L.close });
    closeBtn.addEventListener('click', function () { close(true); });

    var resetBtn = h('button', { type: 'button', class: 'aa-reset', text: L.reset });
    resetBtn.addEventListener('click', reset);

    var foot = h('div', { class: 'aa-foot' }, [
      resetBtn,
      settings.statement ? h('a', { class: 'aa-statement', href: settings.statement, text: L.statement }) : null
    ]);
    if (!settings.hideCredit) {
      foot.appendChild(h('p', { class: 'aa-credit' }, [
        document.createTextNode(L.creditBy + ' '),
        h('a', { href: CREDIT_URL, text: 'myZenCartZone.com' })
      ]));
    }

    panel = h('div', { id: 'aa-panel', class: 'aa-panel', role: 'dialog', 'aria-labelledby': 'aa-title', hidden: true }, [
      h('div', { class: 'aa-head' }, [h('p', { id: 'aa-title', class: 'aa-title', text: L.title }), closeBtn]),
      grid
    ]);


    panel.appendChild(foot);

    var region = h('section', { class: 'aa', role: 'region', 'aria-label': L.title }, [launchBtn, panel]);
    shadow.appendChild(region);


    launchBtn.addEventListener('click', function () {
      if (panel.hidden) {
        open();
      } else {
        close(true);
      }
    });
    panel.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        e.stopPropagation();
        close(true);
      }
    });
    document.addEventListener('pointerdown', function (e) {
      if (!panel.hidden && e.target !== host && !host.contains(e.target)) {
        close(false);
      }
    }, true);

    document.body.appendChild(host);
    refreshButtons();
  }

  function refreshButtons() {
    tools.forEach(function (t) {
      var b = toolButtons[t.id];
      var lv = state[t.id];
      b.setAttribute('aria-pressed', lv > 0 ? 'true' : 'false');
      if (t.levels > 1) {
        var text = lv === 0 ? L.off : (t.names ? L[t.names[lv - 1]] : L.level.replace('{n}', lv).replace('{m}', t.levels));
        b.querySelector('.aa-state').textContent = text;
        var pips = b.querySelector('.aa-pips');
        while (pips.firstChild) {
          pips.removeChild(pips.firstChild);
        }
        for (var i = 1; i <= t.levels; i++) {
          pips.appendChild(h('span', { class: 'aa-pip' + (i <= lv ? ' on' : '') }));
        }
      }
    });
  }

  function open() {
    panel.hidden = false;
    launchBtn.setAttribute('aria-expanded', 'true');
    var first = panel.querySelector('.aa-tool');
    if (first) {
      first.focus();
    }
  }

  function close(returnFocus) {
    if (panel.hidden) {
      return;
    }
    panel.hidden = true;
    launchBtn.setAttribute('aria-expanded', 'false');
    if (returnFocus) {
      launchBtn.focus();
    }
  }

  function reset() {
    tools.forEach(function (t) { state[t.id] = 0; });
    saveState();
    apply();
    refreshButtons();
  }

  /* ------------------------------------------------------------ bottom bars */

  // A button in a bottom corner must not cover a bar fixed along the bottom of the screen, such as
  // Bootstrap 5 Template Pro's phone toolbar (#bs5tp-mobile-bar, with the Cart icon at the right)
  // or a cookie notice. Such a bar is any visible fixed or sticky element touching the bottom edge,
  // at least 60% of the screen wide and no taller than a third of it; the button and panel rise by
  // its height. Checked at start, after load, a few times while late bars appear, and on resize and
  // scroll (at most every 250 ms), so a dismissed notice lets the button back down.
  var liftTimer = 0;

  function bottomBarHeight() {
    var vh = window.innerHeight;
    var vw = window.innerWidth;
    var found = 0;
    var list = Array.prototype.slice.call(document.body.children);
    var known = document.getElementById('bs5tp-mobile-bar');
    if (known && list.indexOf(known) === -1) {
      list.push(known);
    }
    list.forEach(function (el) {
      if (el === host) {
        return;
      }
      var cs = window.getComputedStyle(el);
      if ((cs.position !== 'fixed' && cs.position !== 'sticky') || cs.display === 'none' || cs.visibility === 'hidden') {
        return;
      }
      var r = el.getBoundingClientRect();
      if (r.height > 0 && r.height <= vh / 3 && r.bottom >= vh - 2 && r.width >= vw * 0.6) {
        found = Math.max(found, vh - r.top);
      }
    });
    return Math.round(found);
  }

  function updateLift() {
    liftTimer = 0;
    if (host) {
      host.style.setProperty('--aa-lift', bottomBarHeight() + 'px');
    }
  }

  function queueLift() {
    if (!liftTimer) {
      liftTimer = setTimeout(updateLift, 250);
    }
  }

  function keepClearOfBottomBars() {
    if (settings.position.indexOf('bottom') !== 0) {
      return;
    }
    updateLift();
    window.addEventListener('resize', queueLift, { passive: true });
    window.addEventListener('scroll', queueLift, { passive: true });
    window.addEventListener('load', queueLift);
    [600, 1500, 4000].forEach(function (ms) { setTimeout(updateLift, ms); });
  }

  /* --------------------------------------------------------------------- start */

  function start() {
    addSheet(document, pageCss());
    build();
    keepClearOfBottomBars();
    apply();
  }

  window.AccessibilityAid = {
    version: VERSION,
    edition: EDITION,
    open: function () { if (panel) { open(); } },
    close: function () { if (panel) { close(false); } },
    reset: function () { if (panel) { reset(); } }
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
