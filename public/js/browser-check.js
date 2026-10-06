/* Shows a banner when the browser lacks features this app needs:
   CSS custom properties, CSS Grid, flexbox gap, optional chaining (?.) and
   nullish coalescing (??). Written in ES5 with inline styles so the banner
   still works on the old browsers it warns about.

   Minimum versions:
     Chrome / Edge   84+   (Aug 2020)
     Firefox         74+   (Mar 2020)
     Safari / iOS    14.1+ (Apr 2021)
     Opera           70+
     Samsung Internet 14+
     Internet Explorer: not supported. */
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

    // CSS.supports('gap') also passes on engines that only support grid gap,
    // so render a hidden flex row and measure whether the gap applies.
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

    // Test ?. and ?? inside Function() so an engine that can't parse them
    // throws here instead of failing to load this whole file. Only a
    // SyntaxError means "unsupported"; the site's Content-Security-Policy
    // blocks Function() itself on modern browsers (an EvalError), and those
    // browsers support both features.
    function supportsModernJs() {
        try {
            // eslint-disable-next-line no-new-func
            new Function('const x = {}; return x?.y ?? "ok";')();
            return true;
        } catch (e) { return !(e instanceof SyntaxError); }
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