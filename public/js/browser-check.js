/* public/js/browser-check.js
   ------------------------------------------------------------
   PURPOSE
   This app relies on a specific set of modern-but-now-standard
   web features:
     - CSS custom properties (var(--x))            — all pages
     - CSS Grid                                     — all layouts
     - Flexbox `gap`                                — spacing on every
                                                        icon/button row
     - JS optional chaining (?.)                     — every partial's JS
     - JS nullish coalescing (??)                    — several page scripts

   None of these are exotic or bleeding-edge in 2026 — they've been
   in every major browser since roughly 2020-2021 — but they are NOT
   supported in Internet Explorer (any version) or in browsers that
   haven't been updated since before that window. Below that line,
   things don't error loudly; they just quietly look broken (icons
   touching text with no gap, dropdowns misplaced, scripts that stop
   running partway through with no visible error).

   Rather than silently degrading, this script tests for the actual
   features this app needs and shows a plain, dependency-free banner
   if any are missing — written in ES5 with inline styles only, so it
   still displays correctly on the very old browsers it's warning
   about.

   MINIMUM SUPPORTED VERSIONS (as a result of the features above):
     Chrome / Edge   84+   (Aug 2020)
     Firefox         74+   (Mar 2020)
     Safari / iOS    14.1+ (Apr 2021)
     Opera           70+
     Samsung Internet 14+
     Internet Explorer: not supported, any version.
   ------------------------------------------------------------ */
(function () {
    'use strict';

    function supportsCustomProps() {
        try {
            return !!(window.CSS && CSS.supports && CSS.supports('--test-var', '0'));
        } catch (e) { return false; }
    }

    function supportsGrid() {
        try {
            return !!(window.CSS && CSS.supports && CSS.supports('display', 'grid'));
        } catch (e) { return false; }
    }

    // CSS.supports('gap', '1px') alone can't tell flex-gap apart from
    // grid-gap (older engines that only ever supported grid-gap will
    // still report this as "supported"), so this builds a real hidden
    // flex row and measures whether the gap actually rendered.
    function supportsFlexGap() {
        try {
            var flex = document.createElement('div');
            flex.style.cssText = 'position:absolute;visibility:hidden;display:flex;gap:8px;';
            var a = document.createElement('div');
            var b = document.createElement('div');
            a.style.cssText = 'width:1px;height:1px;';
            b.style.cssText = 'width:1px;height:1px;';
            flex.appendChild(a);
            flex.appendChild(b);
            document.body.appendChild(flex);
            var gapWorks = (b.offsetLeft - a.offsetLeft) >= 8;
            document.body.removeChild(flex);
            return gapWorks;
        } catch (e) { return false; }
    }

    // Syntax-level JS features (optional chaining, nullish coalescing)
    // can't be tested by just calling a function written with that
    // syntax — if the engine can't parse it, the *whole file* fails to
    // load, including this test. Function() lets us test the syntax in
    // an isolated string that only throws if unsupported, without
    // breaking this file on unsupported engines.
    function supportsModernJs() {
        try {
            // eslint-disable-next-line no-new-func
            new Function('const x = {}; return x?.y ?? "ok";')();
            return true;
        } catch (e) { return false; }
    }

    function showBanner() {
        var bar = document.createElement('div');
        bar.setAttribute('role', 'alert');
        bar.style.cssText =
            'position:fixed;top:0;left:0;right:0;z-index:2147483647;' +
            'background:#B8511F;color:#ffffff;' +
            'font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.5;' +
            'padding:12px 16px;text-align:center;' +
            'box-shadow:0 2px 8px rgba(0,0,0,0.25);';
        bar.innerHTML =
            '<strong>Your browser is out of date.</strong> ' +
            'This system needs a browser updated sometime in 2020 or later ' +
            '(Chrome/Edge 84+, Firefox 74+, Safari 14.1+). ' +
            'Some menus, spacing, or buttons on this page may not display correctly. ' +
            'Please update your browser or switch to a current version of ' +
            'Chrome, Edge, or Firefox.' +
            '<button type="button" id="browserWarnClose" style="margin-left:14px;' +
            'background:rgba(255,255,255,0.2);border:1px solid rgba(255,255,255,0.5);' +
            'color:#fff;padding:4px 10px;border-radius:4px;cursor:pointer;font-size:13px;">' +
            'Dismiss</button>';

        document.body.insertBefore(bar, document.body.firstChild);

        var closeBtn = document.getElementById('browserWarnClose');
        if (closeBtn) {
            closeBtn.onclick = function () {
                bar.parentNode.removeChild(bar);
            };
        }
    }

    function ready(fn) {
        if (document.body) { fn(); }
        else { document.addEventListener('DOMContentLoaded', fn); }
    }

    ready(function () {
        var ok = supportsCustomProps() && supportsGrid() && supportsFlexGap() && supportsModernJs();
        if (!ok) { showBanner(); }
    });
})();