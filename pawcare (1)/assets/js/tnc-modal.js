/**
 * PawCare — Terms & Conditions Modal
 * Works for both Login and Signup pages.
 */
(function () {
  'use strict';

  /* ── State ── */
  var hasRead    = false;  // user scrolled to bottom
  var hasAgreed  = false;  // user clicked "Setuju"
  var modalMode  = 'login'; // 'login' | 'signup'
  var pendingSubmit = null; // stored submit event for login

  /* ── Elements (resolved after DOM ready) ── */
  var overlay, agreeBtn, declineBtn, body, scrollHint, mustRead;

  function init() {
    overlay    = document.getElementById('tncOverlay');
    agreeBtn   = document.getElementById('tncAgreeBtn');
    declineBtn = document.getElementById('tncDeclineBtn');
    body       = document.getElementById('tncBody');
    scrollHint = document.getElementById('tncScrollHint');
    mustRead   = document.getElementById('tncMustRead');

    if (!overlay) return; // modal HTML not present

    /* Scroll detection */
    body.addEventListener('scroll', onBodyScroll);

    /* Agree button */
    agreeBtn.addEventListener('click', onAgree);

    /* Decline button */
    declineBtn.addEventListener('click', closeModal);

    /* Click outside to close */
    overlay.addEventListener('click', function (e) {
      if (e.target === overlay) closeModal();
    });

    /* ESC key */
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && overlay.classList.contains('active')) closeModal();
    });

    /* ── SIGNUP integration ── */
    var signupForm   = document.getElementById('signupForm');
    var agreeTos     = document.getElementById('agreeTos');
    var submitBtn    = document.getElementById('submitBtn');
    var tncOpenLinks = document.querySelectorAll('.tnc-open-link');

    if (signupForm) {
      modalMode = 'signup';

      // Open modal when clicking T&C link
      tncOpenLinks.forEach(function (link) {
        link.addEventListener('click', function (e) {
          e.preventDefault();
          resetScroll();
          openModal('signup');
        });
      });

      // Guard: if checkbox is checked without going through modal, block submit
      signupForm.addEventListener('submit', function (e) {
        if (!hasAgreed) {
          e.preventDefault();
          resetScroll();
          openModal('signup');
        }
      });
    }

    /* ── LOGIN integration ── */
    var loginForm = document.getElementById('loginForm');
    if (loginForm) {
      modalMode = 'login';

      // Check localStorage: if user already agreed once, skip modal
      if (localStorage.getItem('pawcare_tnc_agreed') === '1') {
        hasAgreed = true;
        return;
      }

      loginForm.addEventListener('submit', function (e) {
        if (!hasAgreed) {
          e.preventDefault();
          pendingSubmit = loginForm;
          resetScroll();
          openModal('login');
        }
      });
    }
  }

  function openModal(mode) {
    modalMode = mode || modalMode;
    overlay.classList.add('active');
    document.body.style.overflow = 'hidden';
    body.scrollTop = 0;
    updateAgreeBtn();
  }

  function closeModal() {
    overlay.classList.remove('active');
    document.body.style.overflow = '';
    pendingSubmit = null;
  }

  function resetScroll() {
    hasRead = false;
    updateAgreeBtn();
  }

  function onBodyScroll() {
    if (hasRead) return;
    var threshold = body.scrollHeight - body.clientHeight - 40;
    if (body.scrollTop >= threshold) {
      hasRead = true;
      updateAgreeBtn();
    }
  }

  function updateAgreeBtn() {
    if (hasRead) {
      agreeBtn.disabled = false;
      if (scrollHint) scrollHint.classList.add('hidden');
      if (mustRead)   mustRead.classList.add('hidden');
    } else {
      agreeBtn.disabled = true;
      if (scrollHint) scrollHint.classList.remove('hidden');
      if (mustRead)   mustRead.classList.remove('hidden');
    }
  }

  function onAgree() {
    hasAgreed = true;
    closeModal();

    if (modalMode === 'signup') {
      // Tick the agree_tos checkbox and enable submit
      var agreeTos  = document.getElementById('agreeTos');
      var submitBtn = document.getElementById('submitBtn');
      if (agreeTos)  { agreeTos.checked = true; agreeTos.dispatchEvent(new Event('change')); }
      if (submitBtn) submitBtn.disabled = false;
    }

    if (modalMode === 'login') {
      // Remember agreement in localStorage so modal doesn't repeat
      try { localStorage.setItem('pawcare_tnc_agreed', '1'); } catch(e) {}
      if (pendingSubmit) {
        pendingSubmit.submit();
        pendingSubmit = null;
      }
    }
  }

  /* Expose openModal globally (e.g. for a "Read T&C" link) */
  window.openTncModal = openModal;

  document.addEventListener('DOMContentLoaded', init);
})();
