<?php
/**
 * PawCare — Booking Card Component
 *
 * Usage: renderBookingCard($booking);
 *
 * Keys: id, service_type (grooming|walking|hotel|taxi),
 *       service_name, staff(opt), pet_name(opt),
 *       date, time(opt), check_in(opt), check_out(opt),
 *       status, total_amount, payment_method(opt), payment_status(opt)
 */

function renderBookingCard(array $b): void {
  $id     = htmlspecialchars($b['id']           ?? '');
  $type   = $b['service_type'] ?? 'grooming';
  $svcName= htmlspecialchars($b['service_name'] ?? ucfirst($type));
  $staff  = htmlspecialchars($b['staff']        ?? $b['groomer'] ?? $b['walker'] ?? '');
  $pet    = htmlspecialchars($b['pet_name']      ?? '');
  $status = $b['status']       ?? 'pending';
  $total  = (int)($b['total_amount'] ?? $b['total'] ?? 0);

  // Date string
  if ($type === 'hotel') {
    $ci = !empty($b['check_in'])  ? date('d M Y', strtotime($b['check_in']))  : '';
    $co = !empty($b['check_out']) ? date('d M Y', strtotime($b['check_out'])) : '';
    $dateStr = $ci && $co ? "$ci → $co" : $ci;
    if (!empty($b['nights'])) $dateStr .= " ({$b['nights']} malam)";
  } else {
    $d = !empty($b['date'] ?? $b['booking_date']) ? date('D, d M Y', strtotime($b['date'] ?? $b['booking_date'])) : '';
    $t = !empty($b['time'] ?? $b['booking_time']) ? date('H:i', strtotime($b['time'] ?? $b['booking_time'])) : '';
    $dateStr = trim("$d" . ($t ? " • $t" : ''));
  }

  $icons = ['grooming'=>'✂️','walking'=>'🦮','hotel'=>'🏨','taxi'=>'🚗'];
  $icon  = $icons[$type] ?? '🐾';

  $statusMap = [
    'pending'     => ['Pending',            'bc-pending'],
    'confirmed'   => ['Dikonfirmasi',       'bc-upcoming'],
    'upcoming'    => ['Upcoming',           'bc-upcoming'],
    'in_progress' => ['Berlangsung',        'bc-active'],
    'walking'     => ['Sedang Berjalan',    'bc-active'],
    'checked_in'  => ['Check In',          'bc-active'],
    'on_trip'     => ['Dalam Perjalanan',   'bc-active'],
    'bathing'     => ['Sedang Dimandikan',  'bc-active'],
    'drying'      => ['Sedang Dikeringkan', 'bc-active'],
    'styling'     => ['Sedang Ditata',      'bc-active'],
    'completed'   => ['Selesai',            'bc-done'],
    'cancelled'   => ['Dibatalkan',         'bc-cancel'],
    'refunded'    => ['Refunded',           'bc-cancel'],
  ];
  [$statusLabel, $statusClass] = $statusMap[$status] ?? [ucfirst($status), 'bc-pending'];

  $isActive    = in_array($status, ['in_progress','walking','checked_in','on_trip','bathing','drying','styling']);
  $isUpcoming  = in_array($status, ['pending','confirmed']);
  $isCompleted = $status === 'completed';

  $payStatus  = $b['payment_status'] ?? '';
  $payMethod  = strtoupper($b['payment_method'] ?? '');
?>
<div class="booking-card booking-card--<?= htmlspecialchars($type) ?>">

  <!-- Icon -->
  <div class="bc-icon"><?= $icon ?></div>

  <!-- Body -->
  <div class="bc-body">
    <div class="bc-top">
      <div class="bc-service-wrap">
        <span class="bc-service"><?= $svcName ?></span>
        <?php if ($pet): ?>
          <span class="bc-pet">· <?= $pet ?></span>
        <?php endif; ?>
      </div>
      <span class="bc-badge <?= $statusClass ?>"><?= $statusLabel ?></span>
    </div>

    <?php if ($staff): ?>
      <p class="bc-staff">👤 <?= $staff ?></p>
    <?php endif; ?>

    <?php if ($dateStr): ?>
      <p class="bc-date">📅 <?= $dateStr ?></p>
    <?php endif; ?>

    <?php if ($payMethod): ?>
      <p class="bc-pay">
        💳 <?= $payMethod ?>
        <span class="bc-pay-status <?= $payStatus === 'paid' ? 'paid' : 'unpaid' ?>">
          <?= $payStatus === 'paid' ? '✓ Paid' : 'Unpaid' ?>
        </span>
      </p>
    <?php endif; ?>

    <div class="bc-footer">
      <span class="bc-total">Rp <?= number_format($total,0,',','.') ?></span>
      <div class="bc-actions">
        <?php if ($isActive): ?>
          <a href="<?= APP_URL ?>/services/<?= $type ?>.php?tracking=<?= urlencode($id) ?>"
             class="bc-btn bc-btn--primary">📍 Tracking</a>
        <?php endif; ?>
        <?php if ($isCompleted): ?>
          <button class="bc-btn bc-btn--secondary"
                  onclick="bcOpenReview('<?= addslashes($id) ?>')">⭐ Review</button>
        <?php endif; ?>
        <?php if ($isUpcoming): ?>
          <button class="bc-btn bc-btn--danger"
                  onclick="bcCancel('<?= addslashes($id) ?>')">Batalkan</button>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>
<?php
}
?>

