/**
 * PawCare - profile.js
 * Handles customer profile, saved address, FAQ, privacy policy, terms
 */

const PawCareProfile = (() => {
  // ─── STATE ────────────────────────────────────────────────────────────────
  let state = {
    user: null,
    addresses: JSON.parse(localStorage.getItem('pawcare_addresses') || '[]'),
    editMode: false,
  };

  // ─── DUMMY USER ───────────────────────────────────────────────────────────
  const defaultUser = {
    name: 'Gusmadut',
    email: 'gusmadut@email.com',
    phone: '+62 812-3456-7890',
    avatar: 'https://ui-avatars.com/api/?name=Gusmadut&background=E08000&color=fff&size=128',
    joinDate: '2024-01-15',
    totalBookings: 12,
    totalOrders: 8,
  };

  // ─── INIT ─────────────────────────────────────────────────────────────────
  function init() {
    state.user = JSON.parse(localStorage.getItem('pawcare_user') || 'null') || defaultUser;

    if (document.querySelector('.profile-page')) {
      renderProfilePage();
    }
    if (document.querySelector('.saved-address-page')) {
      renderSavedAddressPage();
    }
    if (document.querySelector('.faq-page')) {
      renderFaqPage();
    }
    if (document.querySelector('.privacy-page')) {
      renderPrivacyPage();
    }
    if (document.querySelector('.terms-page')) {
      renderTermsPage();
    }
    if (document.querySelector('.edit-profile-page')) {
      renderEditProfilePage();
    }
  }

  // ─── PROFILE PAGE ─────────────────────────────────────────────────────────
  function renderProfilePage() {
    const container = document.getElementById('profileContainer');
    if (!container) return;

    container.innerHTML = `
      <!-- Profile Header -->
      <div style="
        background:linear-gradient(135deg,#E08000,#C4622D);
        border-radius:0 0 32px 32px;
        padding:40px 24px 32px;
        text-align:center;
        position:relative;
        margin-bottom:24px;
      ">
        <div style="position:relative;display:inline-block;margin-bottom:16px;">
          <img id="profileAvatar" src="${state.user.avatar}" alt="${state.user.name}"
            style="
              width:90px;height:90px;border-radius:50%;
              border:4px solid rgba(255,255,255,0.4);
              object-fit:cover;
            "
            onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(state.user.name)}&background=E08000&color=fff&size=128'"
          >
          <label for="avatarUpload" style="
            position:absolute;bottom:2px;right:2px;
            width:28px;height:28px;background:#fff;
            border-radius:50%;display:flex;align-items:center;justify-content:center;
            cursor:pointer;box-shadow:0 2px 8px rgba(0,0,0,0.2);
            font-size:14px;
          ">📷</label>
          <input type="file" id="avatarUpload" accept="image/*" style="display:none;" onchange="PawCareProfile.handleAvatarChange(this)">
        </div>
        <div style="color:#fff;font-family:'Poppins',sans-serif;">
          <div style="font-size:22px;font-weight:700;margin-bottom:4px;">${state.user.name}</div>
          <div style="font-size:14px;opacity:0.85;margin-bottom:16px;">${state.user.email}</div>
          <a href="edit-profile.php" style="
            display:inline-block;background:rgba(255,255,255,0.2);
            color:#fff;text-decoration:none;
            padding:10px 24px;border-radius:20px;
            font-size:14px;font-weight:600;border:2px solid rgba(255,255,255,0.4);
            transition:all 0.2s;margin-right:8px;
          "
          onmouseenter="this.style.background='rgba(255,255,255,0.3)'"
          onmouseleave="this.style.background='rgba(255,255,255,0.2)'">
            ✏️ Edit Profile
          </a>
          <a href="#" style="
            display:inline-block;background:rgba(255,255,255,0.1);
            color:#fff;text-decoration:none;
            padding:10px 20px;border-radius:20px;
            font-size:14px;font-weight:600;border:2px solid rgba(255,255,255,0.3);
          ">👥 Join Community</a>
        </div>
      </div>

      <!-- Stats -->
      <div style="
        display:grid;grid-template-columns:1fr 1fr 1fr;
        gap:12px;margin:0 16px 24px;
      ">
        ${[
          { label: 'Bookings', value: state.user.totalBookings, icon: '📅' },
          { label: 'Pesanan', value: state.user.totalOrders, icon: '📦' },
          { label: 'Poin', value: '2.450', icon: '⭐' },
        ].map(s => `
          <div style="
            background:#fff;border-radius:20px;padding:16px;text-align:center;
            box-shadow:0 4px 20px rgba(0,0,0,0.06);
          ">
            <div style="font-size:24px;margin-bottom:6px;">${s.icon}</div>
            <div style="font-family:'Poppins',sans-serif;font-size:20px;font-weight:700;color:#C4622D;">${s.value}</div>
            <div style="font-family:'Poppins',sans-serif;font-size:12px;color:#888;">${s.label}</div>
          </div>`).join('')}
      </div>

      <!-- Menu Items -->
      <div style="background:#fff;border-radius:20px;margin:0 16px 16px;box-shadow:0 4px 20px rgba(0,0,0,0.06);overflow:hidden;">
        ${[
          { icon: '📍', label: 'Alamat Tersimpan', href: 'savedaddress.php', color: '#E08000' },
          { icon: '❓', label: 'Bantuan & FAQ', href: 'faq.php', color: '#2196F3' },
          { icon: '✅', label: 'Syarat & Ketentuan', href: 'terms.php', color: '#4CAF50' },
          { icon: '🔒', label: 'Data & Privacy Policy', href: 'privacy.php', color: '#9C27B0' },
        ].map((item, i, arr) => `
          <a href="${item.href}" style="
            display:flex;align-items:center;gap:16px;
            padding:18px 20px;text-decoration:none;
            border-bottom:${i < arr.length - 1 ? '1px solid #f5f5f5' : 'none'};
            transition:background 0.2s;
          "
          onmouseenter="this.style.background='#fafafa'"
          onmouseleave="this.style.background='transparent'">
            <div style="
              width:42px;height:42px;border-radius:14px;
              background:${item.color}20;
              display:flex;align-items:center;justify-content:center;
              font-size:20px;flex-shrink:0;
            ">${item.icon}</div>
            <span style="font-family:'Poppins',sans-serif;font-size:15px;font-weight:500;color:#1a1a1a;flex:1;">${item.label}</span>
            <span style="color:#ccc;font-size:18px;">›</span>
          </a>`).join('')}
      </div>

      <!-- Logout -->
      <div style="margin:0 16px 16px;">
        <button onclick="PawCareProfile.handleLogout()" style="
          width:100%;padding:16px;border-radius:20px;border:none;
          background:#fff;color:#E53935;
          font-family:'Poppins',sans-serif;font-size:15px;font-weight:600;
          cursor:pointer;box-shadow:0 4px 20px rgba(0,0,0,0.06);
          display:flex;align-items:center;justify-content:center;gap:8px;
          transition:all 0.2s;
        "
        onmouseenter="this.style.background='#FFEBEE'"
        onmouseleave="this.style.background='#fff'">
          🚪 Log Out
        </button>
      </div>

      <!-- Social Media -->
      <div style="text-align:center;padding:20px 16px 40px;">
        <div style="font-family:'Poppins',sans-serif;font-size:12px;color:#888;margin-bottom:16px;">Find us on social media</div>
        <div style="display:flex;justify-content:center;gap:20px;">
          ${[
            { icon: '📷', label: '@pawcare.id', color: '#E1306C' },
            { icon: '🎵', label: '@pawcare.id', color: '#000' },
            { icon: '🐦', label: '@pawcareid', color: '#1DA1F2' },
            { icon: '▶️', label: 'Paw Care', color: '#FF0000' },
          ].map(s => `
            <a href="#" style="text-align:center;text-decoration:none;color:${s.color};">
              <div style="font-size:24px;margin-bottom:4px;">${s.icon}</div>
              <div style="font-family:'Poppins',sans-serif;font-size:10px;color:#888;">${s.label}</div>
            </a>`).join('')}
        </div>
      </div>`;
  }

  // ─── EDIT PROFILE ─────────────────────────────────────────────────────────
  function renderEditProfilePage() {
    const container = document.getElementById('editProfileContainer');
    if (!container) return;

    container.innerHTML = `
      <div style="max-width:480px;margin:0 auto;padding:24px;">
        <!-- Avatar -->
        <div style="text-align:center;margin-bottom:32px;">
          <div style="position:relative;display:inline-block;">
            <img id="editAvatar" src="${state.user.avatar}" alt="${state.user.name}"
              style="width:100px;height:100px;border-radius:50%;object-fit:cover;border:4px solid #FFF5E4;"
              onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(state.user.name)}&background=E08000&color=fff&size=128'"
            >
            <label for="editAvatarUpload" style="
              position:absolute;bottom:4px;right:4px;
              width:32px;height:32px;background:linear-gradient(135deg,#E08000,#C4622D);
              border-radius:50%;display:flex;align-items:center;justify-content:center;
              cursor:pointer;box-shadow:0 2px 8px rgba(196,98,45,0.4);
              color:#fff;font-size:16px;
            ">📷</label>
            <input type="file" id="editAvatarUpload" accept="image/*" style="display:none;" onchange="PawCareProfile.handleAvatarChange(this)">
          </div>
          <div style="margin-top:12px;font-family:'Poppins',sans-serif;font-size:12px;color:#888;">
            Klik untuk mengubah foto profil
          </div>
        </div>

        <!-- Form -->
        <div style="background:#fff;border-radius:20px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
          ${[
            { label: 'Nama Lengkap', key: 'name', type: 'text', icon: '👤', value: state.user.name },
            { label: 'Email', key: 'email', type: 'email', icon: '✉️', value: state.user.email },
            { label: 'No. HP', key: 'phone', type: 'tel', icon: '📱', value: state.user.phone || '' },
          ].map(field => `
            <div style="margin-bottom:20px;">
              <label style="
                font-family:'Poppins',sans-serif;font-size:13px;
                font-weight:600;color:#555;display:block;margin-bottom:8px;
              ">${field.icon} ${field.label}</label>
              <input
                type="${field.type}"
                id="profile_${field.key}"
                value="${field.value}"
                style="
                  width:100%;padding:14px 16px;
                  border:2px solid #f0f0f0;border-radius:14px;
                  font-family:'Poppins',sans-serif;font-size:14px;
                  outline:none;box-sizing:border-box;
                  transition:border-color 0.2s,box-shadow 0.2s;
                "
                onfocus="this.style.borderColor='#E08000';this.style.boxShadow='0 0 0 4px rgba(224,128,0,0.1)'"
                onblur="this.style.borderColor='#f0f0f0';this.style.boxShadow='none'"
              >
            </div>`).join('')}

          <!-- Current Password -->
          <div style="margin-bottom:20px;">
            <label style="
              font-family:'Poppins',sans-serif;font-size:13px;
              font-weight:600;color:#555;display:block;margin-bottom:8px;
            ">🔒 Kata Sandi Baru (opsional)</label>
            <input
              type="password"
              id="profile_password"
              placeholder="Kosongkan jika tidak ingin mengubah"
              style="
                width:100%;padding:14px 16px;
                border:2px solid #f0f0f0;border-radius:14px;
                font-family:'Poppins',sans-serif;font-size:14px;
                outline:none;box-sizing:border-box;
              "
              onfocus="this.style.borderColor='#E08000'"
              onblur="this.style.borderColor='#f0f0f0'"
            >
          </div>

          <button onclick="PawCareProfile.saveProfile()" style="
            width:100%;padding:16px;border-radius:16px;border:none;
            background:linear-gradient(135deg,#E08000,#C4622D);
            color:#fff;font-size:16px;font-weight:700;cursor:pointer;
            font-family:'Poppins',sans-serif;
            box-shadow:0 6px 20px rgba(196,98,45,0.35);
            transition:transform 0.2s;
          "
          onmouseenter="this.style.transform='scale(1.02)'"
          onmouseleave="this.style.transform='scale(1)'">
            Simpan Perubahan
          </button>
        </div>
      </div>`;
  }

  function saveProfile() {
    const name = document.getElementById('profile_name')?.value?.trim();
    const email = document.getElementById('profile_email')?.value?.trim();
    const phone = document.getElementById('profile_phone')?.value?.trim();

    if (!name || !email) {
      showToast('Nama dan email wajib diisi!', 'error');
      return;
    }

    state.user = { ...state.user, name, email, phone };
    localStorage.setItem('pawcare_user', JSON.stringify(state.user));

    showToast('Profil berhasil diperbarui! ✅', 'success');
    setTimeout(() => { window.location.href = 'profile.php'; }, 1200);
  }

  function handleAvatarChange(input) {
    if (!input.files?.[0]) return;
    const reader = new FileReader();
    reader.onload = (e) => {
      const img = document.getElementById('profileAvatar') || document.getElementById('editAvatar');
      if (img) img.src = e.target.result;
      state.user.avatar = e.target.result;
      localStorage.setItem('pawcare_user', JSON.stringify(state.user));
    };
    reader.readAsDataURL(input.files[0]);
  }

  // ─── SAVED ADDRESS ────────────────────────────────────────────────────────
  function renderSavedAddressPage() {
    const container = document.getElementById('savedAddressContainer');
    if (!container) return;

    if (state.addresses.length === 0) {
      state.addresses = [
        { id: 1, label: 'Rumah', name: 'Gusmadut', phone: '+62 812-3456-7890', address: 'Jl. Melati No. 123, Kel. Kebon Jeruk', city: 'Jakarta Barat', province: 'DKI Jakarta', zip: '11530', isDefault: true },
        { id: 2, label: 'Kantor', name: 'Gusmadut', phone: '+62 812-3456-7890', address: 'Jl. Sudirman Kav. 52-53, Gedung BEI Tower 1', city: 'Jakarta Selatan', province: 'DKI Jakarta', zip: '12190', isDefault: false },
      ];
      localStorage.setItem('pawcare_addresses', JSON.stringify(state.addresses));
    }

    container.innerHTML = `
      <div style="max-width:600px;margin:0 auto;padding:24px;">
        <!-- Add Address Button -->
        <button onclick="PawCareProfile.showAddressForm()" style="
          width:100%;padding:16px;border-radius:20px;border:2px dashed #E08000;
          background:#FFF5E4;color:#E08000;
          font-family:'Poppins',sans-serif;font-size:15px;font-weight:600;cursor:pointer;
          margin-bottom:20px;transition:all 0.2s;
        "
        onmouseenter="this.style.background='#FFF0D0'"
        onmouseleave="this.style.background='#FFF5E4'">
          + Tambah Alamat Baru
        </button>

        <!-- Address List -->
        <div id="addressList">
          ${renderAddressList()}
        </div>

        <!-- Address Form Modal -->
        <div id="addressFormModal"></div>
      </div>`;
  }

  function renderAddressList() {
    return state.addresses.map(addr => `
      <div style="
        background:#fff;border-radius:20px;padding:20px;
        margin-bottom:16px;box-shadow:0 4px 20px rgba(0,0,0,0.06);
        border:2px solid ${addr.isDefault ? '#E08000' : 'transparent'};
        position:relative;
      ">
        ${addr.isDefault ? `<span style="
          position:absolute;top:16px;right:16px;
          background:linear-gradient(135deg,#E08000,#C4622D);
          color:#fff;font-size:11px;font-weight:600;font-family:'Poppins',sans-serif;
          padding:4px 10px;border-radius:20px;
        ">Default</span>` : ''}

        <div style="display:flex;align-items:flex-start;gap:14px;margin-bottom:14px;">
          <div style="
            width:42px;height:42px;border-radius:14px;
            background:${addr.isDefault ? '#FFF5E4' : '#f5f5f5'};
            display:flex;align-items:center;justify-content:center;
            font-size:20px;flex-shrink:0;
          ">${addr.label === 'Rumah' ? '🏠' : addr.label === 'Kantor' ? '🏢' : '📍'}</div>
          <div style="flex:1;">
            <div style="font-family:'Poppins',sans-serif;font-size:15px;font-weight:700;color:#1a1a1a;margin-bottom:2px;">
              ${addr.label} · ${addr.name}
            </div>
            <div style="font-family:'Poppins',sans-serif;font-size:13px;color:#888;margin-bottom:4px;">${addr.phone}</div>
            <div style="font-family:'Poppins',sans-serif;font-size:13px;color:#555;line-height:1.5;">
              ${addr.address}, ${addr.city}, ${addr.province} ${addr.zip}
            </div>
          </div>
        </div>

        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          ${!addr.isDefault ? `
            <button onclick="PawCareProfile.setDefaultAddress(${addr.id})" style="
              padding:8px 16px;border-radius:12px;border:2px solid #E08000;
              background:#fff;color:#E08000;cursor:pointer;
              font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;
            ">Jadikan Default</button>` : ''}
          <button onclick="PawCareProfile.showAddressForm(${addr.id})" style="
            padding:8px 16px;border-radius:12px;border:2px solid #e0e0e0;
            background:#fff;color:#555;cursor:pointer;
            font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;
          ">✏️ Edit</button>
          ${!addr.isDefault ? `
            <button onclick="PawCareProfile.deleteAddress(${addr.id})" style="
              padding:8px 16px;border-radius:12px;border:none;
              background:#FFEBEE;color:#E53935;cursor:pointer;
              font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;
            ">🗑 Hapus</button>` : ''}
        </div>
      </div>`).join('');
  }

  function showAddressForm(editId = null) {
    const addr = editId ? state.addresses.find(a => a.id === editId) : null;
    const modal = document.getElementById('addressFormModal');
    if (!modal) return;

    modal.innerHTML = `
      <div style="
        position:fixed;inset:0;z-index:9999;
        background:rgba(0,0,0,0.5);backdrop-filter:blur(4px);
        display:flex;align-items:center;justify-content:center;padding:20px;
        animation:fadeIn 0.2s ease;
      " onclick="if(event.target===this)PawCareProfile.closeAddressForm()">
        <div style="
          background:#fff;border-radius:24px;padding:28px;
          width:100%;max-width:440px;
          animation:slideUp 0.3s ease;
          box-shadow:0 20px 60px rgba(0,0,0,0.2);
        ">
          <h3 style="font-family:'Poppins',sans-serif;font-size:18px;font-weight:700;margin:0 0 24px;">
            ${addr ? '✏️ Edit Alamat' : '➕ Tambah Alamat'}
          </h3>

          ${[
            { label: 'Label Alamat (Rumah/Kantor)', id: 'addr_label', value: addr?.label || 'Rumah', type: 'text' },
            { label: 'Nama Penerima', id: 'addr_name', value: addr?.name || state.user.name, type: 'text' },
            { label: 'No. HP', id: 'addr_phone', value: addr?.phone || state.user.phone || '', type: 'tel' },
            { label: 'Alamat Lengkap', id: 'addr_address', value: addr?.address || '', type: 'text' },
            { label: 'Kota', id: 'addr_city', value: addr?.city || '', type: 'text' },
            { label: 'Provinsi', id: 'addr_province', value: addr?.province || '', type: 'text' },
            { label: 'Kode Pos', id: 'addr_zip', value: addr?.zip || '', type: 'text' },
          ].map(f => `
            <div style="margin-bottom:14px;">
              <label style="font-family:'Poppins',sans-serif;font-size:12px;color:#555;font-weight:600;display:block;margin-bottom:6px;">${f.label}</label>
              <input type="${f.type}" id="${f.id}" value="${f.value}" style="
                width:100%;padding:12px 14px;border:2px solid #f0f0f0;border-radius:12px;
                font-family:'Poppins',sans-serif;font-size:14px;outline:none;box-sizing:border-box;
              " onfocus="this.style.borderColor='#E08000'" onblur="this.style.borderColor='#f0f0f0'">
            </div>`).join('')}

          <div style="display:flex;gap:12px;margin-top:20px;">
            <button onclick="PawCareProfile.closeAddressForm()" style="
              flex:1;padding:14px;border-radius:14px;border:2px solid #e0e0e0;
              background:#fff;color:#555;cursor:pointer;
              font-family:'Poppins',sans-serif;font-size:15px;font-weight:600;
            ">Batal</button>
            <button onclick="PawCareProfile.saveAddress(${editId || 'null'})" style="
              flex:2;padding:14px;border-radius:14px;border:none;
              background:linear-gradient(135deg,#E08000,#C4622D);
              color:#fff;cursor:pointer;
              font-family:'Poppins',sans-serif;font-size:15px;font-weight:600;
              box-shadow:0 4px 16px rgba(196,98,45,0.35);
            ">Simpan Alamat</button>
          </div>
        </div>
      </div>`;
  }

  function closeAddressForm() {
    const modal = document.getElementById('addressFormModal');
    if (modal) modal.innerHTML = '';
  }

  function saveAddress(editId) {
    const label = document.getElementById('addr_label')?.value?.trim();
    const name = document.getElementById('addr_name')?.value?.trim();
    const phone = document.getElementById('addr_phone')?.value?.trim();
    const address = document.getElementById('addr_address')?.value?.trim();
    const city = document.getElementById('addr_city')?.value?.trim();
    const province = document.getElementById('addr_province')?.value?.trim();
    const zip = document.getElementById('addr_zip')?.value?.trim();

    if (!label || !name || !address || !city) {
      showToast('Harap lengkapi semua field wajib!', 'error');
      return;
    }

    if (editId) {
      const idx = state.addresses.findIndex(a => a.id === editId);
      if (idx !== -1) {
        state.addresses[idx] = { ...state.addresses[idx], label, name, phone, address, city, province, zip };
      }
    } else {
      const newId = Math.max(0, ...state.addresses.map(a => a.id)) + 1;
      state.addresses.push({ id: newId, label, name, phone, address, city, province, zip, isDefault: state.addresses.length === 0 });
    }

    localStorage.setItem('pawcare_addresses', JSON.stringify(state.addresses));
    closeAddressForm();
    document.getElementById('addressList').innerHTML = renderAddressList();
    showToast('Alamat berhasil disimpan! ✅', 'success');
  }

  function deleteAddress(id) {
    if (!confirm('Hapus alamat ini?')) return;
    state.addresses = state.addresses.filter(a => a.id !== id);
    localStorage.setItem('pawcare_addresses', JSON.stringify(state.addresses));
    document.getElementById('addressList').innerHTML = renderAddressList();
    showToast('Alamat dihapus', 'info');
  }

  function setDefaultAddress(id) {
    state.addresses.forEach(a => a.isDefault = a.id === id);
    localStorage.setItem('pawcare_addresses', JSON.stringify(state.addresses));
    document.getElementById('addressList').innerHTML = renderAddressList();
    showToast('Alamat default diperbarui! ✅', 'success');
  }

  // ─── FAQ PAGE ─────────────────────────────────────────────────────────────
  const faqData = [
    { q: 'Apa itu PawCare?', a: 'PawCare adalah platform all-in-one untuk kebutuhan hewan peliharaan Anda, khususnya anjing. Kami menyediakan layanan grooming, walking, hotel, taxi, dan pet shop dalam satu aplikasi yang mudah digunakan.' },
    { q: 'Layanan apa saja yang tersedia di PawCare?', a: 'PawCare menyediakan 5 layanan utama: Pet Grooming (perawatan bulu dan kebersihan), Pet Walking (jasa jalan-jalan), Pet Hotel (penitipan hewan), Pet Taxi (transportasi hewan), dan Pet Shop (produk kebutuhan hewan).' },
    { q: 'Bagaimana cara memesan layanan grooming?', a: 'Buka menu Pet Grooming, pilih paket yang diinginkan, pilih groomer favorit Anda, tentukan tanggal dan jam, lalu lakukan pembayaran. Konfirmasi booking akan dikirim ke email Anda.' },
    { q: 'Apakah groomer PawCare berpengalaman?', a: 'Ya! Semua groomer PawCare telah melalui proses seleksi ketat dan berpengalaman minimal 5 tahun. Mereka juga rutin mengikuti pelatihan untuk memastikan kualitas layanan terbaik.' },
    { q: 'Berapa harga layanan Pet Grooming?', a: 'Harga mulai dari Rp 250.000 untuk paket Quick Refresh, Rp 300.000 untuk Puppy\'s First, Rp 450.000 untuk De-Shedding, dan Full Grooming mulai Rp 99.000. Harga dapat bervariasi tergantung ukuran anjing.' },
    { q: 'Bagaimana cara menggunakan layanan Pet Walking?', a: 'Pilih menu Pet Walking, masukkan lokasi penjemputan dan tujuan jalan-jalan, pilih durasi (30/60/90 menit), tentukan jadwal, dan konfirmasi booking. Walker akan datang tepat waktu.' },
    { q: 'Apakah Pet Hotel aman untuk anjing saya?', a: 'Sangat aman! Pet Hotel PawCare dilengkapi dengan CCTV 24 jam, staf berpengalaman, jadwal makan dan bermain yang teratur, serta fasilitas medis jika diperlukan.' },
    { q: 'Bagaimana sistem pembayaran di PawCare?', a: 'PawCare menerima berbagai metode pembayaran: E-Wallet (QRIS, GoPay, DANA, OVO) dan Virtual Account (BCA, Mandiri). Semua transaksi dienkripsi dan aman.' },
    { q: 'Bisakah saya membatalkan booking?', a: 'Pembatalan bisa dilakukan maksimal 2 jam sebelum jadwal layanan. Pembatalan tepat waktu akan mendapatkan refund penuh. Pembatalan mendadak (< 2 jam) dikenakan biaya 50%.' },
    { q: 'Bagaimana jika hewan peliharaan saya sakit saat di Pet Hotel?', a: 'Tim kami akan segera menghubungi Anda dan membawa hewan ke klinik veteriner terdekat yang bermitra dengan PawCare. Biaya perawatan darurat akan dikomunikasikan terlebih dahulu.' },
    { q: 'Apakah Pet Taxi bisa digunakan untuk perjalanan jauh?', a: 'Pet Taxi PawCare tersedia untuk perjalanan dalam kota. Untuk perjalanan antar kota, silakan hubungi tim customer service kami untuk solusi khusus.' },
    { q: 'Bagaimana cara melacak status booking saya?', a: 'Anda dapat memantau status booking secara real-time melalui menu Bookings di aplikasi. Anda juga akan mendapatkan notifikasi di setiap perubahan status.' },
    { q: 'Apakah produk di Pet Shop dijamin kualitasnya?', a: 'Ya! Semua produk di Pet Shop PawCare telah melalui kurasi ketat dan hanya produk dari brand terpercaya yang kami jual. Kami juga memberikan garansi kualitas produk.' },
    { q: 'Bagaimana cara menghubungi customer service PawCare?', a: 'Customer service kami tersedia 24/7 melalui fitur chat langsung di aplikasi, email ke support@pawcare.id, atau WhatsApp di +62 812-PAWCARE (729-2273).' },
    { q: 'Apakah PawCare tersedia di seluruh Indonesia?', a: 'Saat ini PawCare tersedia di Jakarta, Bogor, Depok, Tangerang, dan Bekasi (Jabodetabek). Kami terus berkembang dan akan segera hadir di kota-kota lain.' },
  ];

  function renderFaqPage() {
    const container = document.getElementById('faqContainer');
    if (!container) return;

    container.innerHTML = `
      <div style="max-width:720px;margin:0 auto;padding:24px;">
        <!-- Search -->
        <div style="position:relative;margin-bottom:24px;">
          <span style="position:absolute;left:16px;top:50%;transform:translateY(-50%);font-size:18px;">🔍</span>
          <input type="text" id="faqSearch" placeholder="Cari pertanyaan..." style="
            width:100%;padding:14px 16px 14px 48px;
            border:2px solid #f0f0f0;border-radius:16px;
            font-family:'Poppins',sans-serif;font-size:15px;
            outline:none;box-sizing:border-box;background:#fff;
          " oninput="PawCareProfile.filterFaq(this.value)"
          onfocus="this.style.borderColor='#E08000'"
          onblur="this.style.borderColor='#f0f0f0'">
        </div>

        <!-- FAQ Items -->
        <div id="faqList">
          ${faqData.map((item, i) => renderFaqItem(item, i)).join('')}
        </div>
      </div>`;
  }

  function renderFaqItem(item, i) {
    return `
      <div style="
        background:#fff;border-radius:20px;
        margin-bottom:12px;overflow:hidden;
        box-shadow:0 4px 16px rgba(0,0,0,0.05);
        transition:box-shadow 0.2s;
      " id="faq_${i}">
        <button onclick="PawCareProfile.toggleFaq(${i})" style="
          width:100%;padding:20px;border:none;background:none;
          display:flex;justify-content:space-between;align-items:center;
          cursor:pointer;text-align:left;gap:16px;
        ">
          <span style="
            font-family:'Poppins',sans-serif;font-size:15px;
            font-weight:600;color:#1a1a1a;flex:1;line-height:1.4;
          ">${item.q}</span>
          <span id="faq_icon_${i}" style="
            width:32px;height:32px;border-radius:10px;
            background:#FFF5E4;color:#E08000;
            display:flex;align-items:center;justify-content:center;
            font-size:18px;flex-shrink:0;transition:transform 0.3s;
          ">+</span>
        </button>
        <div id="faq_body_${i}" style="display:none;padding:0 20px 20px;">
          <div style="
            background:#f8f6f0;border-radius:14px;padding:16px;
            font-family:'Poppins',sans-serif;font-size:14px;
            color:#555;line-height:1.7;
          ">${item.a}</div>
        </div>
      </div>`;
  }

  function toggleFaq(i) {
    const body = document.getElementById(`faq_body_${i}`);
    const icon = document.getElementById(`faq_icon_${i}`);
    if (!body) return;

    const isOpen = body.style.display !== 'none';
    body.style.display = isOpen ? 'none' : 'block';
    icon.textContent = isOpen ? '+' : '−';
    icon.style.transform = isOpen ? 'rotate(0deg)' : 'rotate(45deg)';
  }

  function filterFaq(query) {
    const list = document.getElementById('faqList');
    if (!list) return;

    const q = query.toLowerCase();
    const filtered = q ? faqData.filter(f =>
      f.q.toLowerCase().includes(q) || f.a.toLowerCase().includes(q)
    ) : faqData;

    list.innerHTML = filtered.length
      ? filtered.map((item, i) => renderFaqItem(item, i)).join('')
      : `<div style="text-align:center;padding:60px;color:#888;font-family:'Poppins',sans-serif;">
          <div style="font-size:48px;margin-bottom:12px;">🔍</div>
          <p>Pertanyaan tidak ditemukan</p>
        </div>`;
  }

  // ─── PRIVACY POLICY ───────────────────────────────────────────────────────
  function renderPrivacyPage() {
    const container = document.getElementById('privacyContainer');
    if (!container) return;

    const sections = [
      { title: '1. Data yang Kami Kumpulkan', items: [
        { icon: '👤', text: 'Nama, nomor telepon, email' },
        { icon: '📍', text: 'Alamat, lokasi penjemputan & tujuan' },
        { icon: '🐕', text: 'Data hewan peliharaan' },
        { icon: '📅', text: 'Riwayat pemesanan & transaksi' },
        { icon: '💳', text: 'Metode pembayaran' },
      ]},
      { title: '2. Tujuan Penggunaan Data', content: 'Data digunakan untuk memproses pesanan, pelacakan layanan, pembayaran, rekomendasi layanan, dan peningkatan pengalaman pengguna.' },
      { title: '3. Penggunaan Lokasi', content: 'Data lokasi hanya digunakan saat Anda memesan layanan berbasis lokasi seperti Pet Taxi atau Pet Walking. Kami tidak menyimpan riwayat lokasi setelah layanan selesai.' },
      { title: '4. Keamanan Data', content: 'Seluruh data Anda dienkripsi menggunakan teknologi SSL/TLS terbaru. Kami tidak pernah menjual data pribadi Anda kepada pihak ketiga tanpa persetujuan eksplisit Anda.' },
      { title: '5. Cookie', content: 'PawCare menggunakan cookie untuk meningkatkan pengalaman pengguna, menyimpan preferensi, dan menganalisis penggunaan layanan. Anda dapat menonaktifkan cookie melalui pengaturan browser.' },
      { title: '6. Hak Pengguna', content: 'Anda berhak untuk mengakses, memperbarui, atau menghapus data pribadi Anda kapan saja. Untuk permintaan penghapusan data, hubungi privacy@pawcare.id.' },
    ];

    container.innerHTML = `
      <div style="max-width:720px;margin:0 auto;padding:24px;">
        <!-- Hero -->
        <div style="text-align:center;margin-bottom:32px;">
          <div style="font-size:64px;margin-bottom:16px;">🐕🔒</div>
          <h1 style="font-family:'Poppins',sans-serif;font-size:24px;font-weight:700;color:#1a1a1a;margin:0 0 8px;">
            Kebijakan Privasi
          </h1>
          <p style="font-family:'Poppins',sans-serif;font-size:14px;color:#888;max-width:400px;margin:0 auto;line-height:1.6;">
            Paw Care menghargai privasi Anda dan berkomitmen untuk melindungi data pribadi yang Anda berikan.
          </p>
        </div>

        ${sections.map(section => `
          <div style="background:#fff;border-radius:20px;padding:24px;margin-bottom:16px;box-shadow:0 4px 16px rgba(0,0,0,0.05);">
            <h3 style="font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;color:#1a1a1a;margin:0 0 16px;">
              ${section.title}
            </h3>
            ${section.items ? `
              <ul style="list-style:none;padding:0;margin:0;">
                ${section.items.map(item => `
                  <li style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #f5f5f5;">
                    <span style="font-size:20px;">${item.icon}</span>
                    <span style="font-family:'Poppins',sans-serif;font-size:14px;color:#555;">${item.text}</span>
                  </li>`).join('')}
              </ul>` :
              `<p style="font-family:'Poppins',sans-serif;font-size:14px;color:#555;line-height:1.7;margin:0;">${section.content}</p>`}
          </div>`).join('')}

        <div style="text-align:center;padding:20px;font-family:'Poppins',sans-serif;font-size:12px;color:#aaa;">
          Terakhir diperbarui: 1 Januari 2025 · Versi 2.0
        </div>
      </div>`;
  }

  // ─── TERMS & CONDITIONS ───────────────────────────────────────────────────
  function renderTermsPage() {
    const container = document.getElementById('termsContainer');
    if (!container) return;

    const terms = [
      { title: '1. Ketentuan Umum', content: 'Dengan menggunakan layanan PawCare, Anda menyetujui semua syarat dan ketentuan yang berlaku. PawCare berhak mengubah ketentuan ini sewaktu-waktu dengan pemberitahuan sebelumnya.' },
      { title: '2. Pembayaran', content: 'Semua pembayaran harus dilakukan sebelum layanan dimulai. PawCare menerima pembayaran melalui e-wallet (QRIS, GoPay, DANA, OVO) dan virtual account (BCA, Mandiri). Harga yang tertera sudah termasuk pajak 11%.' },
      { title: '3. Kebijakan Pembatalan', content: 'Pembatalan layanan dapat dilakukan minimal 2 jam sebelum jadwal tanpa biaya. Pembatalan < 2 jam dikenakan biaya 50% dari total. Pembatalan saat layanan berlangsung tidak mendapat refund.' },
      { title: '4. Kebijakan Refund', content: 'Refund akan diproses dalam 3-5 hari kerja ke metode pembayaran asal. Untuk pembatalan yang memenuhi syarat, refund 100% akan diberikan. Biaya administrasi sebesar 2.500 mungkin berlaku untuk beberapa metode pembayaran.' },
      { title: '5. Keselamatan Hewan', content: 'PawCare berkomitmen untuk keselamatan hewan peliharaan Anda. Pemilik bertanggung jawab untuk menginformasikan kondisi kesehatan hewan secara akurat. PawCare tidak bertanggung jawab atas kondisi kesehatan hewan yang tidak diinformasikan sebelumnya.' },
      { title: '6. Tanggung Jawab Pelanggan', content: 'Pelanggan bertanggung jawab untuk memastikan hewan dalam kondisi sehat sebelum menggunakan layanan, menyediakan informasi akurat tentang hewan, dan mematuhi aturan layanan PawCare.' },
      { title: '7. Batasan Layanan', content: 'PawCare berhak menolak layanan untuk hewan yang dianggap berbahaya, sakit parah, atau memiliki kondisi yang berisiko. Keputusan groomer/walker/staf hotel bersifat final dalam hal keselamatan hewan.' },
      { title: '8. Penyelesaian Sengketa', content: 'Setiap sengketa yang timbul dari penggunaan layanan PawCare akan diselesaikan melalui musyawarah. Jika tidak tercapai kesepakatan, sengketa akan diselesaikan melalui mekanisme hukum yang berlaku di Indonesia.' },
    ];

    container.innerHTML = `
      <div style="max-width:720px;margin:0 auto;padding:24px;">
        <div style="text-align:center;margin-bottom:32px;">
          <div style="font-size:64px;margin-bottom:16px;">📋✅</div>
          <h1 style="font-family:'Poppins',sans-serif;font-size:24px;font-weight:700;color:#1a1a1a;margin:0 0 8px;">
            Syarat & Ketentuan
          </h1>
          <p style="font-family:'Poppins',sans-serif;font-size:14px;color:#888;max-width:400px;margin:0 auto;line-height:1.6;">
            Harap baca dengan seksama sebelum menggunakan layanan PawCare.
          </p>
        </div>

        ${terms.map(t => `
          <div style="background:#fff;border-radius:20px;padding:24px;margin-bottom:16px;box-shadow:0 4px 16px rgba(0,0,0,0.05);">
            <h3 style="font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;color:#1a1a1a;margin:0 0 12px;">
              ${t.title}
            </h3>
            <p style="font-family:'Poppins',sans-serif;font-size:14px;color:#555;line-height:1.7;margin:0;">
              ${t.content}
            </p>
          </div>`).join('')}

        <div style="background:#FFF5E4;border-radius:20px;padding:20px;margin-top:16px;text-align:center;">
          <p style="font-family:'Poppins',sans-serif;font-size:13px;color:#888;margin:0 0 16px;">
            Terakhir diperbarui: 1 Januari 2025
          </p>
          <p style="font-family:'Poppins',sans-serif;font-size:13px;color:#C4622D;font-weight:600;margin:0;">
            📧 Hubungi kami: legal@pawcare.id
          </p>
        </div>
      </div>`;
  }

  // ─── LOGOUT ───────────────────────────────────────────────────────────────
  function handleLogout() {
    if (!confirm('Apakah Anda yakin ingin keluar?')) return;

    // Show loading
    const btn = event.currentTarget;
    if (btn) {
      btn.textContent = 'Logging out...';
      btn.disabled = true;
    }

    setTimeout(() => {
      localStorage.removeItem('pawcare_session');
      sessionStorage.clear();
      window.location.href = '../../auth/login.php';
    }, 800);
  }

  // ─── HELPERS ─────────────────────────────────────────────────────────────
  function showToast(msg, type = 'success') {
    let toast = document.getElementById('profileToast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'profileToast';
      document.body.appendChild(toast);
    }

    const colors = { success: '#4CAF50', error: '#E53935', info: '#2196F3' };
    toast.textContent = msg;
    Object.assign(toast.style, {
      position: 'fixed', bottom: '90px', left: '50%',
      transform: 'translateX(-50%)',
      background: colors[type] || colors.success,
      color: '#fff', padding: '12px 24px', borderRadius: '20px',
      fontFamily: "'Poppins',sans-serif", fontSize: '14px',
      zIndex: '99999', boxShadow: '0 8px 30px rgba(0,0,0,0.2)',
      opacity: '1', transition: 'opacity 0.3s ease',
    });
    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => { toast.style.opacity = '0'; }, 2500);
  }

  // ─── PUBLIC API ───────────────────────────────────────────────────────────
  return {
    init,
    saveProfile,
    handleAvatarChange,
    showAddressForm,
    closeAddressForm,
    saveAddress,
    deleteAddress,
    setDefaultAddress,
    toggleFaq,
    filterFaq,
    handleLogout,
  };
})();

document.addEventListener('DOMContentLoaded', PawCareProfile.init);