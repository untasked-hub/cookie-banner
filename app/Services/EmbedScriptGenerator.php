<?php

namespace App\Services;

use App\Models\CookieSite;

class EmbedScriptGenerator
{
    /**
     * The single line an integrator pastes before </head>.
     */
    public function scriptTag(CookieSite $site, string $origin): string
    {
        $url = rtrim($origin, '/').'/embed/'.$site->public_key.'.js';

        return '<script src="'.e($url).'" integrity="sha384-'.$this->sriHash($site, $origin).'" crossorigin="anonymous" defer></script>';
    }

    public function sriHash(CookieSite $site, string $origin): string
    {
        $consentEndpoint = rtrim($origin, '/').'/api/consent/'.$site->public_key;

        return base64_encode(hash('sha384', $this->generate($site, $consentEndpoint), true));
    }

    public function generate(CookieSite $site, string $consentEndpoint): string
    {
        $configJson = json_encode($site->toEmbedConfig(), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR);
        $endpointJson = json_encode($consentEndpoint, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR);
        $pingEndpointJson = json_encode($consentEndpoint.'/ping', JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR);

        return <<<JS
(function () {
  if (typeof window === 'undefined' || typeof document === 'undefined') return;
  var CONFIG = {$configJson};
  var ENDPOINT = {$endpointJson};
  var PING_ENDPOINT = {$pingEndpointJson};
  var STORAGE_KEY = 'cb_consent_' + CONFIG.publicKey;

  try {
    fetch(PING_ENDPOINT, {
      method: 'POST',
      credentials: 'omit',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ path: window.location.pathname.slice(0, 255) }),
      keepalive: true
    }).catch(function () {});
  } catch (e) {}

  function readSavedConsent() {
    try {
      var match = document.cookie.match(new RegExp('(?:^|; )' + STORAGE_KEY.replace(/[.*+?^\${}()|[\\]\\\\]/g, '\\\\$&') + '=([^;]*)'));
      if (match) {
        var parsed = JSON.parse(decodeURIComponent(match[1]));
        if (parsed && parsed.version === CONFIG.consentVersion) return parsed;
      }
    } catch (e) {}
    return null;
  }

  function writeSavedConsent(payload) {
    var maxAge = (CONFIG.consentExpiryDays || 180) * 86400;
    document.cookie = STORAGE_KEY + '=' + encodeURIComponent(JSON.stringify(payload)) + '; path=/; max-age=' + maxAge + '; SameSite=Lax';
  }

  function unblockScripts(accepted) {
    if (!CONFIG.autoBlockScripts) return;
    var nodes = document.querySelectorAll('script[type="text/plain"][data-cookie-category]');
    for (var i = 0; i < nodes.length; i++) {
      var node = nodes[i];
      var cat = node.getAttribute('data-cookie-category');
      if (accepted.indexOf(cat) !== -1 && !node.getAttribute('data-cb-loaded')) {
        node.setAttribute('data-cb-loaded', '1');
        var s = document.createElement('script');
        if (node.src) s.src = node.src;
        else s.textContent = node.textContent;
        s.async = node.async;
        document.head.appendChild(s);
      }
    }
  }

  function sendTelemetry(action, accepted) {
    try {
      var all = (CONFIG.categories || []).map(function (c) { return c.key; });
      var rejected = all.filter(function (k) { return accepted.indexOf(k) === -1; });
      var device = /Mobi|Android/i.test(navigator.userAgent) ? 'mobile' : (/Tablet|iPad/i.test(navigator.userAgent) ? 'tablet' : 'desktop');
      fetch(ENDPOINT, {
        method: 'POST',
        credentials: 'omit',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
          action: action,
          consent_version: CONFIG.consentVersion,
          accepted_categories: accepted,
          rejected_categories: rejected,
          device_type: device,
          page_path: window.location.pathname.slice(0, 255) || '/'
        }),
        keepalive: true
      }).catch(function () {});
    } catch (e) {}
  }

  function requiredKeys() {
    return (CONFIG.categories || []).filter(function (c) { return c.required; }).map(function (c) { return c.key; });
  }

  function allKeys() {
    return (CONFIG.categories || []).map(function (c) { return c.key; });
  }

  var state = readSavedConsent();
  if (!state && ((CONFIG.respectGpc && navigator.globalPrivacyControl) || (CONFIG.respectDnt && navigator.doNotTrack === '1'))) {
    var gpcAccepted = requiredKeys();
    state = { version: CONFIG.consentVersion, action: 'gpc_auto', accepted: gpcAccepted, updatedAt: new Date().toISOString() };
    writeSavedConsent(state);
    sendTelemetry('gpc_auto', gpcAccepted);
  }

  if (state) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', function () {
        if (state) unblockScripts(state.accepted || []);
      });
    } else {
      unblockScripts(state.accepted || []);
    }
  }

  var host = null;
  var previousFocus = null;
  function closeBanner(restoreFocus) {
    if (!host) return;
    document.removeEventListener('keydown', handleBannerKeydown, true);
    host.remove();
    host = null;

    if (restoreFocus !== false) {
      var target = previousFocus;
      previousFocus = null;
      if (target && target.isConnected && typeof target.focus === 'function') target.focus();
    }
  }

  function handleBannerKeydown(event) {
    if (!host || !host.isConnected) return;
    if (event.key === 'Escape') {
      event.preventDefault();
      commitConsent('dismiss', requiredKeys());
      return;
    }
    if (event.key !== 'Tab') return;

    event.preventDefault();
    var shadow = host.shadowRoot;
    var controls = Array.from(shadow.querySelectorAll('button:not(:disabled), a[href], input[type="checkbox"]:not(:disabled)'));
    var index = controls.indexOf(shadow.activeElement);
    var next = event.shiftKey
      ? (index <= 0 ? controls.length - 1 : index - 1)
      : (index + 1) % controls.length;
    (controls[next] || shadow.getElementById('cb-dialog')).focus();
  }

  function commitConsent(action, accepted) {
    var req = requiredKeys();
    var merged = Array.from(new Set(req.concat(accepted)));
    state = { version: CONFIG.consentVersion, action: action, accepted: merged, updatedAt: new Date().toISOString() };
    writeSavedConsent(state);
    unblockScripts(merged);
    sendTelemetry(action, merged);
    closeBanner();
    window.dispatchEvent(new CustomEvent('cookiebanner:consent', { detail: state }));
  }

  function withdrawConsent() {
    var accepted = requiredKeys();
    var detail = { action: 'withdraw', accepted: accepted, updatedAt: new Date().toISOString() };
    document.cookie = STORAGE_KEY + '=; path=/; max-age=0; SameSite=Lax';
    state = null;
    // Already-loaded optional scripts cannot be fully unloaded and may require a page reload.
    closeBanner();
    sendTelemetry('withdraw', accepted);
    window.dispatchEvent(new CustomEvent('cookiebanner:consent', { detail: detail }));
  }

  function esc(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function safeUrl(url) {
    if (!url) return '';
    var s = String(url).trim();
    if (s.indexOf('https://') === 0 || s.indexOf('http://') === 0 || s.indexOf('/') === 0) return esc(s);
    return '';
  }

  function renderBanner(showPrefs) {
    if (!host) previousFocus = document.activeElement;
    closeBanner(false);
    host = document.createElement('div');
    host.id = 'cookiebanner-root';
    var shadow = host.attachShadow({ mode: 'open' });
    var dark = CONFIG.theme === 'dark' || CONFIG.theme === 'slate';
    var bg = CONFIG.theme === 'dark' ? '#09090b' : (CONFIG.theme === 'slate' ? '#0f172a' : (CONFIG.theme === 'emerald' ? '#ecfdf5' : '#ffffff'));
    var fg = dark ? '#f4f4f5' : '#0f172a';
    var muted = dark ? '#a1a1aa' : '#475569';
    var border = dark ? '#27272a' : '#e2e8f0';
    var accent = /^#[0-9a-f]{6}$/i.test(CONFIG.accentColor) ? CONFIG.accentColor : '#059669';

    var posStyle = 'bottom:20px;right:20px;max-width:min(420px, calc(100vw - 40px));';
    if (CONFIG.position === 'bottom_left') posStyle = 'bottom:20px;left:20px;max-width:min(420px, calc(100vw - 40px));';
    else if (CONFIG.position === 'bottom_bar') posStyle = 'bottom:0;left:0;right:0;max-width:100%;border-radius:0;';
    else if (CONFIG.position === 'center_modal') posStyle = 'top:50%;left:50%;transform:translate(-50%,-50%);max-width:520px;width:92vw;';

    var selected = state ? (state.accepted || []) : (CONFIG.categories || []).filter(function (c) { return c.required || (CONFIG.complianceMode === 'opt_out' ? true : c.enabled_by_default); }).map(function (c) { return c.key; });

    var catsHtml = (CONFIG.categories || []).map(function (c) {
      var checked = c.required || selected.indexOf(c.key) !== -1 ? 'checked' : '';
      var disabled = c.required ? 'disabled' : '';
      return '<label style="display:flex;gap:10px;align-items:flex-start;padding:10px;border:1px solid ' + border + ';border-radius:8px;margin-bottom:8px;">' +
        '<input type="checkbox" data-cb-cat="' + esc(c.key) + '" ' + checked + ' ' + disabled + ' style="margin-top:3px;accent-color:' + esc(accent) + ';">' +
        '<div><div style="font-weight:600;font-size:13px;">' + esc(c.name) + (c.required ? ' (Required)' : '') + '</div>' +
        '<div style="font-size:12px;color:' + muted + ';margin-top:2px;">' + esc(c.description) + '</div></div></label>';
    }).join('');

    var policyHref = safeUrl(CONFIG.privacyPolicyUrl);
    shadow.innerHTML = '<style>*{box-sizing:border-box;font-family:system-ui,-apple-system,sans-serif;}button{cursor:pointer;border-radius:8px;padding:9px 14px;font-size:13px;font-weight:600;border:1px solid transparent;}</style>' +
      '<div id="cb-dialog" role="dialog" aria-modal="true" aria-labelledby="cb-heading" aria-describedby="cb-message" tabindex="-1" style="position:fixed;' + posStyle + 'max-height:calc(100vh - 40px);overflow:auto;z-index:2147483000;background:' + bg + ';color:' + fg + ';border:1px solid ' + border + ';border-radius:14px;padding:18px 20px;box-shadow:0 20px 50px rgba(0,0,0,0.18);">' +
      '<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;">' +
      '<strong id="cb-heading" style="font-size:15px;">' + esc(CONFIG.heading) + '</strong>' +
      (CONFIG.showCloseButton ? '<button type="button" id="cb-close" aria-label="Close" style="background:transparent;color:' + muted + ';padding:2px 6px;">✕</button>' : '') +
      '</div>' +
      '<p id="cb-message" style="margin:8px 0 14px;font-size:13px;line-height:1.5;color:' + muted + ';">' + esc(CONFIG.message) +
      (policyHref ? ' <a href="' + policyHref + '" target="_blank" rel="noopener" style="color:' + esc(accent) + ';">Privacy Policy</a>' : '') +
      '</p>' +
      (showPrefs ? '<div id="cb-prefs" role="group" aria-label="Cookie preferences" style="margin-bottom:14px;">' + catsHtml + '</div>' : '') +
      '<div style="display:flex;flex-wrap:wrap;gap:8px;justify-content:flex-end;">' +
      (CONFIG.complianceMode !== 'notice_only' ? '<button type="button" id="cb-customize" style="background:transparent;color:' + fg + ';border-color:' + border + ';">' + esc(CONFIG.customizeLabel) + '</button>' : '') +
      (CONFIG.showRejectAll && CONFIG.complianceMode !== 'notice_only' ? '<button type="button" id="cb-reject" style="background:transparent;color:' + fg + ';border-color:' + border + ';">' + esc(CONFIG.rejectAllLabel) + '</button>' : '') +
      (showPrefs ? '<button type="button" id="cb-save" style="background:' + esc(accent) + ';color:#fff;">' + esc(CONFIG.savePreferencesLabel) + '</button>' : '') +
      (showPrefs && state ? '<button type="button" id="cb-withdraw" style="background:transparent;color:' + fg + ';border-color:' + border + ';">Withdraw optional consent</button>' : '') +
      '<button type="button" id="cb-accept" style="background:' + esc(accent) + ';color:#fff;">' + esc(CONFIG.acceptAllLabel) + '</button>' +
      '</div></div>';

    document.body.appendChild(host);

    var acceptBtn = shadow.getElementById('cb-accept');
    if (acceptBtn) acceptBtn.onclick = function () { commitConsent('accept_all', allKeys()); };
    var rejectBtn = shadow.getElementById('cb-reject');
    if (rejectBtn) rejectBtn.onclick = function () { commitConsent('reject_all', requiredKeys()); };
    var withdrawBtn = shadow.getElementById('cb-withdraw');
    if (withdrawBtn) withdrawBtn.onclick = withdrawConsent;
    var closeBtn = shadow.getElementById('cb-close');
    if (closeBtn) closeBtn.onclick = function () { commitConsent('dismiss', requiredKeys()); };
    var custBtn = shadow.getElementById('cb-customize');
    if (custBtn) custBtn.onclick = function () { renderBanner(!showPrefs); };
    var saveBtn = shadow.getElementById('cb-save');
    if (saveBtn) saveBtn.onclick = function () {
      var boxes = shadow.querySelectorAll('input[data-cb-cat]');
      var picked = [];
      for (var i = 0; i < boxes.length; i++) {
        if (boxes[i].checked) picked.push(boxes[i].getAttribute('data-cb-cat'));
      }
      commitConsent('custom', picked);
    };

    document.addEventListener('keydown', handleBannerKeydown, true);
    shadow.getElementById('cb-dialog').focus();
  }

  window.CookieBanner = {
    openPreferences: function () { renderBanner(true); },
    withdrawConsent: withdrawConsent,
    getConsent: function () { return state; },
    hasConsent: function (cat) { return !!(state && state.accepted && state.accepted.indexOf(cat) !== -1); }
  };

  document.addEventListener('click', function (event) {
    var target = event.target;
    if (target instanceof Element && target.closest('[data-cookiebanner-preferences]')) {
      event.preventDefault();
      renderBanner(true);
    }
  });

  function openInitialBanner() {
    if (window.location.hash === '#cookie-preferences') renderBanner(true);
    else if (!state && !host) renderBanner(false);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', openInitialBanner);
  } else {
    openInitialBanner();
  }
})();
JS;
    }
}