<style>
/* ─── Booking Card ──────────────────────────────────── */
.booking-card {
  display: flex;
  gap: 14px;
  background: #fff;
  border-radius: 18px;
  padding: 16px;
  box-shadow: 0 2px 12px rgba(0,0,0,.055);
  border: 1.5px solid #F5EAE0;
  transition: transform .22s, box-shadow .22s;
}
.booking-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(0,0,0,.09);
}
.bc-icon {
  width: 50px; height: 50px;
  background: #FFF3E6;
  border-radius: 14px;
  display: flex; align-items: center; justify-content: center;
  font-size: 24px;
  flex-shrink: 0;
}
.bc-body { flex: 1; min-width: 0; }
.bc-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 8px;
  margin-bottom: 6px;
}
.bc-service-wrap { display: flex; align-items: center; gap: 4px; flex-wrap: wrap; min-width: 0; }
.bc-service { font-size: 13px; font-weight: 700; color: #1A1108; }
.bc-pet     { font-size: 12px; color: #9B8B7E; }
.bc-badge {
  font-size: 10px; font-weight: 600;
  padding: 3px 9px;
  border-radius: 20px;
  white-space: nowrap;
  flex-shrink: 0;
}
.bc-pending  { background:#FFF3CD; color:#856404; }
.bc-upcoming { background:#CCE5FF; color:#004085; }
.bc-active   { background:#D4EDDA; color:#155724; }
.bc-done     { background:#E9ECEF; color:#495057; }
.bc-cancel   { background:#F8D7DA; color:#721c24; }

.bc-staff, .bc-date, .bc-pay {
  font-size: 11px;
  color: #9B8B7E;
  margin-bottom: 3px;
}
.bc-pay-status {
  font-size: 10px;
  font-weight: 600;
  padding: 1px 7px;
  border-radius: 10px;
  margin-left: 4px;
}
.bc-pay-status.paid   { background:#D4EDDA; color:#155724; }
.bc-pay-status.unpaid { background:#FFF3CD; color:#856404; }

.bc-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: 10px;
  flex-wrap: wrap;
  gap: 8px;
}
.bc-total {
  font-size: 14px;
  font-weight: 800;
  color: #E8742A;
}
.bc-actions { display: flex; gap: 6px; flex-wrap: wrap; }
.bc-btn {
  font-size: 11px; font-weight: 600;
  font-family: 'Poppins', sans-serif;
  padding: 5px 12px;
  border-radius: 10px;
  border: none;
  cursor: pointer;
  text-decoration: none;
  transition: all .2s;
  display: inline-flex; align-items: center; gap: 4px;
}
.bc-btn--primary   { background: rgba(232,116,42,.10); color: #E8742A; }
.bc-btn--primary:hover { background: rgba(232,116,42,.20); }
.bc-btn--secondary { background: #F5EAE0; color: #6B5B4E; }
.bc-btn--secondary:hover { background: #EDE0D4; }
.bc-btn--danger    { background: #F8D7DA; color: #721c24; }
.bc-btn--danger:hover { background: #f1aeb5; }

/* List wrapper */
.bookings-list { display: flex; flex-direction: column; gap: 12px; }
</style>

<script>
function bcOpenReview(bookingId) {
  if (typeof window.openReviewModal === 'function') {
    window.openReviewModal(bookingId);
    return;
  }
  // Simple fallback inline modal
  var rating = prompt('Rating (1-5)?', '5');
  if (!rating) return;
  var comment = prompt('Komentar (opsional):') || '';
  if (typeof PawAPI !== 'undefined') {
    PawAPI.Booking.submitReview(bookingId, parseInt(rating), comment)
      .then(function(d){
        if (d && d.success) PawAPI.toast('Review berhasil dikirim! 🎉', 'success');
      });
  }
}

function bcCancel(bookingId) {
  if (!confirm('Batalkan booking ' + bookingId + '?')) return;
  if (typeof PawAPI !== 'undefined') {
    PawAPI.Booking.cancel(bookingId)
      .then(function(d){
        if (d && d.success) {
          PawAPI.toast('Booking dibatalkan.', 'success');
          setTimeout(function(){ location.reload(); }, 800);
        } else {
          PawAPI.toast(d.message || 'Gagal membatalkan.', 'error');
        }
      });
  } else {
    PawAPI && PawAPI.toast('Booking dibatalkan.', 'success');
    location.reload();
  }
}
</script>