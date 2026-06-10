<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../config/middleware.php';
requireAdminAuth();
$admin = getCurrentAdmin();

// All staff from config (groomers + dummy walkers/drivers/hotel staff)
$allStaff = array_merge(
    array_map(fn($g) => array_merge($g, ['department'=>'grooming','role'=>'Pet Groomer']), $DUMMY_GROOMERS ?? []),
    [
        ['id'=>101,'name'=>'Andi Prasetyo',  'role'=>'Pet Walker',        'department'=>'walking','rating'=>4.9,'completed'=>52,'status'=>'available','photo'=>'','experience'=>'5 Years','specialties'=>['SMALL DOGS','CITY WALKS']],
        ['id'=>102,'name'=>'Sarah Lestari',  'role'=>'Pet Walker',        'department'=>'walking','rating'=>4.8,'completed'=>45,'status'=>'available','photo'=>'','experience'=>'3 Years','specialties'=>['ALL SIZES','PARK WALKS']],
        ['id'=>103,'name'=>'Reza Firmansyah','role'=>'Pet Walker',        'department'=>'walking','rating'=>4.7,'completed'=>38,'status'=>'on_leave', 'photo'=>'','experience'=>'4 Years','specialties'=>['LARGE DOGS','TRAIL WALKS']],
        ['id'=>201,'name'=>'Elena Woods',    'role'=>'Hotel Attendant',   'department'=>'hotel',  'rating'=>4.9,'completed'=>120,'status'=>'available','photo'=>'','experience'=>'6 Years','specialties'=>['FEEDING','PLAYTIME']],
        ['id'=>202,'name'=>'Marcus Chen',    'role'=>'Hotel Attendant',   'department'=>'hotel',  'rating'=>4.8,'completed'=>98,'status'=>'available','photo'=>'','experience'=>'4 Years','specialties'=>['GROOMING','CARE']],
        ['id'=>301,'name'=>'Budi Santoso',   'role'=>'Pet Taxi Driver',   'department'=>'taxi',   'rating'=>4.9,'completed'=>340,'status'=>'available','photo'=>'','experience'=>'7 Years','specialties'=>['SEDAN','ALL AREAS']],
        ['id'=>302,'name'=>'David Miller',   'role'=>'Pet Taxi Driver',   'department'=>'taxi',   'rating'=>4.8,'completed'=>280,'status'=>'available','photo'=>'','experience'=>'5 Years','specialties'=>['SUV','LONG DISTANCE']],
    ]
);

// Handle add/edit/delete via POST (session-based dummy)
if (isPost()) {
    $action = postParam('action');
    if ($action === 'add') {
        $new = [
            'id'         => time(),
            'name'       => postParam('name'),
            'role'       => postParam('role'),
            'department' => postParam('department'),
            'rating'     => 5.0,
            'completed'  => 0,
            'status'     => 'available',
            'photo'      => '',
            'experience' => postParam('experience').' Years',
            'specialties'=> [],
        ];
        $_SESSION['custom_staff'][] = $new;
        setFlash('success', 'Staff '.$new['name'].' berhasil ditambahkan.');
    } elseif ($action === 'delete') {
        $delId = postInt('staff_id');
        if (isset($_SESSION['custom_staff'])) {
            $_SESSION['custom_staff'] = array_values(array_filter($_SESSION['custom_staff'], fn($s) => $s['id'] != $delId));
        }
        setFlash('success', 'Staff berhasil dihapus.');
    }
    header('Location: '.$_SERVER['REQUEST_URI']); exit;
}

// Merge session custom staff
$customStaff = $_SESSION['custom_staff'] ?? [];
$allStaff    = array_merge($allStaff, $customStaff);

$filterDept = getParam('dept', 'all');
$displayed  = $filterDept === 'all' ? $allStaff : array_values(array_filter($allStaff, fn($s) => ($s['department']??'')===$filterDept));

$deptCounts = ['all'=>count($allStaff)];
foreach (['grooming','walking','hotel','taxi'] as $d) {
    $deptCounts[$d] = count(array_filter($allStaff, fn($s) => ($s['department']??'')===$d));
}
$onDuty = count(array_filter($allStaff, fn($s) => $s['status']==='available'));

