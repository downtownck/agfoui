/* AGFO UI 1.7.0 — interface language layer (EN default, TR).
   Exact-match translation of visible interface text and of placeholder / title / aria-label / button values.
   User data is never touched: form field values, textareas, editable areas, document and certificate previews are skipped. */
(function () {
  'use strict';
  var cfg = window.AGFO_UI_LANG || {};
  var pairs = window.AGFO_UI_I18N || [];
  var lang = cfg.lang === 'tr' ? 'tr' : 'en';
  if (!pairs.length) { return; }

  var map = Object.create(null);
  var norm = function (s) { return String(s).replace(/\s+/g, ' ').trim(); };
  for (var i = 0; i < pairs.length; i++) {
    var en = pairs[i][0], tr = pairs[i][1];
    if (!en || !tr) { continue; }
    if (lang === 'en') { map[norm(tr)] = en; } else { map[norm(en)] = tr; }
    // aliases: mixed or legacy source texts that mean the same thing
    for (var k = 2; k < pairs[i].length; k++) { if (pairs[i][k]) { map[norm(pairs[i][k])] = (lang === 'en' ? en : tr); } }
  }

  // patterns: dictionary entries with {x} (translated part) or {n} (number kept)
  var patterns = [];
  Object.keys(map).forEach(function (k) {
    if (k.indexOf('{x}') === -1 && k.indexOf('{n}') === -1) { return; }
    var parts = k.split(/(\{x\}|\{n\})/), rx = '^', slots = [];
    parts.forEach(function (p) {
      if (p === '{x}') { rx += '(.+?)'; slots.push('x'); }
      else if (p === '{n}') { rx += '(\\d[\\d.,]*)'; slots.push('n'); }
      else { rx += p.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }
    });
    patterns.push({ re: new RegExp(rx + '$'), slots: slots, out: map[k] });
  });
  patterns.sort(function (a, b) { return b.re.source.length - a.re.source.length; });

  var SKIP_TAGS = { SCRIPT: 1, STYLE: 1, NOSCRIPT: 1, TEXTAREA: 1, CODE: 1, PRE: 1, KBD: 1, SAMP: 1, svg: 1, SVG: 1 };
  var SKIP_SEL = '[contenteditable="true"],.certificate-container,.agfo-sevda-preview,.agfo-sevda-proforma-sheet,.agfoui-keep,[data-agfoui-noi18n],#wpadminbar .ab-sub-wrapper,.agfo-brs-field';

  function lookup(raw) {
    var key = norm(raw);
    if (!key || key.length > 400) { return null; }
    if (map[key] !== undefined) { return map[key]; }
    // label suffixes: "Firma adı *", "Status:", "Notes (optional)"
    var m = key.match(/^(.*?)(\s*[:*]+)$/);
    if (m && map[m[1]] !== undefined) { return map[m[1]] + m[2]; }
    // arrows used on step buttons: "Önceki ← Sözleşme", "Sonraki → Teklif"
    m = key.match(/^(.+?)\s*([←→])\s*(.+)$/);
    if (m) {
      var a = map[m[1]] !== undefined ? map[m[1]] : m[1];
      var b = map[m[3]] !== undefined ? map[m[3]] : m[3];
      if (a !== m[1] || b !== m[3]) { return a + ' ' + m[2] + ' ' + b; }
    }
    // leading counters / numbers kept: "15 job" style handled by dictionary entries with {n}
    m = key.match(/^(\d[\d.,]*)\s+(.+)$/);
    if (m && map['{n} ' + m[2]] !== undefined) { return map['{n} ' + m[2]].replace('{n}', m[1]); }
    m = key.match(/^(.+?)\s+(\d[\d.,]*)$/);
    if (m && map[m[1] + ' {n}'] !== undefined) { return map[m[1] + ' {n}'].replace('{n}', m[2]); }
    // generic numbered steps: "7. Denetim Planı"
    m = key.match(/^(\d+)\.\s+(.+)$/);
    if (m) { var st = lookup(m[2]); if (st !== null) { return m[1] + '. ' + st; } }
    // dictionary patterns
    for (var p = 0; p < patterns.length; p++) {
      var pm = key.match(patterns[p].re);
      if (!pm) { continue; }
      var out = patterns[p].out, xi = 0, ni = 0, xs = [], ns = [];
      for (var q = 0; q < patterns[p].slots.length; q++) {
        if (patterns[p].slots[q] === 'x') { var tx = lookup(pm[q + 1]); xs.push(tx !== null ? tx : pm[q + 1]); }
        else { ns.push(pm[q + 1]); }
      }
      out = out.replace(/\{x\}/g, function () { return xs[xi++] || ''; }).replace(/\{n\}/g, function () { return ns[ni++] || ''; });
      return out;
    }
    return null;
  }

  function skipEl(el) {
    for (var e = el; e && e.nodeType === 1; e = e.parentNode) {
      if (SKIP_TAGS[e.tagName]) { return true; }
      if (e.matches && e.matches(SKIP_SEL)) { return true; }
    }
    return false;
  }

  function doText(node) {
    var v = node.nodeValue;
    if (!v || !/[A-Za-zÇĞİÖŞÜçğıöşü]/.test(v)) { return; }
    var t = lookup(v);
    if (t === null || t === norm(v)) { return; }
    var lead = v.match(/^\s*/)[0], trail = v.match(/\s*$/)[0];
    node.nodeValue = lead + t + trail;
  }

  var ATTRS = ['placeholder', 'title', 'aria-label', 'data-confirm'];
  function doAttrs(el) {
    for (var i = 0; i < ATTRS.length; i++) {
      var a = ATTRS[i];
      if (el.hasAttribute && el.hasAttribute(a)) {
        var t = lookup(el.getAttribute(a));
        if (t !== null) { el.setAttribute(a, t); }
      }
    }
    if ((el.tagName === 'INPUT' && /^(submit|button|reset)$/i.test(el.type)) ) {
      var tv = lookup(el.value);
      if (tv !== null) { el.value = tv; }
    }
  }

  function walk(root) {
    if (!root || (root.nodeType === 1 && skipEl(root))) { return; }
    if (root.nodeType === 3) { if (!skipEl(root.parentNode)) { doText(root); } return; }
    var tw = document.createTreeWalker(root, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT, {
      acceptNode: function (n) {
        if (n.nodeType === 1) {
          if (SKIP_TAGS[n.tagName] || (n.matches && n.matches(SKIP_SEL))) { return NodeFilter.FILTER_REJECT; }
          return NodeFilter.FILTER_ACCEPT;
        }
        return NodeFilter.FILTER_ACCEPT;
      }
    });
    if (root.nodeType === 1) { doAttrs(root); }
    var n;
    while ((n = tw.nextNode())) {
      if (n.nodeType === 3) { doText(n); } else { doAttrs(n); }
    }
  }

  function run() {
    walk(document.getElementById('wpbody-content') || document.body);
    var nav = document.querySelector('.agfoui-nav'); if (nav) { walk(nav); }
    var menu = document.getElementById('adminmenu'); if (menu) { walk(menu); }
    var foot = document.getElementById('wpfooter'); if (foot) { walk(foot); }
    document.querySelectorAll('.agfo-comm-launcher, .agfo-comm-launcher-floating, .agfo-command-modal, .agfo-cal-drawer-panel').forEach(walk);
    document.documentElement.setAttribute('lang', lang === 'tr' ? 'tr-TR' : 'en-US');
    document.title = (lookup(document.title.split(' ‹ ')[0]) || document.title.split(' ‹ ')[0]) + (document.title.indexOf(' ‹ ') > -1 ? ' ‹ ' + document.title.split(' ‹ ').slice(1).join(' ‹ ') : '');

    if (window.MutationObserver) {
      var pending = [], scheduled = false;
      var flush = function () { scheduled = false; var list = pending; pending = []; for (var i = 0; i < list.length; i++) { walk(list[i]); } };
      new MutationObserver(function (muts) {
        for (var i = 0; i < muts.length; i++) {
          var m = muts[i];
          if (m.type === 'characterData') { pending.push(m.target); }
          for (var j = 0; j < m.addedNodes.length; j++) { pending.push(m.addedNodes[j]); }
        }
        if (!scheduled && pending.length) { scheduled = true; setTimeout(flush, 20); }
      }).observe(document.body, { childList: true, subtree: true, characterData: true });
    }
  }

  // native dialogs opened by interface code (confirm / alert) get the same dictionary
  ['confirm', 'alert'].forEach(function (fn) {
    var orig = window[fn];
    if (typeof orig !== 'function') { return; }
    window[fn] = function (msg) { var t = typeof msg === 'string' ? lookup(msg) : null; return orig.call(window, t !== null ? t : msg); };
  });

  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
})();
