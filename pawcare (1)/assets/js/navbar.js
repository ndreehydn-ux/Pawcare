/**
 * navbar.js — PawCare Bottom Navigation & Sticky Header
 */

(function () {
  'use strict';

  // ── Active nav item detection ──────────────────────
  function setActiveNav() {
    const path = window.location.pathname;
    const navItems = document.querySelectorAll('.bottom-nav-item');

    const routeMap = {
      '/customer/home.php'    : 'home',
      '/customer/shop.php'    : 'shop',
      '/shop/'                : 'shop',
      '/customer/bookings.php': 'bookings',
      '/services/'            : 'bookings',
      '/customer/profile.php' : 'profile',
      '/profile/'             : 'profile',
    };

    let activeKey = 'home';
    for (const [route, key] of Object.entries(routeMap)) {
      if (path.includes(route)) { activeKey = key; break; }
    }

    navItems.forEach(item => {
      const key = item.dataset.nav;
      item.classList.toggle('active', key === activeKey);
    });
  }

  // ── Scroll-based header shadow ──────────────────────
  function initHeaderScroll() {
    const header = document.querySelector('.page-header, .profile-header, .service-header');
    if (!header) return;

    window.addEventListener('scroll', () => {
      header.classList.toggle('scrolled', window.scrollY > 10);
    }, { passive: true });
  }

  // ── Admin sidebar toggle (mobile) ──────────────────
  function initAdminSidebar() {
    const toggle = document.getElementById('adminMenuToggle');
    const sidebar = document.querySelector('.admin-sidebar');
    const overlay = document.getElementById('adminSidebarOverlay');

    if (!toggle || !sidebar) return;

    toggle.addEventListener('click', () => {
      sidebar.classList.toggle('open');
      if (overlay) overlay.classList.toggle('show');
    });

    if (overlay) {
      overlay.addEventListener('click', () => {
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
      });
    }
  }

  // ── Admin nav expand/collapse ──────────────────────
  function initAdminNavExpand() {
    const expandItems = document.querySelectorAll('.admin-nav-item[data-expandable]');
    expandItems.forEach(item => {
      item.addEventListener('click', () => {
        item.classList.toggle('expanded');
        const sub = item.nextElementSibling;
        if (sub && sub.classList.contains('admin-nav-sub')) {
          sub.style.display = item.classList.contains('expanded') ? 'block' : 'none';
        }
      });
    });
  }

  // ── Admin tab switching ────────────────────────────
  function initAdminTabs() {
    const tabs = document.querySelectorAll('.admin-tab');
    const panels = document.querySelectorAll('.admin-tab-panel');

    tabs.forEach(tab => {
      tab.addEventListener('click', () => {
        const target = tab.dataset.tab;

        tabs.forEach(t => t.classList.remove('active'));
        tab.classList.add('active');

        panels.forEach(p => {
          p.style.display = p.dataset.panel === target ? 'block' : 'none';
        });
      });
    });
  }

  // ── Bottom nav tap animation ───────────────────────
  function initNavTapFeedback() {
    const items = document.querySelectorAll('.bottom-nav-item');
    items.forEach(item => {
      item.addEventListener('click', () => {
        item.classList.add('tapped');
        setTimeout(() => item.classList.remove('tapped'), 300);
      });
    });
  }

  // ── Back button history ────────────────────────────
  function initBackButtons() {
    const backBtns = document.querySelectorAll('.back-btn[data-back]');
    backBtns.forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        const target = btn.dataset.back;
        if (target === 'history') {
          history.back();
        } else if (target) {
          window.location.href = target;
        }
      });
    });
  }

  // ── Sticky nav hide on scroll down (mobile) ────────
  function initStickyBottomNav() {
    const nav = document.querySelector('.bottom-nav');
    if (!nav) return;

    let lastScroll = 0;
    let ticking = false;

    window.addEventListener('scroll', () => {
      if (!ticking) {
        requestAnimationFrame(() => {
          const currentScroll = window.scrollY;
          if (currentScroll > lastScroll + 5 && currentScroll > 80) {
            nav.classList.add('hidden');
          } else if (currentScroll < lastScroll - 5) {
            nav.classList.remove('hidden');
          }
          lastScroll = currentScroll;
          ticking = false;
        });
        ticking = true;
      }
    }, { passive: true });
  }

  // ── Notification badge pulse ───────────────────────
  function initNotifBadges() {
    const badges = document.querySelectorAll('.bottom-nav-item .nav-badge');
    badges.forEach(badge => {
      if (parseInt(badge.textContent) > 0) {
        badge.classList.add('pulse');
      }
    });
  }

  // ── Init all ──────────────────────────────────────
  document.addEventListener('DOMContentLoaded', () => {
    setActiveNav();
    initHeaderScroll();
    initAdminSidebar();
    initAdminNavExpand();
    initAdminTabs();
    initNavTapFeedback();
    initBackButtons();
    initStickyBottomNav();
    initNotifBadges();
  });

})();