$pageTitle     = 'Staff Management — PawCare Admin';
$activeSection = 'staff';
include __DIR__.'/_head.php';
?>

<div class="admin-topbar">
  <button onclick="openSidebar()" style="background:none;border:none;cursor:pointer;color:#1A1108;display:flex;align-items:center;padding:4px;border-radius:8px">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
  </button>
  <div class="admin-topbar-title">👥 Staff Management</div>
  <button onclick="document.getElementById('addModal').classList.add('open')" class="admin-btn primary sm" style="margin-left:auto">+ Add Staff</button>
</div>

<div class="admin-content">

  <?= renderFlash() ?>

  <!-- Summary cards -->
  <div class="admin-stats-row">
    <div class="admin-stat-card"><div class="stat-icon green">✅</div><div class="stat-value"><?= $onDuty ?>/<?= count($allStaff) ?></div><div class="stat-label">On Duty Today</div></div>
    <div class="admin-stat-card"><div class="stat-icon orange">✂️</div><div class="stat-value"><?= $deptCounts['grooming'] ?></div><div class="stat-label">Groomers</div></div>
    <div class="admin-stat-card"><div class="stat-icon blue">🦮</div><div class="stat-value"><?= $deptCounts['walking'] ?></div><div class="stat-label">Walkers</div></div>
    <div class="admin-stat-card"><div class="stat-icon purple">🏨</div><div class="stat-value"><?= $deptCounts['hotel'] ?></div><div class="stat-label">Hotel Staff</div></div>
    <div class="admin-stat-card"><div class="stat-icon red">🚗</div><div class="stat-value"><?= $deptCounts['taxi'] ?></div><div class="stat-label">Taxi Drivers</div></div>
  </div>

  <!-- Department tabs -->
  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">
    <?php foreach(['all'=>'All Staff','grooming'=>'Grooming','walking'=>'Walking','hotel'=>'Hotel','taxi'=>'Taxi'] as $k=>$label): ?>
    <a href="?dept=<?= $k ?>" style="padding:6px 14px;border-radius:20px;font-size:12px;font-weight:600;text-decoration:none;border:1.5px solid <?= $filterDept===$k?'#E8742A':'#EDE4DA' ?>;background:<?= $filterDept===$k?'#E8742A':'#fff' ?>;color:<?= $filterDept===$k?'#fff':'#9B8B7E' ?>">
      <?= $label ?> (<?= $deptCounts[$k] ?? 0 ?>)
    </a>
    <?php endforeach; ?>
  </div>

  <!-- Staff table -->
  <div class="admin-card" style="padding:0">
    <div style="padding:14px 20px;border-bottom:1px solid #F5EAE0;display:flex;justify-content:space-between;align-items:center">
      <div class="admin-card-title">Staff Directory</div>
      <span style="font-size:12px;color:#9B8B7E"><?= count($displayed) ?> staff members</span>
    </div>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th>#</th><th>Nama</th><th>Role</th><th>Department</th><th>Status</th><th>Experience</th><th>Rating</th><th>Jobs</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($displayed as $i => $s): ?>
          <tr>
            <td style="color:#9B8B7E;font-size:12px"><?= $i+1 ?></td>
            <td>
              <div style="display:flex;align-items:center;gap:10px">
                <img src="<?= APP_URL ?>/<?= htmlspecialchars($s['photo']??'') ?>"
                     style="width:36px;height:36px;border-radius:50%;object-fit:cover;flex-shrink:0;background:#FFF3E6"
                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex'"
                     alt="<?= htmlspecialchars($s['name']) ?>">
                <div style="width:36px;height:36px;border-radius:50%;background:#E8742A;color:#fff;font-size:13px;font-weight:700;display:none;align-items:center;justify-content:center;flex-shrink:0">
                  <?= strtoupper(substr($s['name'],0,1)) ?>
                </div>
                <div>
                  <div style="font-size:13px;font-weight:700;color:#1A1108"><?= htmlspecialchars($s['name']) ?></div>
                  <div style="font-size:10px;color:#9B8B7E"><?= htmlspecialchars($s['experience']??'') ?></div>
                </div>
              </div>
            </td>
            <td style="font-size:12px"><?= htmlspecialchars($s['role']) ?></td>
            <td><span style="font-size:11px;padding:3px 10px;border-radius:20px;background:#FFF3E6;color:#E8742A;font-weight:600"><?= ucfirst($s['department']??'-') ?></span></td>
            <td>
              <?php $statusLabel = ['available'=>'Available','on_leave'=>'On Leave','busy'=>'Busy'];
                    $statusColor = ['available'=>'#D4EDDA','on_leave'=>'#F8D7DA','busy'=>'#FFF3CD'];
                    $statusTxt   = ['available'=>'#155724','on_leave'=>'#721c24','busy'=>'#856404'];
                    $st = $s['status']??'available';
              ?>
              <span style="font-size:11px;padding:3px 10px;border-radius:20px;background:<?= $statusColor[$st]??'#E2E3E5' ?>;color:<?= $statusTxt[$st]??'#383d41' ?>;font-weight:600">
                <?= $statusLabel[$st] ?? ucfirst($st) ?>
              </span>
            </td>
            <td style="font-size:12px;color:#9B8B7E"><?= htmlspecialchars($s['experience']??'-') ?></td>
            <td style="font-size:13px;color:#F5A623;font-weight:700">★ <?= number_format((float)($s['rating']??0),1) ?></td>
            <td style="font-size:13px;font-weight:600"><?= (int)($s['completed']??0) ?></td>
            <td>
              <div style="display:flex;gap:6px">
                <button onclick="editStaff(<?= htmlspecialchars(json_encode($s)) ?>)" class="admin-btn secondary sm">Edit</button>
                <form method="POST" style="display:inline" onsubmit="return confirm('Hapus staff ini?')">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="staff_id" value="<?= $s['id'] ?>">
                  <button type="submit" class="admin-btn danger sm">Hapus</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Staff Modal -->
