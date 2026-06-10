/**
 * PawCare - admin.js
 * Admin dashboard: analytics, bookings, staff, products, charts
 */

const PawCareAdmin = (() => {
  // ─── DUMMY DATA ────────────────────────────────────────────────────────────
  const dummyData = {
    analytics: {
      totalRevenue: 78700000,
      totalBookings: 342,
      totalCustomers: 1432,
      avgRating: 4.8,
      refunds: 2100000,
      avgDailyIncome: 13988000,
      revenueByService: {
        grooming: { amount: 35200000, bookings: 142, percent: 45 },
        hotel: { amount: 27450000, bookings: 85, percent: 35 },
        walking: { amount: 10780000, bookings: 95, percent: 14 },
        taxi: { amount: 5270000, bookings: 20, percent: 7 },
      },
      weeklyRevenue: [42000000, 56000000, 38000000, 72000000, 65000000, 88000000, 78700000],
      weekLabels: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
      staffUtilization: 85,
      cancellationRate: 4.2,
    },

    groomers: [
      { id: 1, name: 'Natalie Saputra', experience: 12, rating: 5.0, completed: 48, specialty: ['Toy Breeds', 'Scissor Cut', 'Skin Care'], avatar: 'https://randomuser.me/api/portraits/women/1.jpg', status: 'on-duty' },
      { id: 2, name: 'Clarissa Agatha', experience: 10, rating: 5.0, completed: 38, specialty: ['Large Breeds', 'Show Grooming', 'De-Shedding'], avatar: 'https://randomuser.me/api/portraits/women/2.jpg', status: 'on-duty' },
      { id: 3, name: 'Andree Hayden', experience: 8, rating: 4.9, completed: 42, specialty: ['Large Breeds', 'Show Grooming', 'De-Shedding'], avatar: 'https://randomuser.me/api/portraits/men/1.jpg', status: 'off-duty' },
      { id: 4, name: 'Margaretha Lois', experience: 7, rating: 4.9, completed: 38, specialty: ['Toy Breeds', 'Scissor Cut', 'Skin Care'], avatar: 'https://randomuser.me/api/portraits/women/3.jpg', status: 'on-duty' },
      { id: 5, name: 'Patricia Arlene', experience: 7, rating: 4.9, completed: 38, specialty: ['Large Breeds', 'Show Grooming', 'De-Shedding'], avatar: 'https://randomuser.me/api/portraits/women/4.jpg', status: 'on-duty' },
      { id: 6, name: 'Sebastianus Pradipa', experience: 12, rating: 4.8, completed: 38, specialty: ['Toy Breeds', 'Scissor Cut', 'Skin Care'], avatar: 'https://randomuser.me/api/portraits/men/2.jpg', status: 'on-leave' },
    ],

    recentBookings: [
      { id: '#GRM-20240520-001', pet: 'Milo', petImg: 'https://placedog.net/50/50?id=1', customer: 'Stella', service: 'Premium Grooming + Spa', groomer: 'Clarissa', groomerImg: 'https://randomuser.me/api/portraits/women/2.jpg', status: 'in-progress', schedule: '20 May, 09:00', total: 450000 },
      { id: '#GRM-20240520-002', pet: 'Buddy', petImg: 'https://placedog.net/50/50?id=2', customer: 'Robert', service: 'Premium Grooming', groomer: 'Sebastianus', groomerImg: 'https://randomuser.me/api/portraits/men/2.jpg', status: 'completed', schedule: '20 May, 09:30', total: 450000 },
      { id: '#GRM-20240520-003', pet: 'Coco', petImg: 'https://placedog.net/50/50?id=3', customer: 'Jessica', service: 'Basic Grooming', groomer: 'Andree', groomerImg: 'https://randomuser.me/api/portraits/men/1.jpg', status: 'in-progress', schedule: '20 May, 10:00', total: 250000 },
      { id: '#GRM-20240520-004', pet: 'Charlie', petImg: 'https://placedog.net/50/50?id=4', customer: 'Michael', service: 'Full Grooming', groomer: 'Patricia', groomerImg: 'https://randomuser.me/api/portraits/women/4.jpg', status: 'pending', schedule: '20 May, 11:00', total: 350000 },
      { id: '#GRM-20240520-005', pet: 'Mochi', petImg: 'https://placedog.net/50/50?id=5', customer: 'Alice', service: 'Premium Grooming', groomer: 'Natalie', groomerImg: 'https://randomuser.me/api/portraits/women/1.jpg', status: 'completed', schedule: '20 May, 09:30', total: 450000 },
    ],

    groomingQueue: [
      { queue: '01', pet: 'Milo', breed: 'Golden Retriever', service: 'Premium Grooming + Spa', groomer: 'Clarissa Agatha', estTime: '20 min left', startedAt: '10:00 AM', status: 'bathing' },
      { queue: '02', pet: 'Coco', breed: 'Poodle', service: 'Basic Grooming', groomer: 'Margaretha Lois C', estTime: '15 min left', startedAt: '10:15 AM', status: 'drying' },
      { queue: '03', pet: 'Charlie', breed: 'Shih Tzu', service: 'Full Grooming', groomer: 'Natalie Saputra', estTime: '30 min left', startedAt: '10:30 AM', status: 'styling' },
      { queue: '04', pet: 'Buddy', breed: 'Pomeranian', service: 'Basic Grooming', groomer: 'Patricia Arlene B', estTime: '60 min left', startedAt: '10:50 AM', status: 'bathing' },
    ],

    staff: [
      { id: 1, name: 'Sarah Jenkins', role: 'Senior Groomer', dept: 'grooming', status: 'on-duty', currentTask: 'Full Groom - Bella (Golden Ret.)', shiftEnds: '17:00', avatar: 'https://randomuser.me/api/portraits/women/5.jpg' },
      { id: 2, name: 'Marcus Chen', role: 'Pet Taxi Driver', dept: 'taxi', status: 'on-duty', currentTask: 'Pickup - Max (Husky)', nextTask: 'Tomorrow, 08:00', avatar: 'https://randomuser.me/api/portraits/men/5.jpg' },
      { id: 3, name: 'Elena Woods', role: 'Hotel Attendant', dept: 'hotel', status: 'on-duty', currentTask: 'Feeding - Fione B', shiftEnds: '14:30', avatar: 'https://randomuser.me/api/portraits/women/6.jpg' },
      { id: 4, name: 'David Miller', role: 'Lead Walker', dept: 'walking', status: 'on-break', currentTask: 'Group Walk - North Park', returnAt: '13:15', avatar: 'https://randomuser.me/api/portraits/men/6.jpg' },
      { id: 5, name: 'Annie Tan', role: 'Junior Groomer', dept: 'grooming', status: 'on-duty', currentTask: 'De-Shedding - Luna', shiftEnds: '16:00', avatar: 'https://randomuser.me/api/portraits/women/7.jpg' },
      { id: 6, name: 'Budi Santoso', role: 'Pet Taxi Driver', dept: 'taxi', status: 'available', currentTask: null, avatar: 'https://randomuser.me/api/portraits/men/7.jpg' },
    ],

    products: [
      { id: 1, name: 'Royal Canin Medium Adult', category: 'Food', price: 185000, stock: 48, sold: 120, status: 'active', sku: 'RC-MED-4KG' },
      { id: 2, name: 'Pedigree Adult Complete', category: 'Food', price: 75000, stock: 120, sold: 89, status: 'active', sku: 'PED-ADULT-3KG' },
      { id: 3, name: 'Kong Classic Rubber Toy', category: 'Toy', price: 95000, stock: 55, sold: 67, status: 'active', sku: 'KONG-CLS-M' },
      { id: 4, name: 'PawCare Adjustable Harness', category: 'Accessories', price: 185000, stock: 35, sold: 45, status: 'active', sku: 'PC-HRNS-M' },
      { id: 5, name: 'Greenies Dental Treats', category: 'Snack', price: 125000, stock: 4, sold: 88, status: 'low-stock', sku: 'GRN-DNT-340' },
      { id: 6, name: 'Hill\'s Science Diet Puppy', category: 'Food', price: 210000, stock: 0, sold: 34, status: 'out-of-stock', sku: 'HSD-PUP-1.5' },
    ],
  };

  // ─── INIT ─────────────────────────────────────────────────────────────────
  function init() {
    // Check admin auth
    const session = sessionStorage.getItem('pawcare_admin_session');
    if (!session && !window.location.pathname.includes('login')) {
      window.location.href = 'login.php';
      return;
    }

    const page = document.body.dataset.adminPage;

    if (page === 'dashboard' || document.querySelector('.admin-dashboard')) renderDashboard();
    if (page === 'bookings' || document.querySelector('.admin-bookings')) renderBookingsPage();
    if (page === 'staff' || document.querySelector('.admin-staff')) renderStaffPage();
    if (page === 'products' || document.querySelector('.admin-products')) renderProductsPage();
    if (page === 'analytics' || document.querySelector('.admin-analytics')) renderAnalyticsPage();
    if (page === 'income' || document.querySelector('.admin-income')) renderIncomePage();
    if (page === 'grooming' || document.querySelector('.admin-grooming')) renderGroomingAdmin();
    if (page === 'settings' || document.querySelector('.admin-settings')) renderSettingsPage();

    initSidebar();
  }

  // ─── SIDEBAR ──────────────────────────────────────────────────────────────
  function initSidebar() {
    const sidebar = document.getElementById('adminSidebar');
    if (!sidebar) return;

    const currentPath = window.location.pathname;

    const menuItems = [
      { section: 'SERVICE', items: [
        { icon: '✂️', label: 'Grooming', href: 'grooming.php', page: 'grooming', expandable: true,
          sub: [
            { label: 'Overview', href: 'grooming.php?tab=overview' },
            { label: 'Orders', href: 'grooming.php?tab=orders' },
            { label: 'Queue', href: 'grooming.php?tab=queue' },
            { label: 'Performance', href: 'grooming.php?tab=performance' },
          ]},
        { icon: '🏨', label: 'Pet Hotel', href: 'hotel.php', page: 'hotel', expandable: true,
          sub: [
            { label: 'Overview', href: 'hotel.php?tab=overview' },
            { label: 'Reservations', href: 'hotel.php?tab=reservations' },
            { label: 'Room Management', href: 'hotel.php?tab=rooms' },
            { label: 'Check In/Out', href: 'hotel.php?tab=checkinout' },
          ]},
        { icon: '🦮', label: 'Pet Walking', href: 'walking.php', page: 'walking' },
        { icon: '🚗', label: 'Pet Taxi', href: 'taxi.php', page: 'taxi' },
        { icon: '🛍️', label: 'Shop', href: 'shop.php', page: 'shop' },
      ]},
      { section: 'MANAGEMENT', items: [
        { icon: '👥', label: 'Staff Management', href: 'staff.php', page: 'staff' },
      ]},
      { section: 'REPORTS & FINANCE', items: [
        { icon: '📊', label: 'Income Report', href: 'income.php', page: 'income' },
        { icon: '📈', label: 'Reports & Analytics', href: 'analytics.php', page: 'analytics' },
      ]},
      { section: 'SYSTEM', items: [
        { icon: '⚙️', label: 'Settings', href: 'settings.php', page: 'settings' },
      ]},
    ];

    sidebar.innerHTML = `
      <div style="
        width:240px;min-height:100vh;
        background:#fff;border-right:1px solid #f0f0f0;
        padding:24px 0;display:flex;flex-direction:column;
        box-shadow:4px 0 20px rgba(0,0,0,0.04);
        position:fixed;left:0;top:0;bottom:0;z-index:100;overflow-y:auto;
      ">
        <!-- Logo -->
        <div style="padding:0 20px 24px;border-bottom:1px solid #f5f5f5;margin-bottom:16px;">
          <div style="display:flex;align-items:center;gap:10px;">
            <div style="
              width:40px;height:40px;border-radius:14px;
              background:linear-gradient(135deg,#E08000,#C4622D);
              display:flex;align-items:center;justify-content:center;
              font-size:20px;
            ">🐾</div>
            <div>
              <div style="font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;color:#1a1a1a;">PawCare</div>
              <div style="font-family:'Poppins',sans-serif;font-size:11px;color:#888;">Admin Panel</div>
            </div>
          </div>
        </div>

        <!-- Nav -->
        <nav style="flex:1;padding:0 12px;">
          ${menuItems.map(section => `
            <div style="margin-bottom:8px;">
              <div style="
                font-family:'Poppins',sans-serif;font-size:10px;
                font-weight:700;color:#bbb;letter-spacing:1.5px;
                padding:0 8px 6px;text-transform:uppercase;
              ">${section.section}</div>
              ${section.items.map(item => {
                const isActive = currentPath.includes(item.page || item.href);
                return `
                  <a href="${item.href}" style="
                    display:flex;align-items:center;gap:10px;
                    padding:10px 12px;border-radius:14px;
                    text-decoration:none;margin-bottom:2px;
                    background:${isActive ? 'linear-gradient(135deg,rgba(224,128,0,0.12),rgba(196,98,45,0.08))' : 'transparent'};
                    color:${isActive ? '#C4622D' : '#555'};
                    font-family:'Poppins',sans-serif;font-size:13px;font-weight:${isActive ? '600' : '500'};
                    border-left:${isActive ? '3px solid #E08000' : '3px solid transparent'};
                    transition:all 0.2s;
                  "
                  onmouseenter="if(!${isActive})this.style.background='#f8f8f8'"
                  onmouseleave="if(!${isActive})this.style.background='transparent'">
                    <span style="font-size:16px;">${item.icon}</span>
                    <span style="flex:1;">${item.label}</span>
                    ${item.expandable ? '<span style="font-size:12px;opacity:0.5;">›</span>' : ''}
                  </a>`;
              }).join('')}
            </div>`).join('')}
        </nav>

        <!-- Logout -->
        <div style="padding:12px;">
          <button onclick="PawCareAdmin.adminLogout()" style="
            width:100%;padding:12px;border-radius:14px;border:none;
            background:#FFEBEE;color:#E53935;
            font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;cursor:pointer;
            display:flex;align-items:center;justify-content:center;gap:8px;
            transition:all 0.2s;
          "
          onmouseenter="this.style.background='#FFCDD2'"
          onmouseleave="this.style.background='#FFEBEE'">
            🚪 Log Out
          </button>
        </div>
      </div>`;
  }

  // ─── DASHBOARD ────────────────────────────────────────────────────────────
  function renderDashboard() {
    const container = document.getElementById('dashboardContainer');
    if (!container) return;

    const d = dummyData.analytics;

    container.innerHTML = `
      <!-- KPI Cards -->
      <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:20px;margin-bottom:28px;">
        ${[
          { label: 'Total Bookings', value: d.totalBookings, icon: '📅', color: '#E08000', trend: '+18%' },
          { label: 'In Progress', value: 7, icon: '⏳', color: '#FF9800', trend: '' },
          { label: 'Completed Today', value: 9, icon: '✅', color: '#4CAF50', trend: '' },
          { label: 'Total Revenue', value: 'Rp ' + formatNum(d.totalRevenue), icon: '💰', color: '#9C27B0', trend: '+12%' },
        ].map(card => `
          <div style="
            background:#fff;border-radius:20px;padding:20px;
            box-shadow:0 4px 20px rgba(0,0,0,0.06);
            border-left:4px solid ${card.color};
          ">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px;">
              <div style="
                width:42px;height:42px;border-radius:14px;
                background:${card.color}18;
                display:flex;align-items:center;justify-content:center;font-size:20px;
              ">${card.icon}</div>
              ${card.trend ? `<span style="
                background:${card.color}18;color:${card.color};
                font-size:11px;font-weight:700;font-family:'Poppins',sans-serif;
                padding:3px 8px;border-radius:20px;
              ">${card.trend}</span>` : ''}
            </div>
            <div style="font-family:'Poppins',sans-serif;font-size:22px;font-weight:700;color:#1a1a1a;margin-bottom:4px;">
              ${card.value}
            </div>
            <div style="font-family:'Poppins',sans-serif;font-size:12px;color:#888;">${card.label}</div>
          </div>`).join('')}
      </div>

      <!-- Middle Row -->
      <div style="display:grid;grid-template-columns:1fr 380px;gap:20px;margin-bottom:28px;">
        <!-- Revenue Chart -->
        <div style="background:#fff;border-radius:20px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
            <h3 style="font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;margin:0;">
              📊 Income Overview
            </h3>
            <span style="font-family:'Poppins',sans-serif;font-size:24px;font-weight:700;color:#C4622D;">
              Rp ${formatNum(d.totalRevenue)}
            </span>
          </div>
          <canvas id="revenueChart" height="120"></canvas>
        </div>

        <!-- Top Groomers -->
        <div style="background:#fff;border-radius:20px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
          <h3 style="font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;margin:0 0 16px;">
            🏆 Top Groomers
          </h3>
          ${dummyData.groomers.slice(0, 4).map((g, i) => `
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
              <div style="
                width:28px;height:28px;border-radius:10px;
                background:${['#FFD700','#C0C0C0','#CD7F32','#f0f0f0'][i]}22;
                display:flex;align-items:center;justify-content:center;
                font-family:'Poppins',sans-serif;font-size:12px;font-weight:700;
                color:${['#E08000','#888','#C4622D','#ccc'][i]};
              ">${i + 1}</div>
              <img src="${g.avatar}" style="width:36px;height:36px;border-radius:50%;object-fit:cover;"
                onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(g.name)}&background=E08000&color=fff&size=36'">
              <div style="flex:1;min-width:0;">
                <div style="font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;color:#1a1a1a;
                  white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${g.name}</div>
                <div style="font-family:'Poppins',sans-serif;font-size:11px;color:#888;">${g.completed} jobs</div>
              </div>
              <div style="font-family:'Poppins',sans-serif;font-size:12px;color:#E08000;font-weight:600;">
                ★ ${g.rating}
              </div>
            </div>`).join('')}
        </div>
      </div>

      <!-- Recent Bookings -->
      <div style="background:#fff;border-radius:20px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
          <h3 style="font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;margin:0;">
            📋 Recent Bookings
          </h3>
          <a href="bookings.php" style="
            font-family:'Poppins',sans-serif;font-size:13px;
            color:#E08000;text-decoration:none;font-weight:600;
          ">View All Orders →</a>
        </div>
        ${renderBookingsTable(dummyData.recentBookings)}
      </div>`;

    // Draw revenue chart after DOM paint
    setTimeout(() => drawRevenueChart(), 100);
  }

  function renderBookingsTable(bookings) {
    const statusConfig = {
      'in-progress': { label: 'In Progress', color: '#FF9800', bg: '#FFF3E0' },
      'completed': { label: 'Completed', color: '#4CAF50', bg: '#E8F5E9' },
      'pending': { label: 'Pending', color: '#2196F3', bg: '#E3F2FD' },
      'cancelled': { label: 'Cancelled', color: '#F44336', bg: '#FFEBEE' },
    };

    return `
      <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-family:'Poppins',sans-serif;">
          <thead>
            <tr style="border-bottom:2px solid #f5f5f5;">
              ${['Order ID','Pet','Customer','Service','Groomer','Status','Schedule','Total'].map(h => `
                <th style="text-align:left;padding:10px 12px;font-size:12px;color:#888;font-weight:600;white-space:nowrap;">
                  ${h}
                </th>`).join('')}
            </tr>
          </thead>
          <tbody>
            ${bookings.map(b => {
              const s = statusConfig[b.status] || statusConfig.pending;
              return `
                <tr style="border-bottom:1px solid #f9f9f9;transition:background 0.15s;"
                  onmouseenter="this.style.background='#fafafa'"
                  onmouseleave="this.style.background='transparent'">
                  <td style="padding:12px;font-size:13px;font-weight:600;color:#C4622D;">${b.id}</td>
                  <td style="padding:12px;">
                    <div style="display:flex;align-items:center;gap:8px;">
                      <img src="${b.petImg}" style="width:28px;height:28px;border-radius:10px;object-fit:cover;"
                        onerror="this.style.display='none'">
                      <span style="font-size:13px;font-weight:500;">${b.pet}</span>
                    </div>
                  </td>
                  <td style="padding:12px;font-size:13px;">${b.customer}</td>
                  <td style="padding:12px;font-size:13px;color:#555;">${b.service}</td>
                  <td style="padding:12px;">
                    <div style="display:flex;align-items:center;gap:6px;">
                      <img src="${b.groomerImg}" style="width:24px;height:24px;border-radius:50%;object-fit:cover;"
                        onerror="this.style.display='none'">
                      <span style="font-size:13px;">${b.groomer}</span>
                    </div>
                  </td>
                  <td style="padding:12px;">
                    <span style="
                      background:${s.bg};color:${s.color};
                      font-size:11px;font-weight:600;padding:4px 10px;border-radius:20px;
                    ">● ${s.label}</span>
                  </td>
                  <td style="padding:12px;font-size:13px;color:#555;white-space:nowrap;">${b.schedule}</td>
                  <td style="padding:12px;font-size:13px;font-weight:600;color:#1a1a1a;">Rp ${formatNum(b.total)}</td>
                </tr>`;
            }).join('')}
          </tbody>
        </table>
      </div>`;
  }

  // ─── GROOMING ADMIN ───────────────────────────────────────────────────────
  function renderGroomingAdmin() {
    const container = document.getElementById('groomingContainer');
    if (!container) return;

    const tabParam = new URLSearchParams(window.location.search).get('tab') || 'overview';

    container.innerHTML = `
      <!-- Tab Nav -->
      <div style="display:flex;gap:4px;background:#f5f5f5;border-radius:16px;padding:4px;margin-bottom:28px;width:fit-content;">
        ${['overview','orders','queue','performance'].map(tab => `
          <button onclick="PawCareAdmin.switchGroomingTab('${tab}')"
            id="gtab_${tab}"
            style="
              padding:10px 20px;border-radius:12px;border:none;cursor:pointer;
              font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;
              background:${tab === tabParam ? '#fff' : 'transparent'};
              color:${tab === tabParam ? '#C4622D' : '#888'};
              box-shadow:${tab === tabParam ? '0 2px 8px rgba(0,0,0,0.1)' : 'none'};
              transition:all 0.2s;text-transform:capitalize;
            ">${tab.charAt(0).toUpperCase() + tab.slice(1).replace('performance','Groomer Performance')}</button>`).join('')}
      </div>

      <div id="groomingTabContent">
        ${tabParam === 'overview' ? renderGroomingOverview() :
          tabParam === 'orders' ? renderGroomingOrders() :
          tabParam === 'queue' ? renderGroomingQueue() :
          renderGroomingPerformance()}
      </div>`;
  }

  function renderGroomingOverview() {
    const d = dummyData.analytics;
    return `
      <!-- Stats Row -->
      <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px;">
        ${[
          { label: 'Total Orders', value: 18, icon: '📋', color: '#E08000' },
          { label: 'In Progress', value: 7, icon: '⏳', color: '#FF9800' },
          { label: 'Completed', value: 9, icon: '✅', color: '#4CAF50' },
          { label: 'Cancelled', value: 2, icon: '❌', color: '#E53935' },
        ].map(s => `
          <div style="background:#fff;border-radius:18px;padding:18px;box-shadow:0 4px 16px rgba(0,0,0,0.05);border-top:3px solid ${s.color};">
            <div style="font-size:28px;margin-bottom:8px;">${s.icon}</div>
            <div style="font-family:'Poppins',sans-serif;font-size:24px;font-weight:700;color:#1a1a1a;">${s.value}</div>
            <div style="font-family:'Poppins',sans-serif;font-size:12px;color:#888;">${s.label}</div>
          </div>`).join('')}
      </div>

      <!-- Grooming Queue Preview -->
      <div style="background:#fff;border-radius:20px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
        <h3 style="font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;margin:0 0 16px;">
          📋 Grooming Queue (Today)
        </h3>
        ${renderQueueTable(dummyData.groomingQueue.slice(0, 3))}
        <a href="grooming.php?tab=queue" style="
          display:inline-block;margin-top:16px;
          font-family:'Poppins',sans-serif;font-size:13px;
          color:#E08000;text-decoration:none;font-weight:600;
        ">View Full Queue →</a>
      </div>`;
  }

  function renderGroomingOrders() {
    return `
      <div style="background:#fff;border-radius:20px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
          <h3 style="font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;margin:0;">Recent Orders</h3>
          <button style="
            padding:10px 20px;border-radius:12px;border:none;
            background:linear-gradient(135deg,#E08000,#C4622D);
            color:#fff;font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;cursor:pointer;
          ">+ New Booking</button>
        </div>
        ${renderBookingsTable(dummyData.recentBookings)}
      </div>`;
  }

  function renderGroomingQueue() {
    return `
      <!-- Queue Stats -->
      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px;">
        ${[
          { label: 'Waiting', value: 5, icon: '⏳', color: '#FF9800' },
          { label: 'In Process', value: 7, icon: '✂️', color: '#E08000' },
          { label: 'Finished', value: 12, icon: '✅', color: '#4CAF50' },
        ].map(s => `
          <div style="background:#fff;border-radius:18px;padding:20px;box-shadow:0 4px 16px rgba(0,0,0,0.05);text-align:center;border-bottom:3px solid ${s.color};">
            <div style="font-size:32px;margin-bottom:8px;">${s.icon}</div>
            <div style="font-family:'Poppins',sans-serif;font-size:28px;font-weight:700;color:#1a1a1a;">${s.value}</div>
            <div style="font-family:'Poppins',sans-serif;font-size:13px;color:#888;">${s.label}</div>
          </div>`).join('')}
      </div>

      <div style="background:#fff;border-radius:20px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
        <h3 style="font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;margin:0 0 20px;">Current Queue</h3>
        ${renderQueueTable(dummyData.groomingQueue)}
      </div>`;
  }

  function renderQueueTable(queue) {
    const statusColors = {
      bathing: { color: '#2196F3', bg: '#E3F2FD' },
      drying: { color: '#FF9800', bg: '#FFF3E0' },
      styling: { color: '#9C27B0', bg: '#F3E5F5' },
      finished: { color: '#4CAF50', bg: '#E8F5E9' },
    };

    return `
      <table style="width:100%;border-collapse:collapse;font-family:'Poppins',sans-serif;">
        <thead>
          <tr style="border-bottom:2px solid #f5f5f5;">
            ${['Queue','Pet','Service','Groomer','Est. Time','Status','Actions'].map(h => `
              <th style="text-align:left;padding:10px 12px;font-size:12px;color:#888;font-weight:600;">${h}</th>`).join('')}
          </tr>
        </thead>
        <tbody>
          ${queue.map(q => {
            const s = statusColors[q.status] || statusColors.bathing;
            return `
              <tr style="border-bottom:1px solid #f9f9f9;">
                <td style="padding:12px;font-weight:700;color:#C4622D;font-size:14px;">${q.queue}</td>
                <td style="padding:12px;">
                  <div style="font-size:13px;font-weight:600;">${q.pet}</div>
                  <div style="font-size:11px;color:#888;">${q.breed}</div>
                </td>
                <td style="padding:12px;font-size:13px;color:#555;">${q.service}</td>
                <td style="padding:12px;font-size:13px;">${q.groomer}</td>
                <td style="padding:12px;">
                  <div style="font-size:13px;font-weight:600;color:#E08000;">${q.estTime}</div>
                  <div style="font-size:11px;color:#888;">Started ${q.startedAt}</div>
                </td>
                <td style="padding:12px;">
                  <span style="background:${s.bg};color:${s.color};font-size:11px;font-weight:700;padding:4px 10px;border-radius:20px;">
                    ● ${q.status.charAt(0).toUpperCase() + q.status.slice(1)}
                  </span>
                </td>
                <td style="padding:12px;">
                  <button onclick="PawCareAdmin.updateQueueStatus('${q.queue}')" style="
                    padding:6px 12px;border-radius:10px;border:none;
                    background:linear-gradient(135deg,#E08000,#C4622D);
                    color:#fff;font-family:'Poppins',sans-serif;font-size:12px;font-weight:600;cursor:pointer;
                  ">Update</button>
                </td>
              </tr>`;
          }).join('')}
        </tbody>
      </table>`;
  }

  function renderGroomingPerformance() {
    return `
      <div style="background:#fff;border-radius:20px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
        <h3 style="font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;margin:0 0 20px;">🏆 Top Groomers</h3>
        <table style="width:100%;border-collapse:collapse;font-family:'Poppins',sans-serif;">
          <thead>
            <tr style="border-bottom:2px solid #f5f5f5;">
              ${['Rank','Groomer','Completed','Rating'].map(h => `
                <th style="text-align:left;padding:10px 12px;font-size:12px;color:#888;font-weight:600;">${h}</th>`).join('')}
            </tr>
          </thead>
          <tbody>
            ${dummyData.groomers.map((g, i) => `
              <tr style="border-bottom:1px solid #f9f9f9;">
                <td style="padding:12px;font-weight:700;color:#C4622D;font-size:16px;">${i + 1}</td>
                <td style="padding:12px;">
                  <div style="display:flex;align-items:center;gap:10px;">
                    <img src="${g.avatar}" style="width:36px;height:36px;border-radius:50%;object-fit:cover;"
                      onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(g.name)}&background=E08000&color=fff&size=36'">
                    <div>
                      <div style="font-size:14px;font-weight:600;">${g.name}</div>
                      <div style="font-size:11px;color:#888;">${g.experience} Years Experience</div>
                    </div>
                  </div>
                </td>
                <td style="padding:12px;font-size:14px;">${g.completed} jobs</td>
                <td style="padding:12px;font-size:14px;color:#E08000;font-weight:600;">★ ${g.rating}</td>
              </tr>`).join('')}
          </tbody>
        </table>
      </div>`;
  }

  function switchGroomingTab(tab) {
    window.history.pushState({}, '', `?tab=${tab}`);
    // Re-render
    const content = document.getElementById('groomingTabContent');
    if (!content) return;

    content.innerHTML = tab === 'overview' ? renderGroomingOverview() :
      tab === 'orders' ? renderGroomingOrders() :
      tab === 'queue' ? renderGroomingQueue() :
      renderGroomingPerformance();

    // Update tab styles
    ['overview','orders','queue','performance'].forEach(t => {
      const btn = document.getElementById(`gtab_${t}`);
      if (btn) {
        btn.style.background = t === tab ? '#fff' : 'transparent';
        btn.style.color = t === tab ? '#C4622D' : '#888';
        btn.style.boxShadow = t === tab ? '0 2px 8px rgba(0,0,0,0.1)' : 'none';
      }
    });
  }

  // ─── STAFF MANAGEMENT ─────────────────────────────────────────────────────
  function renderStaffPage() {
    const container = document.getElementById('staffContainer');
    if (!container) return;

    const deptFilter = container.dataset.dept || 'all';
    const filtered = deptFilter === 'all'
      ? dummyData.staff
      : dummyData.staff.filter(s => s.dept === deptFilter);

    container.innerHTML = `
      <!-- Stats -->
      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-bottom:24px;">
        <div style="background:#fff;border-radius:20px;padding:20px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
          <div style="font-family:'Poppins',sans-serif;">
            <div style="font-size:32px;font-weight:700;color:#1a1a1a;">
              ${dummyData.staff.filter(s=>s.status==='on-duty').length}/${dummyData.staff.length}
            </div>
            <div style="font-size:13px;color:#888;">On Duty Today</div>
            <div style="font-size:11px;color:#888;margin-top:4px;">Across all departments</div>
          </div>
        </div>
        <div style="background:#fff;border-radius:20px;padding:20px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
          <div style="font-family:'Poppins',sans-serif;">
            <div style="font-size:32px;font-weight:700;color:#1a1a1a;">3</div>
            <div style="font-size:13px;color:#888;">Open Shifts</div>
            <div style="font-size:11px;color:#E08000;margin-top:4px;">2 Grooming · 1 Taxi</div>
          </div>
        </div>
        <div style="background:#fff;border-radius:20px;padding:20px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
          <div style="font-family:'Poppins',sans-serif;">
            <div style="font-size:32px;font-weight:700;color:#1a1a1a;">85%</div>
            <div style="font-size:13px;color:#888;">Staff Utilization</div>
          </div>
        </div>
      </div>

      <!-- Dept Filter + Add Staff -->
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          ${['all','grooming','hotel','walking','taxi'].map(dept => `
            <button onclick="PawCareAdmin.filterStaff('${dept}')" style="
              padding:8px 16px;border-radius:12px;border:none;cursor:pointer;
              font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;
              background:${dept === deptFilter ? 'linear-gradient(135deg,#E08000,#C4622D)' : '#fff'};
              color:${dept === deptFilter ? '#fff' : '#555'};
              box-shadow:0 2px 8px rgba(0,0,0,0.06);
              text-transform:capitalize;
            ">${dept === 'all' ? 'All Staff' : dept.charAt(0).toUpperCase() + dept.slice(1)}</button>`).join('')}
        </div>
        <button onclick="PawCareAdmin.showAddStaffModal()" style="
          padding:10px 20px;border-radius:14px;border:none;
          background:linear-gradient(135deg,#E08000,#C4622D);
          color:#fff;font-family:'Poppins',sans-serif;font-size:14px;font-weight:600;cursor:pointer;
          box-shadow:0 4px 16px rgba(196,98,45,0.35);
        ">👥 Add Staff</button>
      </div>

      <!-- Staff Cards -->
      <div style="display:grid;gap:16px;">
        ${filtered.map(staff => renderStaffCard(staff)).join('')}
      </div>
      <p style="font-family:'Poppins',sans-serif;font-size:13px;color:#888;text-align:center;margin-top:16px;">
        Showing 1 to ${filtered.length} of ${dummyData.staff.length} staff members
      </p>

      <div id="staffModal"></div>`;
  }

  function renderStaffCard(staff) {
    const statusConfig = {
      'on-duty': { label: 'On Duty', color: '#4CAF50', bg: '#E8F5E9' },
      'on-break': { label: 'On Break', color: '#FF9800', bg: '#FFF3E0' },
      'available': { label: 'Available', color: '#2196F3', bg: '#E3F2FD' },
      'off-duty': { label: 'Off Duty', color: '#888', bg: '#f5f5f5' },
    };
    const s = statusConfig[staff.status] || statusConfig['off-duty'];
    const deptIcon = { grooming: '✂️', hotel: '🏨', walking: '🦮', taxi: '🚗' }[staff.dept] || '👤';

    return `
      <div style="
        background:#fff;border-radius:20px;padding:20px;
        box-shadow:0 4px 20px rgba(0,0,0,0.06);
        display:flex;align-items:center;gap:16px;flex-wrap:wrap;
      ">
        <div style="position:relative;flex-shrink:0;">
          <img src="${staff.avatar}" style="width:54px;height:54px;border-radius:50%;object-fit:cover;"
            onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(staff.name)}&background=E08000&color=fff&size=54'">
          <div style="
            position:absolute;bottom:2px;right:2px;
            width:14px;height:14px;border-radius:50%;
            background:${s.color};border:2px solid #fff;
          "></div>
        </div>
        <div style="flex:1;min-width:200px;">
          <div style="font-family:'Poppins',sans-serif;font-size:15px;font-weight:700;color:#1a1a1a;">
            ${staff.name}
          </div>
          <div style="font-family:'Poppins',sans-serif;font-size:12px;color:#888;margin-bottom:4px;">
            ${deptIcon} ${staff.role} · ${staff.dept.charAt(0).toUpperCase() + staff.dept.slice(1)}
          </div>
          <span style="
            background:${s.bg};color:${s.color};
            font-size:11px;font-weight:600;padding:3px 10px;border-radius:20px;
            font-family:'Poppins',sans-serif;
          ">● ${s.label}</span>
        </div>
        <div style="flex:1;min-width:200px;font-family:'Poppins',sans-serif;">
          ${staff.currentTask ? `
            <div style="font-size:12px;color:#888;margin-bottom:2px;">Current Task</div>
            <div style="font-size:13px;font-weight:600;color:#1a1a1a;">${staff.currentTask}</div>` : ''}
          ${staff.shiftEnds ? `<div style="font-size:12px;color:#888;margin-top:4px;">Shift Ends: <strong>${staff.shiftEnds}</strong></div>` : ''}
          ${staff.nextTask ? `<div style="font-size:12px;color:#888;margin-top:4px;">Next: <strong>${staff.nextTask}</strong></div>` : ''}
          ${staff.returnAt ? `<div style="font-size:12px;color:#888;margin-top:4px;">Returns At: <strong>${staff.returnAt}</strong></div>` : ''}
        </div>
        <div style="display:flex;gap:8px;flex-shrink:0;">
          <button onclick="PawCareAdmin.editStaff(${staff.id})" style="
            padding:8px 14px;border-radius:12px;border:2px solid #e0e0e0;
            background:#fff;color:#555;cursor:pointer;
            font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;
          ">✏️ Edit</button>
          <button onclick="PawCareAdmin.deleteStaff(${staff.id})" style="
            padding:8px 14px;border-radius:12px;border:none;
            background:#FFEBEE;color:#E53935;cursor:pointer;
            font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;
          ">🗑</button>
        </div>
      </div>`;
  }

  function filterStaff(dept) {
    const container = document.getElementById('staffContainer');
    if (container) {
      container.dataset.dept = dept;
      renderStaffPage();
    }
  }

  function showAddStaffModal() {
    const modal = document.getElementById('staffModal');
    if (!modal) return;

    modal.innerHTML = `
      <div style="position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.5);backdrop-filter:blur(4px);
        display:flex;align-items:center;justify-content:center;padding:20px;">
        <div style="background:#fff;border-radius:24px;padding:28px;width:100%;max-width:480px;
          box-shadow:0 20px 60px rgba(0,0,0,0.2);">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
            <h3 style="font-family:'Poppins',sans-serif;font-size:18px;font-weight:700;margin:0;">👥 Add New Staff</h3>
            <button onclick="document.getElementById('staffModal').innerHTML=''" style="
              background:none;border:none;font-size:24px;cursor:pointer;color:#888;">×</button>
          </div>
          ${[
            { label: 'Full Name', id: 'staff_name', type: 'text' },
            { label: 'Role', id: 'staff_role', type: 'text', placeholder: 'e.g. Senior Groomer' },
          ].map(f => `
            <div style="margin-bottom:16px;">
              <label style="font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;color:#555;display:block;margin-bottom:6px;">${f.label}</label>
              <input type="${f.type}" id="${f.id}" placeholder="${f.placeholder || f.label}" style="
                width:100%;padding:12px 16px;border:2px solid #f0f0f0;border-radius:12px;
                font-family:'Poppins',sans-serif;font-size:14px;outline:none;box-sizing:border-box;
              " onfocus="this.style.borderColor='#E08000'" onblur="this.style.borderColor='#f0f0f0'">
            </div>`).join('')}
          <div style="margin-bottom:20px;">
            <label style="font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;color:#555;display:block;margin-bottom:6px;">Department</label>
            <select id="staff_dept" style="
              width:100%;padding:12px 16px;border:2px solid #f0f0f0;border-radius:12px;
              font-family:'Poppins',sans-serif;font-size:14px;outline:none;
            " onfocus="this.style.borderColor='#E08000'" onblur="this.style.borderColor='#f0f0f0'">
              <option value="grooming">Grooming</option>
              <option value="hotel">Hotel</option>
              <option value="walking">Walking</option>
              <option value="taxi">Taxi</option>
            </select>
          </div>
          <div style="display:flex;gap:12px;">
            <button onclick="document.getElementById('staffModal').innerHTML=''" style="
              flex:1;padding:14px;border-radius:14px;border:2px solid #e0e0e0;
              background:#fff;color:#555;cursor:pointer;
              font-family:'Poppins',sans-serif;font-size:15px;font-weight:600;
            ">Cancel</button>
            <button onclick="PawCareAdmin.saveNewStaff()" style="
              flex:2;padding:14px;border-radius:14px;border:none;
              background:linear-gradient(135deg,#E08000,#C4622D);
              color:#fff;cursor:pointer;
              font-family:'Poppins',sans-serif;font-size:15px;font-weight:600;
              box-shadow:0 4px 16px rgba(196,98,45,0.35);
            ">Add Staff</button>
          </div>
        </div>
      </div>`;
  }

  function saveNewStaff() {
    const name = document.getElementById('staff_name')?.value?.trim();
    const role = document.getElementById('staff_role')?.value?.trim();
    const dept = document.getElementById('staff_dept')?.value;
    if (!name || !role) { showAdminToast('Please fill all fields', 'error'); return; }

    dummyData.staff.push({
      id: Date.now(), name, role, dept, status: 'available',
      currentTask: null,
      avatar: `https://ui-avatars.com/api/?name=${encodeURIComponent(name)}&background=E08000&color=fff&size=54`,
    });

    document.getElementById('staffModal').innerHTML = '';
    renderStaffPage();
    showAdminToast('Staff added successfully! ✅');
  }

  function editStaff(id) { showAdminToast('Edit form coming soon!', 'info'); }

  function deleteStaff(id) {
    if (!confirm('Delete this staff member?')) return;
    const idx = dummyData.staff.findIndex(s => s.id === id);
    if (idx !== -1) dummyData.staff.splice(idx, 1);
    renderStaffPage();
    showAdminToast('Staff deleted');
  }

  // ─── PRODUCTS ─────────────────────────────────────────────────────────────
  function renderProductsPage() {
    const container = document.getElementById('productsContainer');
    if (!container) return;

    container.innerHTML = `
      <!-- Stats -->
      <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px;">
        ${[
          { label: 'Total Products', value: '1,248', icon: '📦', color: '#E08000' },
          { label: 'Low Stock', value: 24, icon: '⚠️', color: '#FF9800' },
          { label: 'Out of Stock', value: 12, icon: '❌', color: '#E53935' },
          { label: 'Total Revenue', value: 'Rp 12.4k', icon: '💰', color: '#4CAF50' },
        ].map(s => `
          <div style="background:#fff;border-radius:18px;padding:18px;box-shadow:0 4px 16px rgba(0,0,0,0.05);border-top:3px solid ${s.color};">
            <div style="font-size:24px;margin-bottom:8px;">${s.icon}</div>
            <div style="font-family:'Poppins',sans-serif;font-size:22px;font-weight:700;color:#1a1a1a;">${s.value}</div>
            <div style="font-family:'Poppins',sans-serif;font-size:12px;color:#888;">${s.label}</div>
          </div>`).join('')}
      </div>

      <!-- Products Table -->
      <div style="background:#fff;border-radius:20px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
          <h3 style="font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;margin:0;">Product Catalog</h3>
          <button onclick="PawCareAdmin.showAddProductForm()" style="
            padding:10px 20px;border-radius:14px;border:none;
            background:linear-gradient(135deg,#E08000,#C4622D);
            color:#fff;font-family:'Poppins',sans-serif;font-size:14px;font-weight:600;cursor:pointer;
          ">+ Add New Product</button>
        </div>
        <div style="overflow-x:auto;">
          <table style="width:100%;border-collapse:collapse;font-family:'Poppins',sans-serif;">
            <thead>
              <tr style="border-bottom:2px solid #f5f5f5;">
                ${['Product','Category','Price','Stock','Status','Actions'].map(h => `
                  <th style="text-align:left;padding:10px 12px;font-size:12px;color:#888;font-weight:600;">${h}</th>`).join('')}
              </tr>
            </thead>
            <tbody>
              ${dummyData.products.map(p => {
                const statusConf = {
                  'active': { label: 'Active', color: '#4CAF50', bg: '#E8F5E9' },
                  'low-stock': { label: 'Low Stock', color: '#FF9800', bg: '#FFF3E0' },
                  'out-of-stock': { label: 'Out of Stock', color: '#E53935', bg: '#FFEBEE' },
                };
                const sc = statusConf[p.status] || statusConf.active;
                return `
                  <tr style="border-bottom:1px solid #f9f9f9;">
                    <td style="padding:12px;">
                      <div style="font-size:14px;font-weight:600;">${p.name}</div>
                      <div style="font-size:11px;color:#888;">${p.sku}</div>
                    </td>
                    <td style="padding:12px;font-size:13px;color:#555;">${p.category}</td>
                    <td style="padding:12px;font-size:13px;font-weight:600;">Rp ${formatNum(p.price)}</td>
                    <td style="padding:12px;">
                      <div style="display:flex;align-items:center;gap:6px;">
                        <div style="
                          width:60px;height:6px;border-radius:10px;background:#f0f0f0;overflow:hidden;
                        ">
                          <div style="
                            height:100%;border-radius:10px;
                            width:${Math.min(100, (p.stock/50)*100)}%;
                            background:${p.stock === 0 ? '#E53935' : p.stock < 10 ? '#FF9800' : '#4CAF50'};
                          "></div>
                        </div>
                        <span style="font-size:13px;">${p.stock}</span>
                      </div>
                    </td>
                    <td style="padding:12px;">
                      <span style="background:${sc.bg};color:${sc.color};font-size:11px;font-weight:600;padding:4px 10px;border-radius:20px;">
                        ${sc.label}
                      </span>
                    </td>
                    <td style="padding:12px;">
                      <div style="display:flex;gap:6px;">
                        <button style="
                          padding:6px 12px;border-radius:10px;border:1px solid #e0e0e0;
                          background:#fff;color:#555;cursor:pointer;font-size:12px;
                        ">✏️ Edit</button>
                        <button style="
                          padding:6px 10px;border-radius:10px;border:none;
                          background:#FFEBEE;color:#E53935;cursor:pointer;font-size:12px;
                        ">🗑</button>
                      </div>
                    </td>
                  </tr>`;
              }).join('')}
            </tbody>
          </table>
        </div>
      </div>
      <div id="productModal"></div>`;
  }

  function showAddProductForm() { showAdminToast('Product form coming soon!', 'info'); }

  // ─── ANALYTICS ────────────────────────────────────────────────────────────
  function renderAnalyticsPage() {
    const container = document.getElementById('analyticsContainer');
    if (!container) return;

    const d = dummyData.analytics;
    container.innerHTML = `
      <!-- KPIs -->
      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-bottom:28px;">
        ${[
          { label: 'Total Customers', value: d.totalCustomers.toLocaleString(), icon: '👥', color: '#E08000' },
          { label: 'Avg Rating', value: d.avgRating + ' ★', icon: '⭐', color: '#FF9800', sub: `Based on ${d.totalBookings} reviews` },
          { label: 'Service Revenue', value: 'Rp ' + formatNum(d.totalRevenue), icon: '💰', color: '#4CAF50' },
        ].map(k => `
          <div style="background:#fff;border-radius:20px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
            <div style="font-size:32px;margin-bottom:12px;">${k.icon}</div>
            <div style="font-family:'Poppins',sans-serif;font-size:28px;font-weight:700;color:#1a1a1a;margin-bottom:4px;">${k.value}</div>
            <div style="font-family:'Poppins',sans-serif;font-size:13px;color:#888;">${k.label}</div>
            ${k.sub ? `<div style="font-family:'Poppins',sans-serif;font-size:11px;color:#bbb;margin-top:2px;">${k.sub}</div>` : ''}
          </div>`).join('')}
      </div>

      <div style="display:grid;grid-template-columns:1fr 320px;gap:20px;">
        <!-- Service Popularity -->
        <div style="background:#fff;border-radius:20px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
            <h3 style="font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;margin:0;">📊 Service Popularity</h3>
            <button style="
              padding:6px 12px;border-radius:10px;border:1px solid #e0e0e0;
              background:#fff;font-family:'Poppins',sans-serif;font-size:12px;cursor:pointer;color:#555;
            ">⋮</button>
          </div>
          ${[
            { label: 'Grooming', percent: 45, color: '#E08000' },
            { label: 'Pet Walking', percent: 25, color: '#4CAF50' },
            { label: 'Pet Taxi', percent: 10, color: '#2196F3' },
            { label: 'Pet Hotel', percent: 10, color: '#9C27B0' },
            { label: 'Pet Shop', percent: 10, color: '#FF9800' },
          ].map(s => `
            <div style="margin-bottom:16px;">
              <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;font-family:'Poppins',sans-serif;">
                <span style="font-size:14px;font-weight:500;color:#1a1a1a;">${s.label}</span>
                <span style="font-size:14px;font-weight:700;color:${s.color};">${s.percent}%</span>
              </div>
              <div style="height:8px;border-radius:10px;background:#f0f0f0;overflow:hidden;">
                <div style="
                  height:100%;border-radius:10px;background:${s.color};
                  width:${s.percent}%;transition:width 1s ease;
                "></div>
              </div>
            </div>`).join('')}
        </div>

        <!-- Efficiency Summary -->
        <div style="display:flex;flex-direction:column;gap:16px;">
          <div style="background:#fff;border-radius:20px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
            <h4 style="font-family:'Poppins',sans-serif;font-size:15px;font-weight:700;margin:0 0 16px;">⚡ Efficiency Summary</h4>
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">
              <div style="font-size:28px;">👥</div>
              <div>
                <div style="font-family:'Poppins',sans-serif;font-size:28px;font-weight:700;color:#1a1a1a;">85%</div>
                <div style="font-family:'Poppins',sans-serif;font-size:12px;color:#888;">Staff Utilization</div>
                <div style="font-family:'Poppins',sans-serif;font-size:11px;color:#4CAF50;">Efficiently managing current booking loads.</div>
              </div>
            </div>
          </div>
          <div style="background:#fff;border-radius:20px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
            <div style="display:flex;align-items:center;gap:12px;">
              <div style="font-size:28px;">📉</div>
              <div>
                <div style="font-family:'Poppins',sans-serif;font-size:28px;font-weight:700;color:#1a1a1a;">4.2%</div>
                <div style="font-family:'Poppins',sans-serif;font-size:12px;color:#888;">Cancellation Rate</div>
                <div style="font-family:'Poppins',sans-serif;font-size:11px;color:#4CAF50;">Cancellations are down 1.5% compared to previous quarter.</div>
              </div>
            </div>
          </div>
        </div>
      </div>`;
  }

  // ─── INCOME REPORT ────────────────────────────────────────────────────────
  function renderIncomePage() {
    const container = document.getElementById('incomeContainer');
    if (!container) return;

    const d = dummyData.analytics;
    container.innerHTML = `
      <!-- KPIs -->
      <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:20px;margin-bottom:28px;">
        ${[
          { label: 'Total Income', value: 'Rp. ' + formatNum(d.totalRevenue), icon: '💰', trend: '+v132%', color: '#E08000' },
          { label: 'Avg Daily Income', value: 'RP. ' + formatNum(d.avgDailyIncome), icon: '📅', color: '#4CAF50' },
          { label: 'Transactions', value: d.totalBookings, icon: '📋', color: '#2196F3' },
          { label: 'Refunds', value: 'Rp. ' + formatNum(d.refunds), icon: '↩️', color: '#E53935' },
        ].map(k => `
          <div style="background:#fff;border-radius:20px;padding:20px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
            <div style="font-size:28px;margin-bottom:10px;">${k.icon}</div>
            <div style="font-family:'Poppins',sans-serif;font-size:20px;font-weight:700;color:#1a1a1a;margin-bottom:4px;">${k.value}</div>
            <div style="font-family:'Poppins',sans-serif;font-size:12px;color:#888;">${k.label}</div>
            ${k.trend ? `<div style="font-family:'Poppins',sans-serif;font-size:11px;color:#4CAF50;margin-top:4px;">${k.trend}</div>` : ''}
          </div>`).join('')}
      </div>

      <!-- Revenue Trend -->
      <div style="background:#fff;border-radius:20px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,0.06);margin-bottom:24px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
          <h3 style="font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;margin:0;">📈 Revenue Trend</h3>
          <button style="
            padding:6px 12px;border-radius:10px;border:1px solid #e0e0e0;
            background:#fff;font-family:'Poppins',sans-serif;font-size:12px;cursor:pointer;
          ">⋮</button>
        </div>
        <canvas id="incomeChart" height="100"></canvas>
      </div>

      <!-- Service Breakdown -->
      <div style="background:#fff;border-radius:20px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
        <h3 style="font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;margin:0 0 20px;">Service Performance Breakdown</h3>
        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:16px;">
          ${Object.entries(d.revenueByService).map(([key, val]) => {
            const icons = { grooming: '✂️', hotel: '🏨', walking: '🦮', taxi: '🚗' };
            const colors = { grooming: '#E08000', hotel: '#9C27B0', walking: '#4CAF50', taxi: '#2196F3' };
            return `
              <div style="
                background:#f8f6f0;border-radius:16px;padding:16px;
                border-left:4px solid ${colors[key]};
              ">
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;font-family:'Poppins',sans-serif;">
                  <span style="font-size:20px;">${icons[key]}</span>
                  <span style="font-size:15px;font-weight:700;text-transform:capitalize;">${key}</span>
                  <span style="margin-left:auto;font-size:11px;color:#4CAF50;font-weight:600;">+${val.percent}% rev</span>
                </div>
                <div style="font-family:'Poppins',sans-serif;font-size:18px;font-weight:700;color:#C4622D;margin-bottom:6px;">
                  Rp ${formatNum(val.amount)}
                </div>
                <div style="font-family:'Poppins',sans-serif;font-size:12px;color:#888;">${val.bookings} bookings</div>
              </div>`;
          }).join('')}
        </div>
      </div>`;

    setTimeout(() => drawIncomeChart(), 100);
  }

  // ─── SETTINGS ─────────────────────────────────────────────────────────────
  function renderSettingsPage() {
    const container = document.getElementById('settingsContainer');
    if (!container) return;

    container.innerHTML = `
      <div style="display:grid;grid-template-columns:200px 1fr;gap:24px;">
        <!-- Sidebar Nav -->
        <div>
          ${['Account', 'Business', 'Notifications', 'Security'].map((tab, i) => `
            <button onclick="PawCareAdmin.switchSettingsTab('${tab.toLowerCase()}')" style="
              display:block;width:100%;padding:12px 16px;margin-bottom:4px;
              border-radius:14px;border:none;cursor:pointer;text-align:left;
              font-family:'Poppins',sans-serif;font-size:14px;font-weight:600;
              background:${i === 0 ? '#FFF5E4' : 'transparent'};
              color:${i === 0 ? '#C4622D' : '#555'};
              transition:all 0.2s;
            ">${tab}</button>`).join('')}
        </div>

        <!-- Content -->
        <div style="background:#fff;border-radius:20px;padding:28px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
          <h3 style="font-family:'Poppins',sans-serif;font-size:18px;font-weight:700;margin:0 0 6px;">Account Profile</h3>
          <p style="font-family:'Poppins',sans-serif;font-size:13px;color:#888;margin:0 0 24px;">Update your personal information and profile picture.</p>

          <!-- Avatar -->
          <div style="display:flex;align-items:center;gap:16px;margin-bottom:24px;">
            <img src="https://randomuser.me/api/portraits/men/10.jpg" style="width:72px;height:72px;border-radius:50%;object-fit:cover;">
            <div>
              <div style="font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;margin-bottom:4px;">Profile Picture</div>
              <div style="font-family:'Poppins',sans-serif;font-size:12px;color:#888;">JPG, GIF or PNG. Max size of 800K</div>
            </div>
          </div>

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
            ${[
              { label: 'First Name', value: 'John' },
              { label: 'Last Name', value: 'Doe' },
            ].map(f => `
              <div>
                <label style="font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;color:#555;display:block;margin-bottom:6px;">${f.label}</label>
                <input type="text" value="${f.value}" style="
                  width:100%;padding:12px 16px;border:2px solid #f0f0f0;border-radius:12px;
                  font-family:'Poppins',sans-serif;font-size:14px;outline:none;box-sizing:border-box;
                " onfocus="this.style.borderColor='#E08000'" onblur="this.style.borderColor='#f0f0f0'">
              </div>`).join('')}
          </div>
          <div style="margin-bottom:24px;">
            <label style="font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;color:#555;display:block;margin-bottom:6px;">Email Address</label>
            <input type="email" value="john.doe@pawcare.com" style="
              width:100%;padding:12px 16px;border:2px solid #f0f0f0;border-radius:12px;
              font-family:'Poppins',sans-serif;font-size:14px;outline:none;box-sizing:border-box;
            " onfocus="this.style.borderColor='#E08000'" onblur="this.style.borderColor='#f0f0f0'">
          </div>
          <button onclick="PawCareAdmin.saveSettings()" style="
            padding:14px 28px;border-radius:14px;border:none;
            background:linear-gradient(135deg,#1a1a1a,#333);
            color:#fff;font-family:'Poppins',sans-serif;font-size:14px;font-weight:600;cursor:pointer;
          ">Save Changes</button>
        </div>
      </div>`;
  }

  function switchSettingsTab(tab) { showAdminToast(`${tab.charAt(0).toUpperCase() + tab.slice(1)} settings coming soon!`, 'info'); }
  function saveSettings() { showAdminToast('Settings saved! ✅', 'success'); }

  // ─── CHARTS ───────────────────────────────────────────────────────────────
  function drawRevenueChart() {
    const canvas = document.getElementById('revenueChart');
    if (!canvas || !canvas.getContext) return;

    const ctx = canvas.getContext('2d');
    const d = dummyData.analytics;
    const values = d.weeklyRevenue;
    const labels = d.weekLabels;
    const maxVal = Math.max(...values) * 1.1;

    canvas.width = canvas.parentElement.offsetWidth - 48;
    canvas.height = 140;

    const w = canvas.width;
    const h = canvas.height;
    const padding = { top: 10, bottom: 30, left: 10, right: 10 };
    const chartW = w - padding.left - padding.right;
    const chartH = h - padding.top - padding.bottom;

    // Gradient
    const grad = ctx.createLinearGradient(0, 0, 0, h);
    grad.addColorStop(0, 'rgba(224,128,0,0.3)');
    grad.addColorStop(1, 'rgba(224,128,0,0.02)');

    ctx.clearRect(0, 0, w, h);

    // Area
    ctx.beginPath();
    values.forEach((v, i) => {
      const x = padding.left + (i / (values.length - 1)) * chartW;
      const y = padding.top + chartH - (v / maxVal) * chartH;
      i === 0 ? ctx.moveTo(x, y) : ctx.lineTo(x, y);
    });
    ctx.lineTo(padding.left + chartW, padding.top + chartH);
    ctx.lineTo(padding.left, padding.top + chartH);
    ctx.closePath();
    ctx.fillStyle = grad;
    ctx.fill();

    // Line
    ctx.beginPath();
    ctx.strokeStyle = '#E08000';
    ctx.lineWidth = 3;
    ctx.lineJoin = 'round';
    values.forEach((v, i) => {
      const x = padding.left + (i / (values.length - 1)) * chartW;
      const y = padding.top + chartH - (v / maxVal) * chartH;
      i === 0 ? ctx.moveTo(x, y) : ctx.lineTo(x, y);
    });
    ctx.stroke();

    // Dots
    values.forEach((v, i) => {
      const x = padding.left + (i / (values.length - 1)) * chartW;
      const y = padding.top + chartH - (v / maxVal) * chartH;
      ctx.beginPath();
      ctx.arc(x, y, 5, 0, Math.PI * 2);
      ctx.fillStyle = '#fff';
      ctx.strokeStyle = '#E08000';
      ctx.lineWidth = 3;
      ctx.fill();
      ctx.stroke();
    });

    // Labels
    ctx.fillStyle = '#888';
    ctx.font = '11px Poppins, sans-serif';
    ctx.textAlign = 'center';
    labels.forEach((label, i) => {
      const x = padding.left + (i / (labels.length - 1)) * chartW;
      ctx.fillText(label, x, h - 5);
    });
  }

  function drawIncomeChart() {
    const canvas = document.getElementById('incomeChart');
    if (!canvas || !canvas.getContext) return;
    canvas.id = 'revenueChart';
    drawRevenueChart();
    canvas.id = 'incomeChart';
  }

  // ─── BOOKINGS PAGE ────────────────────────────────────────────────────────
  function renderBookingsPage() {
    const container = document.getElementById('bookingsContainer');
    if (!container) return;

    container.innerHTML = `
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
        <h2 style="font-family:'Poppins',sans-serif;font-weight:700;font-size:20px;margin:0;">All Bookings</h2>
        <div style="display:flex;gap:10px;">
          <input type="text" placeholder="🔍 Search orders..." style="
            padding:10px 16px;border:2px solid #f0f0f0;border-radius:12px;
            font-family:'Poppins',sans-serif;font-size:13px;outline:none;width:200px;
          " onfocus="this.style.borderColor='#E08000'" onblur="this.style.borderColor='#f0f0f0'">
          <button style="
            padding:10px 20px;border-radius:12px;border:none;
            background:linear-gradient(135deg,#E08000,#C4622D);
            color:#fff;font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;cursor:pointer;
          ">Export</button>
        </div>
      </div>
      <div style="background:#fff;border-radius:20px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
        ${renderBookingsTable([...dummyData.recentBookings, ...dummyData.recentBookings.map(b => ({ ...b, id: b.id + 'X', status: 'completed' }))])}
      </div>`;
  }

  // ─── HELPERS ─────────────────────────────────────────────────────────────
  function formatNum(n) {
    return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function showAdminToast(msg, type = 'success') {
    let toast = document.getElementById('adminToast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'adminToast';
      document.body.appendChild(toast);
    }
    const colors = { success: '#4CAF50', error: '#E53935', info: '#2196F3' };
    toast.textContent = msg;
    Object.assign(toast.style, {
      position: 'fixed', bottom: '24px', right: '24px',
      background: colors[type] || colors.success,
      color: '#fff', padding: '14px 24px', borderRadius: '16px',
      fontFamily: "'Poppins',sans-serif", fontSize: '14px', fontWeight: '600',
      zIndex: '99999', boxShadow: '0 8px 30px rgba(0,0,0,0.2)',
      opacity: '1', transition: 'opacity 0.3s ease', minWidth: '200px',
    });
    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => { toast.style.opacity = '0'; }, 2500);
  }

  function adminLogout() {
    if (!confirm('Logout dari Admin Panel?')) return;
    sessionStorage.removeItem('pawcare_admin_session');
    window.location.href = 'login.php';
  }

  function updateQueueStatus(queue) {
    showAdminToast(`Queue ${queue} status updated!`);
  }

  // ─── PUBLIC API ───────────────────────────────────────────────────────────
  return {
    init,
    switchGroomingTab,
    filterStaff,
    showAddStaffModal,
    saveNewStaff,
    editStaff,
    deleteStaff,
    showAddProductForm,
    switchSettingsTab,
    saveSettings,
    adminLogout,
    updateQueueStatus,
  };
})();

document.addEventListener('DOMContentLoaded', PawCareAdmin.init);