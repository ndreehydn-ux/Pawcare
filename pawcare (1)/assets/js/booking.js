/**
 * booking.js — PawCare Booking Flow JS
 */

(function () {
  'use strict';

  // ── Step wizard state ──────────────────────────────
  const BookingState = {
    service    : null,  // grooming | walking | hotel | taxi
    groomer    : null,
    package    : null,
    date       : null,
    time       : null,
    duration   : null,
    pickup     : null,
    destination: null,
    petSize    : null,
    hotelId    : null,
    roomType   : null,
    checkin    : null,
    checkout   : null,
    notes      : '',
    price      : 0,
  };

  // ── Step navigation ───────────────────────────────
  let currentStep = 1;

  function goToStep(step) {
    const steps = document.querySelectorAll('.booking-step');
    const indicators = document.querySelectorAll('.step-indicator');

    steps.forEach((el, i) => {
      el.classList.toggle('active', i + 1 === step);
      el.style.display = i + 1 === step ? 'block' : 'none';
    });

    indicators.forEach((el, i) => {
      el.classList.remove('active', 'completed');
      if (i + 1 === step) el.classList.add('active');
      if (i + 1 < step)   el.classList.add('completed');
    });

    currentStep = step;
    window.scrollTo({ top: 0, behavior: 'smooth' });
    updateProgressBar(step);
  }

  function updateProgressBar(step) {
    const bar = document.querySelector('.booking-progress-fill');
    const total = document.querySelectorAll('.booking-step').length;
    if (bar) bar.style.width = ((step - 1) / (total - 1) * 100) + '%';
  }

  function nextStep() {
    if (validateStep(currentStep)) {
      goToStep(currentStep + 1);
    }
  }

  function prevStep() {
    if (currentStep > 1) goToStep(currentStep - 1);
  }

  function validateStep(step) {
    switch (step) {
      case 1: // Groomer/Hotel/Walker selection
        if (!BookingState.groomer && !BookingState.hotelId) {
          showToast('Pilih groomer / hotel terlebih dahulu.', 'error');
          return false;
        }
        return true;
      case 2: // Package / Duration
        if (BookingState.service === 'grooming' && !BookingState.package) {
          showToast('Pilih paket grooming.', 'error');
          return false;
        }
        if (BookingState.service === 'walking' && !BookingState.duration) {
          showToast('Pilih durasi walking.', 'error');
          return false;
        }
        return true;
      case 3: // Date
        if (!BookingState.date) {
          showToast('Pilih tanggal terlebih dahulu.', 'error');
          return false;
        }
        return true;
      case 4: // Time
        if (BookingState.service !== 'hotel' && !BookingState.time) {
          showToast('Pilih waktu terlebih dahulu.', 'error');
          return false;
        }
        return true;
      default: return true;
    }
  }

  // ── Groomer selection ─────────────────────────────
  function initGroomerSelection() {
    const cards = document.querySelectorAll('.groomer-select-card');
    cards.forEach(card => {
      card.addEventListener('click', () => {
        cards.forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');
        BookingState.groomer = {
          id  : card.dataset.groomerId,
          name: card.dataset.groomerName,
          img : card.dataset.groomerImg,
        };
      });
    });
  }

  // ── Package selection ─────────────────────────────
  function initPackageSelection() {
    const cards = document.querySelectorAll('.package-card');
    cards.forEach(card => {
      card.addEventListener('click', () => {
        cards.forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');
        BookingState.package = card.dataset.package;
        BookingState.price   = parseInt(card.dataset.price) || 0;
        updatePriceSummary();
      });
    });
  }

  // ── Duration selection (walking) ──────────────────
  function initDurationSelection() {
    const cards = document.querySelectorAll('.duration-card');
    cards.forEach(card => {
      card.addEventListener('click', () => {
        cards.forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');
        BookingState.duration = card.dataset.duration;
        BookingState.price    = parseInt(card.dataset.price) || 0;
        updatePriceSummary();
      });
    });
  }

  // ── Room type selection (hotel) ───────────────────
  function initRoomTypeSelection() {
    const cards = document.querySelectorAll('.room-type-card');
    cards.forEach(card => {
      card.addEventListener('click', () => {
        cards.forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');
        BookingState.roomType = card.dataset.room;
        BookingState.price    = parseInt(card.dataset.price) || 0;
        updatePriceSummary();
      });
    });
  }

  // ── Calendar ──────────────────────────────────────
  function initCalendar() {
    const calendarEl = document.querySelector('.booking-calendar');
    if (!calendarEl) return;

    let currentMonth = new Date();
    currentMonth.setDate(1);

    function renderCalendar() {
      const year  = currentMonth.getFullYear();
      const month = currentMonth.getMonth();

      const monthNames = ['January','February','March','April','May','June',
                          'July','August','September','October','November','December'];

      const headerEl = calendarEl.querySelector('.cal-month-label');
      if (headerEl) headerEl.textContent = `${monthNames[month]} ${year}`;

      const gridEl = calendarEl.querySelector('.cal-days-grid');
      if (!gridEl) return;

      const firstDay  = new Date(year, month, 1).getDay();
      const daysCount = new Date(year, month + 1, 0).getDate();
      const today     = new Date();
      today.setHours(0,0,0,0);

      gridEl.innerHTML = '';

      // Day headers
      ['S','M','T','W','T','F','S'].forEach(d => {
        const el = document.createElement('div');
        el.className = 'cal-day-header';
        el.textContent = d;
        gridEl.appendChild(el);
      });

      // Empty slots
      for (let i = 0; i < firstDay; i++) {
        const el = document.createElement('div');
        el.className = 'cal-day empty';
        gridEl.appendChild(el);
      }

      // Days
      for (let d = 1; d <= daysCount; d++) {
        const el   = document.createElement('div');
        const date = new Date(year, month, d);
        el.className = 'cal-day';
        el.textContent = d;

        if (date < today) {
          el.classList.add('past');
        } else {
          el.addEventListener('click', () => {
            calendarEl.querySelectorAll('.cal-day').forEach(x => x.classList.remove('selected'));
            el.classList.add('selected');
            BookingState.date = `${year}-${String(month+1).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
            updateDateDisplay();
          });

          // Mark today
          if (date.getTime() === today.getTime()) el.classList.add('today');

          // Restore previously selected
          const sel = BookingState.date;
          if (sel && sel === `${year}-${String(month+1).padStart(2,'0')}-${String(d).padStart(2,'0')}`) {
            el.classList.add('selected');
          }
        }

        gridEl.appendChild(el);
      }
    }

    renderCalendar();

    // Prev / Next buttons
    const prevBtn = calendarEl.querySelector('.cal-prev');
    const nextBtn = calendarEl.querySelector('.cal-next');

    if (prevBtn) {
      prevBtn.addEventListener('click', () => {
        currentMonth.setMonth(currentMonth.getMonth() - 1);
        renderCalendar();
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', () => {
        currentMonth.setMonth(currentMonth.getMonth() + 1);
        renderCalendar();
      });
    }
  }

  function updateDateDisplay() {
    const displays = document.querySelectorAll('.selected-date-display');
    if (!BookingState.date) return;
    const d = new Date(BookingState.date);
    const formatted = d.toLocaleDateString('id-ID', { weekday:'long', day:'numeric', month:'long', year:'numeric' });
    displays.forEach(el => el.textContent = formatted);
  }

  // ── Time slots ─────────────────────────────────────
  function initTimeSlots() {
    const slots = document.querySelectorAll('.time-slot');
    slots.forEach(slot => {
      if (slot.classList.contains('unavailable')) return;
      slot.addEventListener('click', () => {
        slots.forEach(s => s.classList.remove('selected'));
        slot.classList.add('selected');
        BookingState.time = slot.dataset.time;
      });
    });
  }

  // ── Price summary ──────────────────────────────────
  function updatePriceSummary() {
    const serviceFee = Math.round(BookingState.price * 0.05);
    const tax        = Math.round((BookingState.price + serviceFee) * 0.11);
    const total      = BookingState.price + serviceFee + tax;

    const fmt = (n) => 'Rp' + n.toLocaleString('id-ID');

    const rows = {
      '.price-base'   : fmt(BookingState.price),
      '.price-fee'    : fmt(serviceFee),
      '.price-tax'    : fmt(tax),
      '.price-total'  : fmt(total),
      '.summary-total': fmt(total),
    };

    for (const [sel, val] of Object.entries(rows)) {
      document.querySelectorAll(sel).forEach(el => el.textContent = val);
    }

    BookingState._total = total;
  }

  // ── Hotel check-in/check-out ───────────────────────
  function initHotelDates() {
    const checkinInput  = document.getElementById('checkin-date');
    const checkoutInput = document.getElementById('checkout-date');
    const nightsDisplay = document.querySelector('.nights-count');

    if (!checkinInput || !checkoutInput) return;

    // Min date = today
    const today = new Date().toISOString().split('T')[0];
    checkinInput.min  = today;
    checkoutInput.min = today;

    function updateNights() {
      const ci = new Date(checkinInput.value);
      const co = new Date(checkoutInput.value);
      if (isNaN(ci) || isNaN(co) || co <= ci) return;
      const nights = Math.round((co - ci) / 86400000);
      if (nightsDisplay) nightsDisplay.textContent = nights + ' Night' + (nights > 1 ? 's' : '');
      BookingState.checkin  = checkinInput.value;
      BookingState.checkout = checkoutInput.value;
      const nightlyRate = BookingState.price;
      BookingState.price = nightlyRate * nights;
      updatePriceSummary();
    }

    checkinInput.addEventListener('change', () => {
      checkoutInput.min = checkinInput.value;
      updateNights();
    });

    checkoutInput.addEventListener('change', updateNights);
  }

  // ── Taxi location ─────────────────────────────────
  function initTaxiForm() {
    const pickupInput = document.getElementById('taxi-pickup');
    const destInput   = document.getElementById('taxi-destination');
    const suggestions = document.querySelector('.location-suggestions');

    const popularLocations = [
      { name: 'Universitas Multimedia Nusantara', address: 'Jalan Scientia Boulevard Gading, Curug Sangereng, Serpong, Kabupaten Tangerang, Banten 15810' },
      { name: 'Universitas Pelita Harapan',        address: 'Jalan M.H. Thamrin Boulevard No.1100, Kp. Dua, Kec. Kp. Dua, Kabupaten Tangerang, Banten 15811' },
      { name: 'Aloglo Kolam Renang',               address: 'Medang, Kec. Pagedangan, Kabupaten Tangerang, Banten 15334' },
    ];

    function showSuggestions(input) {
      if (!suggestions) return;
      suggestions.innerHTML = '';
      popularLocations.forEach(loc => {
        const item = document.createElement('div');
        item.className = 'location-suggestion-item';
        item.innerHTML = `<span class="loc-icon">📍</span><div><strong>${loc.name}</strong><small>${loc.address}</small></div>`;
        item.addEventListener('click', () => {
          input.value = loc.name;
          if (input === pickupInput) BookingState.pickup = loc.name;
          else BookingState.destination = loc.name;
          suggestions.style.display = 'none';
          estimateTaxiPrice();
        });
        suggestions.appendChild(item);
      });
      suggestions.style.display = 'block';
    }

    if (pickupInput) {
      pickupInput.addEventListener('focus', () => showSuggestions(pickupInput));
      pickupInput.addEventListener('input', () => showSuggestions(pickupInput));
    }

    if (destInput) {
      destInput.addEventListener('focus', () => showSuggestions(destInput));
      destInput.addEventListener('input', () => showSuggestions(destInput));
    }

    document.addEventListener('click', (e) => {
      if (suggestions && !e.target.closest('.taxi-location-wrap')) {
        suggestions.style.display = 'none';
      }
    });
  }

  function estimateTaxiPrice() {
    const serviceCards = document.querySelectorAll('.taxi-service-card');
    serviceCards.forEach(card => {
      if (card.classList.contains('selected')) {
        BookingState.price = parseInt(card.dataset.price) || 35000;
        updatePriceSummary();
      }
    });
  }

  function initTaxiServiceCards() {
    const cards = document.querySelectorAll('.taxi-service-card');
    cards.forEach(card => {
      card.addEventListener('click', () => {
        cards.forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');
        BookingState.price = parseInt(card.dataset.price) || 0;
        updatePriceSummary();
      });
    });
  }

  // ── Payment method selection ───────────────────────
  function initPaymentMethods() {
    const methods = document.querySelectorAll('.payment-method-item');
    methods.forEach(method => {
      method.addEventListener('click', () => {
        methods.forEach(m => m.classList.remove('selected'));
        method.classList.add('selected');

        // Show detail if virtual account
        const vaDetail = document.querySelector('.va-detail');
        if (vaDetail) {
          vaDetail.style.display = method.dataset.type === 'va' ? 'block' : 'none';
        }

        // Show QRIS
        const qrisDetail = document.querySelector('.qris-detail');
        if (qrisDetail) {
          qrisDetail.style.display = method.dataset.type === 'qris' ? 'block' : 'none';
        }
      });
    });

    // Payment accordion sections
    const sections = document.querySelectorAll('.payment-section-header');
    sections.forEach(header => {
      header.addEventListener('click', () => {
        const content = header.nextElementSibling;
        const icon    = header.querySelector('.section-toggle');
        const isOpen  = content.style.display !== 'none';
        content.style.display = isOpen ? 'none' : 'block';
        if (icon) icon.textContent = isOpen ? '∨' : '∧';
      });
    });
  }

  // ── Step navigation buttons ────────────────────────
  function initStepButtons() {
    document.querySelectorAll('[data-next-step]').forEach(btn => {
      btn.addEventListener('click', () => {
        const target = parseInt(btn.dataset.nextStep);
        if (target) goToStep(target);
        else nextStep();
      });
    });

    document.querySelectorAll('[data-prev-step]').forEach(btn => {
      btn.addEventListener('click', () => {
        const target = parseInt(btn.dataset.prevStep);
        if (target) goToStep(target);
        else prevStep();
      });
    });

    document.querySelectorAll('.btn-next-step').forEach(btn => {
      btn.addEventListener('click', nextStep);
    });

    document.querySelectorAll('.btn-prev-step').forEach(btn => {
      btn.addEventListener('click', prevStep);
    });
  }

  // ── Booking confirmation ───────────────────────────
  function initConfirmBooking() {
    const confirmBtn = document.getElementById('confirmBookingBtn');
    if (!confirmBtn) return;

    confirmBtn.addEventListener('click', () => {
      // Populate booking review page
      populateReview();
      nextStep();
    });
  }

  function populateReview() {
    const reviewPage = document.querySelector('.booking-review');
    if (!reviewPage) return;

    const set = (sel, val) => {
      reviewPage.querySelectorAll(sel).forEach(el => el.textContent = val);
    };

    if (BookingState.groomer) set('.review-groomer', BookingState.groomer.name);
    if (BookingState.package) set('.review-package', BookingState.package);
    if (BookingState.date)    set('.review-date', formatDate(BookingState.date));
    if (BookingState.time)    set('.review-time', BookingState.time);
    if (BookingState.duration) set('.review-duration', BookingState.duration);

    updatePriceSummary();
  }

  function formatDate(dateStr) {
    const d = new Date(dateStr);
    return d.toLocaleDateString('id-ID', { weekday:'long', day:'numeric', month:'long', year:'numeric' });
  }

  // ── Notes / additional info ─────────────────────────
  function initNotes() {
    const notesInput = document.querySelector('textarea[name="notes"], #bookingNotes');
    if (!notesInput) return;

    const counter = document.querySelector('.notes-counter');
    notesInput.addEventListener('input', () => {
      BookingState.notes = notesInput.value;
      if (counter) counter.textContent = notesInput.value.length + '/500';
    });
  }

  // ── Booking history tabs ───────────────────────────
  function initBookingHistoryTabs() {
    const tabs    = document.querySelectorAll('.booking-tab');
    const panels  = document.querySelectorAll('.booking-panel');

    tabs.forEach(tab => {
      tab.addEventListener('click', () => {
        tabs.forEach(t => t.classList.remove('active'));
        tab.classList.add('active');

        const target = tab.dataset.status;
        panels.forEach(p => {
          p.style.display = (!target || target === 'all' || p.dataset.status === target) ? 'block' : 'none';
        });
      });
    });
  }

  // ── Cancel booking ─────────────────────────────────
  function initCancelBooking() {
    document.querySelectorAll('.cancel-booking-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        if (confirm('Yakin ingin membatalkan booking ini?')) {
          const card = btn.closest('.booking-card');
          if (card) {
            const badge = card.querySelector('.badge');
            if (badge) {
              badge.className = 'badge cancelled';
              badge.textContent = 'Cancelled';
            }
            btn.remove();
            showToast('Booking berhasil dibatalkan.', 'success');
          }
        }
      });
    });
  }

  // ── Star rating (review after service) ────────────
  function initStarRating() {
    const stars = document.querySelectorAll('.star-rating .star');
    const input = document.getElementById('ratingValue');

    stars.forEach((star, i) => {
      star.addEventListener('mouseover', () => {
        stars.forEach((s, j) => s.classList.toggle('hovered', j <= i));
      });

      star.addEventListener('mouseleave', () => {
        stars.forEach(s => s.classList.remove('hovered'));
      });

      star.addEventListener('click', () => {
        const rating = i + 1;
        stars.forEach((s, j) => s.classList.toggle('active', j < rating));
        if (input) input.value = rating;

        // Enable submit button
        const submitBtn = document.querySelector('.submit-review-btn');
        if (submitBtn) submitBtn.removeAttribute('disabled');
      });
    });
  }

  // ── Toast helper ──────────────────────────────────
  function showToast(msg, type = 'info') {
    if (typeof window.showToast === 'function') { window.showToast(msg, type); return; }
    const t = document.createElement('div');
    t.style.cssText = `position:fixed;bottom:90px;left:50%;transform:translateX(-50%);background:#333;color:#fff;padding:12px 20px;border-radius:12px;font-size:13px;z-index:9999;`;
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(() => t.remove(), 3000);
  }

  // ── Init ──────────────────────────────────────────
  document.addEventListener('DOMContentLoaded', () => {
    initGroomerSelection();
    initPackageSelection();
    initDurationSelection();
    initRoomTypeSelection();
    initCalendar();
    initTimeSlots();
    initHotelDates();
    initTaxiForm();
    initTaxiServiceCards();
    initPaymentMethods();
    initStepButtons();
    initConfirmBooking();
    initNotes();
    initBookingHistoryTabs();
    initCancelBooking();
    initStarRating();
    goToStep(1);
  });

  // Expose for PHP pages
  window.BookingState = BookingState;
  window.goToStep     = goToStep;
  window.nextStep     = nextStep;
  window.prevStep     = prevStep;

})();