<div class="admin-modal-overlay" id="addModal">
  <div class="admin-modal">
    <div class="admin-modal-header">
      <h3>➕ Tambah Staff</h3>
      <button class="admin-modal-close" onclick="document.getElementById('addModal').classList.remove('open')">✕</button>
    </div>
    <form method="POST">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="add">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
        <div class="form-group" style="grid-column:span 2">
          <label class="form-label">Nama Lengkap</label>
          <input type="text" name="name" class="form-control" required placeholder="Nama staff">
        </div>
        <div class="form-group">
          <label class="form-label">Role</label>
          <select name="role" class="form-control" required>
            <option value="Pet Groomer">Pet Groomer</option>
            <option value="Pet Walker">Pet Walker</option>
            <option value="Hotel Attendant">Hotel Attendant</option>
            <option value="Pet Taxi Driver">Pet Taxi Driver</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Department</label>
          <select name="department" class="form-control" required>
            <option value="grooming">Grooming</option>
            <option value="walking">Walking</option>
            <option value="hotel">Hotel</option>
            <option value="taxi">Taxi</option>
          </select>
        </div>
        <div class="form-group" style="grid-column:span 2">
          <label class="form-label">Pengalaman (tahun)</label>
          <input type="number" name="experience" class="form-control" min="0" max="50" required placeholder="5">
        </div>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:8px">
        <button type="button" class="admin-btn secondary" onclick="document.getElementById('addModal').classList.remove('open')">Batal</button>
        <button type="submit" class="admin-btn primary">Tambah Staff</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Staff Modal -->
<div class="admin-modal-overlay" id="editModal">
  <div class="admin-modal">
    <div class="admin-modal-header">
      <h3>✏️ Edit Staff</h3>
      <button class="admin-modal-close" onclick="document.getElementById('editModal').classList.remove('open')">✕</button>
    </div>
    <div id="editModalBody"></div>
  </div>
</div>

<script>
function editStaff(s) {
  document.getElementById('editModalBody').innerHTML =
    '<div style="font-size:13px;padding:8px 0">' +
    '<p><strong>'+s.name+'</strong></p>' +
    '<p style="color:#9B8B7E;margin-top:4px">'+s.role+' — '+s.department+'</p>' +
    '<p style="margin-top:12px;color:#9B8B7E">Edit functionality connects to backend API. Untuk dummy, data bersifat read-only dari config.</p>' +
    '</div>';
  document.getElementById('editModal').classList.add('open');
}
</script>
<?php include __DIR__.'/_foot.php'; ?>