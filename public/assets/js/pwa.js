/* Zyvora Nigeria PWA controller (CSP-safe: zero inline scripts or event handlers).
 * Handles service worker registration, update prompt, in-app install buttons,
 * iOS Add-to-Home-Screen guide modal, offline connectivity banner, and offline retry.
 */
(function () {
  'use strict';

  var deferredPrompt = null;
  var pendingWorker = null;
  var isInstalled = false;
  var isIOS = false;
  var toastEl = null;
  var toastTimer = null;
  var iosModalEl = null;

  function detectStandalone() {
    var mql = window.matchMedia ? window.matchMedia('(display-mode: standalone)') : null;
    return Boolean((mql && mql.matches) || window.navigator.standalone === true);
  }

  function detectIOS() {
    var ua = (window.navigator.userAgent || '').toLowerCase();
    var isAppleTouch = ua.indexOf('iphone') !== -1 || ua.indexOf('ipad') !== -1 || ua.indexOf('ipod') !== -1;
    var isIPadOS = ua.indexOf('macintosh') !== -1 && (window.navigator.maxTouchPoints || 0) > 1;
    return isAppleTouch || isIPadOS;
  }

  function updateInstallButtons() {
    var canShow = !isInstalled && (Boolean(deferredPrompt) || isIOS);
    var buttons = document.querySelectorAll('[data-pwa-install]');
    buttons.forEach(function (btn) {
      if (canShow) {
        btn.hidden = false;
        btn.removeAttribute('hidden');
        btn.setAttribute('aria-hidden', 'false');
      } else {
        btn.hidden = true;
        btn.setAttribute('hidden', '');
        btn.setAttribute('aria-hidden', 'true');
      }
    });
  }

  function ensureToast() {
    if (toastEl && document.body.contains(toastEl)) {
      return toastEl;
    }
    toastEl = document.createElement('div');
    toastEl.className = 'mp-pwa-toast';
    toastEl.setAttribute('role', 'status');
    toastEl.setAttribute('aria-live', 'polite');
    toastEl.hidden = true;
    document.body.appendChild(toastEl);
    return toastEl;
  }

  function showToast(message, variant, actionLabel, onAction) {
    if (!document.body) {
      return;
    }
    if (toastTimer) {
      window.clearTimeout(toastTimer);
      toastTimer = null;
    }
    var el = ensureToast();
    el.className = 'mp-pwa-toast is-' + (variant || 'info');
    el.textContent = '';

    var dot = document.createElement('span');
    dot.className = 'mp-pwa-toast-dot';
    dot.setAttribute('aria-hidden', 'true');
    el.appendChild(dot);

    var text = document.createElement('span');
    text.textContent = message;
    el.appendChild(text);

    if (actionLabel && typeof onAction === 'function') {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'mp-pwa-toast-btn';
      btn.textContent = actionLabel;
      btn.addEventListener('click', onAction);
      el.appendChild(btn);
    }

    el.hidden = false;
  }

  function hideToast() {
    if (toastTimer) {
      window.clearTimeout(toastTimer);
      toastTimer = null;
    }
    if (toastEl) {
      toastEl.hidden = true;
    }
  }

  function buildIOSModal() {
    if (iosModalEl) {
      return iosModalEl;
    }

    var backdrop = document.createElement('div');
    backdrop.className = 'mp-pwa-modal-backdrop';
    backdrop.setAttribute('role', 'dialog');
    backdrop.setAttribute('aria-modal', 'true');
    backdrop.setAttribute('aria-labelledby', 'mp-pwa-ios-title');
    backdrop.hidden = true;

    var card = document.createElement('div');
    card.className = 'mp-pwa-modal-card';

    var header = document.createElement('div');
    header.className = 'mp-pwa-modal-head';

    var icon = document.createElement('img');
    icon.src = '/assets/img/pwa-192x192.png';
    icon.alt = 'Zyvora Nigeria';
    icon.width = 44;
    icon.height = 44;
    icon.className = 'mp-pwa-modal-icon';
    icon.setAttribute('referrerpolicy', 'no-referrer');
    header.appendChild(icon);

    var titleWrap = document.createElement('div');
    var title = document.createElement('h2');
    title.id = 'mp-pwa-ios-title';
    title.className = 'mp-pwa-modal-title';
    title.textContent = 'Install Zyvora Nigeria';
    titleWrap.appendChild(title);
    var sub = document.createElement('p');
    sub.className = 'mp-pwa-modal-sub';
    sub.textContent = 'Add to your iPhone or iPad Home Screen';
    titleWrap.appendChild(sub);
    header.appendChild(titleWrap);
    card.appendChild(header);

    var steps = document.createElement('ol');
    steps.className = 'mp-pwa-modal-steps';

    var step1 = document.createElement('li');
    step1.textContent = 'Tap the Share button in Safari at the bottom or top of your screen.';
    steps.appendChild(step1);

    var step2 = document.createElement('li');
    step2.textContent = 'Scroll down and choose "Add to Home Screen".';
    steps.appendChild(step2);

    var step3 = document.createElement('li');
    step3.textContent = 'Tap "Add" to launch Zyvora NG like an app.';
    steps.appendChild(step3);

    card.appendChild(steps);

    var closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'mp-pwa-modal-close';
    closeBtn.textContent = 'Got it';
    closeBtn.addEventListener('click', function () {
      backdrop.hidden = true;
    });
    card.appendChild(closeBtn);

    backdrop.addEventListener('click', function (ev) {
      if (ev.target === backdrop) {
        backdrop.hidden = true;
      }
    });

    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape' && !backdrop.hidden) {
        backdrop.hidden = true;
      }
    });

    backdrop.appendChild(card);
    document.body.appendChild(backdrop);
    iosModalEl = backdrop;
    return iosModalEl;
  }

  function handleInstallClick() {
    if (isInstalled) {
      return;
    }
    if (deferredPrompt) {
      var promptEvent = deferredPrompt;
      deferredPrompt = null;
      try {
        promptEvent.prompt();
      } catch (e) {
        updateInstallButtons();
        return;
      }
      promptEvent.userChoice
        .then(function (choice) {
          if (choice && choice.outcome === 'accepted') {
            isInstalled = true;
          }
        })
        .catch(function () {
          // Ignore prompt dismissal errors.
        })
        .finally(updateInstallButtons);
      return;
    }
    if (isIOS) {
      var modal = buildIOSModal();
      modal.hidden = false;
      var closeBtn = modal.querySelector('.mp-pwa-modal-close');
      if (closeBtn) {
        closeBtn.focus();
      }
    }
  }

  function bindControls() {
    document.addEventListener('click', function (ev) {
      var target = ev.target;
      if (!target || typeof target.closest !== 'function') {
        return;
      }
      var installBtn = target.closest('[data-pwa-install]');
      if (installBtn) {
        ev.preventDefault();
        handleInstallClick();
        return;
      }
      var retryBtn = target.closest('[data-pwa-retry]');
      if (retryBtn) {
        ev.preventDefault();
        window.location.reload();
      }
    });
  }

  function setupConnectivityStatus() {
    function renderOffline() {
      showToast('Offline — check your internet connection.', 'offline');
    }
    function renderOnline() {
      showToast('Back online.', 'online');
      toastTimer = window.setTimeout(hideToast, 2600);
    }
    window.addEventListener('offline', renderOffline);
    window.addEventListener('online', renderOnline);
    if (window.navigator && window.navigator.onLine === false && window.location.pathname !== '/offline.html') {
      renderOffline();
    }
  }

  function registerServiceWorker() {
    if (!('serviceWorker' in window.navigator)) {
      return;
    }
    if (!window.isSecureContext) {
      return;
    }

    var refreshing = false;
    window.navigator.serviceWorker.addEventListener('controllerchange', function () {
      if (refreshing) {
        return;
      }
      refreshing = true;
      window.location.reload();
    });

    window.navigator.serviceWorker
      .register('/sw.js', { scope: '/' })
      .then(function (registration) {
        function offerUpdate(worker) {
          if (!worker) {
            return;
          }
          pendingWorker = worker;
          showToast('A newer version of Zyvora is ready.', 'update', 'Refresh', function () {
            if (pendingWorker) {
              pendingWorker.postMessage({ type: 'SKIP_WAITING' });
            }
          });
        }

        if (registration.waiting && window.navigator.serviceWorker.controller) {
          offerUpdate(registration.waiting);
        }

        registration.addEventListener('updatefound', function () {
          var installing = registration.installing;
          if (!installing) {
            return;
          }
          installing.addEventListener('statechange', function () {
            if (installing.state === 'installed' && window.navigator.serviceWorker.controller) {
              offerUpdate(installing);
            }
          });
        });
      })
      .catch(function () {
        // Ignore SW registration errors silently in restricted iframe contexts.
      });
  }

  isInstalled = detectStandalone();
  isIOS = detectIOS();

  window.addEventListener('beforeinstallprompt', function (ev) {
    deferredPrompt = ev;
    updateInstallButtons();
  });

  window.addEventListener('appinstalled', function () {
    isInstalled = true;
    deferredPrompt = null;
    updateInstallButtons();
    showToast('Zyvora NG installed on your device.', 'online');
    toastTimer = window.setTimeout(hideToast, 3200);
  });

  bindControls();

  function onReady() {
    updateInstallButtons();
    setupConnectivityStatus();
    registerServiceWorker();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', onReady);
  } else {
    onReady();
  }
})();
