(function () {
  var deferredPrompt = null;
  var swState = 'pending';
  var modalInstance = null;
  var hasOpenedAuto = false;
  var closedByInstall = false;
  var SESSION_DISMISS_KEY = 'pwa_login_prompt_dismissed';

  function isStandaloneMode() {
    return (
      (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) ||
      window.navigator.standalone === true
    );
  }

  function getSessionFlag() {
    try {
      return window.sessionStorage.getItem(SESSION_DISMISS_KEY) === '1';
    } catch (e) {
      return false;
    }
  }

  function setSessionDismissed() {
    try {
      window.sessionStorage.setItem(SESSION_DISMISS_KEY, '1');
    } catch (e) {
      // Ignore storage errors in restricted contexts
    }
  }

  function getInstallButton() {
    return document.getElementById('btnPwaInstall');
  }

  function showInstallButton() {
    var btn = getInstallButton();
    if (!btn || isStandaloneMode()) {
      return;
    }
    btn.classList.remove('d-none');
    btn.classList.add('d-inline-flex');
  }

  function hideInstallButton() {
    var btn = getInstallButton();
    if (!btn) {
      return;
    }
    btn.classList.remove('d-inline-flex');
    btn.classList.add('d-none');
  }

  function syncModalContent() {
    var directEl = document.getElementById('pwaModalDirectArea');
    var sslEl = document.getElementById('pwaModalSslArea');
    var manualEl = document.getElementById('pwaModalManualArea');
    if (!directEl || !sslEl || !manualEl) {
      return;
    }

    directEl.classList.add('d-none');
    sslEl.classList.add('d-none');
    manualEl.classList.add('d-none');

    if (deferredPrompt) {
      directEl.classList.remove('d-none');
    } else if (swState === 'ssl_error') {
      sslEl.classList.remove('d-none');
    } else {
      manualEl.classList.remove('d-none');
    }
  }

  function openInstallModal() {
    if (isStandaloneMode()) {
      return;
    }
    var modalEl = document.getElementById('pwaInstallModal');
    if (!modalEl) {
      return;
    }
    syncModalContent();

    if (window.bootstrap && window.bootstrap.Modal) {
      modalInstance = window.bootstrap.Modal.getOrCreateInstance(modalEl);
      modalInstance.show();
    } else {
      modalEl.classList.add('show');
      modalEl.style.display = 'block';
      modalEl.removeAttribute('aria-hidden');
      document.body.classList.add('modal-open');
    }
  }

  function closeInstallModal(fromInstall) {
    var modalEl = document.getElementById('pwaInstallModal');
    if (!modalEl) {
      return;
    }
    if (fromInstall) {
      closedByInstall = true;
    }

    if (window.bootstrap && window.bootstrap.Modal) {
      var inst = modalInstance || window.bootstrap.Modal.getInstance(modalEl);
      if (inst) {
        inst.hide();
      }
    } else {
      modalEl.classList.remove('show');
      modalEl.style.display = 'none';
      modalEl.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('modal-open');
    }
  }

  function triggerNativeInstall() {
    if (!deferredPrompt) {
      openInstallModal();
      return;
    }
    var promptEvent = deferredPrompt;
    promptEvent.prompt();
    promptEvent.userChoice
      .then(function (choiceResult) {
        if (choiceResult && choiceResult.outcome === 'accepted') {
          hideInstallButton();
          closeInstallModal(true);
        }
        deferredPrompt = null;
        syncModalContent();
      })
      .catch(function () {
        deferredPrompt = null;
        syncModalContent();
      });
  }

  if ('serviceWorker' in navigator) {
    var baseUrl = window.PWA_BASE_URL || '/';
    navigator.serviceWorker
      .register(baseUrl + 'sw.js', { scope: baseUrl })
      .then(function () {
        swState = 'ready';
        syncModalContent();
      })
      .catch(function (err) {
        var msg = err ? String(err.message || '') : '';
        if (err && (err.name === 'SecurityError' || /ssl|cert|insecure|security/i.test(msg))) {
          swState = 'ssl_error';
        } else {
          swState = 'error';
        }
        syncModalContent();
        console.warn('PWA Service Worker registration failed:', err);
      });
  } else if (!window.isSecureContext) {
    swState = 'ssl_error';
  }

  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    deferredPrompt = e;
    showInstallButton();
    syncModalContent();

    if (
      window.PWA_AUTO_PROMPT_LOGIN === true &&
      !isStandaloneMode() &&
      !hasOpenedAuto &&
      !getSessionFlag()
    ) {
      hasOpenedAuto = true;
      openInstallModal();
    }
  });

  window.addEventListener('appinstalled', function () {
    deferredPrompt = null;
    hideInstallButton();
    closeInstallModal(true);
  });

  document.addEventListener('DOMContentLoaded', function () {
    var btn = getInstallButton();
    var modalBtn = document.getElementById('btnPwaModalInstall');
    var laterBtn = document.getElementById('btnPwaModalLater');
    var modalEl = document.getElementById('pwaInstallModal');

    if (isStandaloneMode()) {
      if (btn) {
        hideInstallButton();
      }
      return;
    }

    if (btn) {
      showInstallButton();
      btn.addEventListener('click', function () {
        if (deferredPrompt) {
          triggerNativeInstall();
        } else {
          openInstallModal();
        }
      });
    }

    if (modalBtn) {
      modalBtn.addEventListener('click', function () {
        triggerNativeInstall();
      });
    }

    if (laterBtn) {
      laterBtn.addEventListener('click', function () {
        setSessionDismissed();
        if (!window.bootstrap || !window.bootstrap.Modal) {
          closeInstallModal(false);
        }
      });
    }

    if (modalEl) {
      modalEl.addEventListener('hidden.bs.modal', function () {
        if (closedByInstall) {
          closedByInstall = false;
          return;
        }
        setSessionDismissed();
      });
    }

    syncModalContent();

    if (window.PWA_AUTO_PROMPT_LOGIN === true && !getSessionFlag()) {
      window.setTimeout(function () {
        if (!hasOpenedAuto && !isStandaloneMode()) {
          hasOpenedAuto = true;
          openInstallModal();
        }
      }, 1200);
    }
  });
})();
