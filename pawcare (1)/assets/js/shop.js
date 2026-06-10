/**
 * PawCare - shop.js
 * Handles Pet Shop: search, filter, sort, cart, wishlist, checkout, order history
 */

const PawCareShop = (() => {
  // ─── STATE ────────────────────────────────────────────────────────────────
  let state = {
    products: [],
    filtered: [],
    cart: JSON.parse(localStorage.getItem('pawcare_cart') || '[]'),
    wishlist: JSON.parse(localStorage.getItem('pawcare_wishlist') || '[]'),
    activeCategory: 'all',
    searchQuery: '',
    sortBy: 'recommended',
    currentPage: 1,
    itemsPerPage: 12,
    selectedProduct: null,
  };

  // ─── DUMMY PRODUCTS ───────────────────────────────────────────────────────
  const dummyProducts = [
    // Dog Food
    { id: 1, name: 'Royal Canin Medium Adult', category: 'food', price: 185000, originalPrice: 220000, rating: 4.8, reviews: 234, stock: 48, image: 'https://images.unsplash.com/photo-1589924691995-400dc9ecc119?w=300&q=80', badge: 'Best Seller', description: 'Complete and balanced nutrition for adult medium dogs (11-25 kg). Supports ideal weight and healthy digestion.', weight: '4 kg', brand: 'Royal Canin' },
    { id: 2, name: 'Pedigree Adult Complete', category: 'food', price: 75000, originalPrice: 90000, rating: 4.5, reviews: 189, stock: 120, image: 'https://images.unsplash.com/photo-1601758124510-52d02ddb7cbd?w=300&q=80', badge: 'Sale', description: 'Complete nutrition for adult dogs with real chicken and vegetables. Supports strong bones and healthy digestion.', weight: '3 kg', brand: 'Pedigree' },
    { id: 3, name: 'Hill\'s Science Diet Puppy', category: 'food', price: 210000, originalPrice: null, rating: 4.9, reviews: 156, stock: 30, image: 'https://images.unsplash.com/photo-1568640347023-a616a30bc3bd?w=300&q=80', badge: 'New', description: 'Clinically proven antioxidants for a strong immune system. DHA from fish oil for healthy brain and eye development.', weight: '1.5 kg', brand: 'Hill\'s' },
    { id: 4, name: 'Pro Plan Adult Large Breed', category: 'food', price: 320000, originalPrice: 380000, rating: 4.7, reviews: 98, stock: 15, image: 'https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=300&q=80', badge: 'Sale', description: 'Specially formulated for large breed dogs with real chicken as first ingredient. Supports joint health and mobility.', weight: '7 kg', brand: 'Purina Pro Plan' },
    { id: 5, name: 'Acana Regionals Free-Run', category: 'food', price: 450000, originalPrice: null, rating: 4.9, reviews: 67, stock: 8, image: 'https://images.unsplash.com/photo-1548199973-03cce0bbc87b?w=300&q=80', badge: 'Premium', description: 'Biologically appropriate dog food with free-run poultry. Grain-free with fresh regional ingredients.', weight: '2 kg', brand: 'Acana' },
    { id: 6, name: 'Whiskas Tuna Adult Cat', category: 'food', price: 85000, originalPrice: null, rating: 4.4, reviews: 312, stock: 200, image: 'https://images.unsplash.com/photo-1592194996308-7b43878e84a6?w=300&q=80', badge: null, description: 'Complete and balanced cat food with real tuna. Rich in omega-3 for healthy skin and coat.', weight: '1.2 kg', brand: 'Whiskas' },

    // Dog Snacks
    { id: 7, name: 'Milk Bone Original Dog Biscuits', category: 'snack', price: 45000, originalPrice: null, rating: 4.6, reviews: 445, stock: 300, image: 'https://images.unsplash.com/photo-1600880292203-757bb62b4baf?w=300&q=80', badge: 'Popular', description: 'Classic dog biscuits with wholesome ingredients. Great for training and rewarding good behavior.', weight: '500 g', brand: 'Milk Bone' },
    { id: 8, name: 'Zuke\'s Mini Naturals Chicken', category: 'snack', price: 65000, originalPrice: 80000, rating: 4.8, reviews: 278, stock: 85, image: 'https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=300&q=80', badge: 'Sale', description: 'Soft and chewy training treats with real chicken. Less than 3 calories per treat - perfect for training sessions.', weight: '170 g', brand: 'Zuke\'s' },
    { id: 9, name: 'Greenies Dental Treats', category: 'snack', price: 125000, originalPrice: null, rating: 4.7, reviews: 189, stock: 42, image: 'https://images.unsplash.com/photo-1548199973-03cce0bbc87b?w=300&q=80', badge: 'Vet Approved', description: 'Clinically proven to reduce tartar buildup. Freshens breath and supports gum health. VOHC accepted.', weight: '340 g', brand: 'Greenies' },
    { id: 10, name: 'Beggin\' Strips Bacon', category: 'snack', price: 55000, originalPrice: 65000, rating: 4.5, reviews: 567, stock: 150, image: 'https://images.unsplash.com/photo-1601758124510-52d02ddb7cbd?w=300&q=80', badge: 'Sale', description: 'Real bacon in every strip! Dogs go crazy for the smell and taste. Great reward for special moments.', weight: '200 g', brand: 'Beggin\'' },

    // Dog Toys
    { id: 11, name: 'Kong Classic Rubber Toy', category: 'toy', price: 95000, originalPrice: null, rating: 4.9, reviews: 823, stock: 55, image: 'https://images.unsplash.com/photo-1589924691995-400dc9ecc119?w=300&q=80', badge: 'Best Seller', description: 'Durable natural rubber toy that can be stuffed with treats. Keeps dogs mentally stimulated and entertained for hours.', size: 'M/L/XL', brand: 'Kong' },
    { id: 12, name: 'Chuckit! Ultra Ball', category: 'toy', price: 75000, originalPrice: 90000, rating: 4.7, reviews: 445, stock: 78, image: 'https://images.unsplash.com/photo-1548199973-03cce0bbc87b?w=300&q=80', badge: 'Sale', description: 'High-bounce rubber ball that floats on water. Compatible with Chuckit! ball launcher for hands-free fetch.', size: 'M/L', brand: 'Chuckit!' },
    { id: 13, name: 'Outward Hound Puzzle Toy', category: 'toy', price: 145000, originalPrice: null, rating: 4.6, reviews: 234, stock: 25, image: 'https://images.unsplash.com/photo-1568640347023-a616a30bc3bd?w=300&q=80', badge: 'New', description: 'Interactive puzzle toy that challenges your dog\'s problem-solving skills. Slow feeder that reduces bloat risk.', level: 'Level 2', brand: 'Outward Hound' },
    { id: 14, name: 'Rope Tug Toy 3-Pack', category: 'toy', price: 55000, originalPrice: 70000, rating: 4.4, reviews: 312, stock: 110, image: 'https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=300&q=80', badge: 'Sale', description: 'Set of 3 durable cotton rope toys for tug-of-war and fetch. Great for dental health and bonding with your pet.', size: 'Various', brand: 'PawCare' },

    // Dog Accessories
    { id: 15, name: 'PawCare Adjustable Harness', category: 'accessories', price: 185000, originalPrice: null, rating: 4.8, reviews: 567, stock: 35, image: 'https://images.unsplash.com/photo-1592194996308-7b43878e84a6?w=300&q=80', badge: 'Our Brand', description: 'No-pull step-in harness with reflective strips for night safety. Padded chest plate for maximum comfort. Adjustable for all breeds.', size: 'S/M/L/XL', brand: 'PawCare' },
    { id: 16, name: 'Ruffwear Front Range Collar', category: 'accessories', price: 225000, originalPrice: 265000, rating: 4.9, reviews: 189, stock: 20, image: 'https://images.unsplash.com/photo-1600880292203-757bb62b4baf?w=300&q=80', badge: 'Sale', description: 'Lightweight everyday collar with two ID tag attachment points. Padded with Tubelok webbing for all-day comfort.', size: 'XS/S/M/L', brand: 'Ruffwear' },
    { id: 17, name: 'Orthopedic Memory Foam Bed', category: 'accessories', price: 350000, originalPrice: null, rating: 4.7, reviews: 145, stock: 12, image: 'https://images.unsplash.com/photo-1548199973-03cce0bbc87b?w=300&q=80', badge: 'Premium', description: 'Therapeutic memory foam bed relieves joint pain and muscle soreness. Waterproof liner with removable washable cover.', size: 'M/L/XL', brand: 'BarkBox' },
    { id: 18, name: 'Retractable Leash 5M', category: 'accessories', price: 120000, originalPrice: 145000, rating: 4.5, reviews: 423, stock: 67, image: 'https://images.unsplash.com/photo-1568640347023-a616a30bc3bd?w=300&q=80', badge: 'Sale', description: '5-meter retractable leash with one-button brake and lock. Ergonomic anti-slip handle. Suitable for dogs up to 50 kg.', length: '5 m', brand: 'Flexi' },
  ];

  // ─── INIT ─────────────────────────────────────────────────────────────────
  function init() {
    state.products = dummyProducts;
    state.filtered = [...dummyProducts];

    if (document.querySelector('.shop-page')) {
      renderProducts();
      renderCartBadge();
      bindEvents();
      initPromoSlider();
    }

    if (document.querySelector('.cart-page')) {
      renderCartPage();
    }

    if (document.querySelector('.checkout-page')) {
      renderCheckoutPage();
    }

    if (document.querySelector('.order-history-page')) {
      renderOrderHistory();
    }
  }

  // ─── BIND EVENTS ──────────────────────────────────────────────────────────
  function bindEvents() {
    // Search
    const searchInput = document.getElementById('shopSearch');
    if (searchInput) {
      searchInput.addEventListener('input', debounce(handleSearch, 300));
    }

    // Category tabs
    document.querySelectorAll('[data-category]').forEach(tab => {
      tab.addEventListener('click', () => {
        document.querySelectorAll('[data-category]').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        state.activeCategory = tab.dataset.category;
        state.currentPage = 1;
        applyFilters();
      });
    });

    // Sort
    const sortSelect = document.getElementById('shopSort');
    if (sortSelect) {
      sortSelect.addEventListener('change', (e) => {
        state.sortBy = e.target.value;
        applyFilters();
      });
    }

    // Cart icon
    const cartIcon = document.getElementById('cartIcon');
    if (cartIcon) {
      cartIcon.addEventListener('click', openCartDrawer);
    }
  }

  // ─── SEARCH & FILTER ──────────────────────────────────────────────────────
  function handleSearch(e) {
    state.searchQuery = e.target.value.toLowerCase().trim();
    state.currentPage = 1;
    applyFilters();
  }

  function applyFilters() {
    let results = [...state.products];

    // Category
    if (state.activeCategory !== 'all') {
      results = results.filter(p => p.category === state.activeCategory);
    }

    // Search
    if (state.searchQuery) {
      results = results.filter(p =>
        p.name.toLowerCase().includes(state.searchQuery) ||
        (p.brand && p.brand.toLowerCase().includes(state.searchQuery)) ||
        p.description.toLowerCase().includes(state.searchQuery)
      );
    }

    // Sort
    switch (state.sortBy) {
      case 'price-asc':
        results.sort((a, b) => a.price - b.price);
        break;
      case 'price-desc':
        results.sort((a, b) => b.price - a.price);
        break;
      case 'rating':
        results.sort((a, b) => b.rating - a.rating);
        break;
      case 'newest':
        results.sort((a, b) => b.id - a.id);
        break;
      default: // recommended
        results.sort((a, b) => (b.reviews * b.rating) - (a.reviews * a.rating));
    }

    state.filtered = results;
    renderProducts();
    renderResultCount();
  }

  // ─── RENDER PRODUCTS ──────────────────────────────────────────────────────
  function renderProducts() {
    const container = document.getElementById('productsGrid');
    if (!container) return;

    if (state.filtered.length === 0) {
      container.innerHTML = `
        <div class="empty-state" style="grid-column:1/-1;text-align:center;padding:60px 20px;">
          <div style="font-size:64px;margin-bottom:16px;">🔍</div>
          <h3 style="color:#333;margin-bottom:8px;">Produk tidak ditemukan</h3>
          <p style="color:#888;">Coba kata kunci lain atau ubah filter pencarian</p>
        </div>`;
      return;
    }

    const start = (state.currentPage - 1) * state.itemsPerPage;
    const paginated = state.filtered.slice(start, start + state.itemsPerPage);

    container.innerHTML = paginated.map(product => renderProductCard(product)).join('');

    // Animate in
    requestAnimationFrame(() => {
      container.querySelectorAll('.product-card').forEach((card, i) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        setTimeout(() => {
          card.style.transition = 'all 0.3s ease';
          card.style.opacity = '1';
          card.style.transform = 'translateY(0)';
        }, i * 60);
      });
    });

    // Bind card events
    container.querySelectorAll('.btn-add-cart').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const id = parseInt(btn.dataset.id);
        addToCart(id);
        animateCartButton(btn);
      });
    });

    container.querySelectorAll('.btn-wishlist').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const id = parseInt(btn.dataset.id);
        toggleWishlist(id, btn);
      });
    });

    container.querySelectorAll('.product-card').forEach(card => {
      card.addEventListener('click', () => {
        const id = parseInt(card.dataset.id);
        openProductDetail(id);
      });
    });

    renderPagination();
  }

  function renderProductCard(product) {
    const isWishlisted = state.wishlist.includes(product.id);
    const discount = product.originalPrice
      ? Math.round((1 - product.price / product.originalPrice) * 100)
      : null;
    const inCart = state.cart.find(i => i.id === product.id);

    return `
      <div class="product-card" data-id="${product.id}" style="
        background:#fff;
        border-radius:20px;
        overflow:hidden;
        box-shadow:0 4px 20px rgba(0,0,0,0.08);
        cursor:pointer;
        transition:transform 0.3s ease, box-shadow 0.3s ease;
        position:relative;
      "
      onmouseenter="this.style.transform='translateY(-6px)';this.style.boxShadow='0 12px 40px rgba(0,0,0,0.15)'"
      onmouseleave="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 20px rgba(0,0,0,0.08)'"
      >
        <!-- Badge -->
        ${product.badge ? `<span style="
          position:absolute;top:12px;left:12px;z-index:2;
          background:${badgeColor(product.badge)};
          color:#fff;font-size:10px;font-weight:700;
          padding:4px 10px;border-radius:20px;
          font-family:'Poppins',sans-serif;letter-spacing:0.5px;
        ">${product.badge}</span>` : ''}

        <!-- Discount -->
        ${discount ? `<span style="
          position:absolute;top:12px;right:44px;z-index:2;
          background:#E53935;color:#fff;font-size:10px;font-weight:700;
          padding:4px 8px;border-radius:20px;font-family:'Poppins',sans-serif;
        ">-${discount}%</span>` : ''}

        <!-- Wishlist -->
        <button class="btn-wishlist" data-id="${product.id}" style="
          position:absolute;top:10px;right:10px;z-index:2;
          background:rgba(255,255,255,0.9);border:none;
          width:32px;height:32px;border-radius:50%;cursor:pointer;
          display:flex;align-items:center;justify-content:center;
          box-shadow:0 2px 8px rgba(0,0,0,0.1);
          color:${isWishlisted ? '#E53935' : '#ccc'};
          font-size:16px;transition:all 0.2s;
        ">
          ${isWishlisted ? '♥' : '♡'}
        </button>

        <!-- Image -->
        <div style="height:180px;overflow:hidden;background:#f8f6f0;">
          <img src="${product.image}" alt="${product.name}"
            style="width:100%;height:100%;object-fit:cover;transition:transform 0.4s ease;"
            loading="lazy"
            onerror="this.src='https://via.placeholder.com/300x180/FFF5E4/E08000?text=Product'"
          >
        </div>

        <!-- Info -->
        <div style="padding:14px;">
          <div style="font-size:10px;color:#E08000;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:4px;font-family:'Poppins',sans-serif;">
            ${categoryLabel(product.category)} ${product.brand ? '· ' + product.brand : ''}
          </div>
          <div style="font-size:14px;font-weight:600;color:#1a1a1a;line-height:1.3;margin-bottom:6px;font-family:'Poppins',sans-serif;
            display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
            ${product.name}
          </div>
          <div style="display:flex;align-items:center;gap:4px;margin-bottom:10px;">
            <span style="color:#f5a623;font-size:12px;">★</span>
            <span style="font-size:12px;color:#555;font-family:'Poppins',sans-serif;">${product.rating} (${product.reviews})</span>
          </div>
          <div style="display:flex;align-items:center;justify-content:space-between;">
            <div>
              <div style="font-size:16px;font-weight:700;color:#C4622D;font-family:'Poppins',sans-serif;">
                Rp ${formatNumber(product.price)}
              </div>
              ${product.originalPrice ? `<div style="font-size:11px;color:#aaa;text-decoration:line-through;font-family:'Poppins',sans-serif;">
                Rp ${formatNumber(product.originalPrice)}
              </div>` : ''}
            </div>
            <button class="btn-add-cart" data-id="${product.id}" style="
              background:${inCart ? '#4CAF50' : 'linear-gradient(135deg,#E08000,#C4622D)'};
              color:#fff;border:none;
              width:36px;height:36px;border-radius:12px;
              cursor:pointer;font-size:18px;
              display:flex;align-items:center;justify-content:center;
              transition:all 0.2s;box-shadow:0 4px 12px rgba(196,98,45,0.3);
            " title="${inCart ? 'In Cart' : 'Add to Cart'}">
              ${inCart ? '✓' : '+'}
            </button>
          </div>
        </div>
      </div>`;
  }

  // ─── PRODUCT DETAIL MODAL ─────────────────────────────────────────────────
  function openProductDetail(id) {
    const product = state.products.find(p => p.id === id);
    if (!product) return;

    state.selectedProduct = product;

    let modal = document.getElementById('productDetailModal');
    if (!modal) {
      modal = document.createElement('div');
      modal.id = 'productDetailModal';
      document.body.appendChild(modal);
    }

    const discount = product.originalPrice
      ? Math.round((1 - product.price / product.originalPrice) * 100)
      : null;

    modal.innerHTML = `
      <div style="
        position:fixed;inset:0;z-index:9999;
        background:rgba(0,0,0,0.5);backdrop-filter:blur(4px);
        display:flex;align-items:center;justify-content:center;
        padding:20px;animation:fadeIn 0.3s ease;
      " id="productDetailOverlay">
        <div style="
          background:#fff;border-radius:24px;
          max-width:480px;width:100%;
          max-height:90vh;overflow-y:auto;
          animation:slideUp 0.3s ease;
          box-shadow:0 20px 60px rgba(0,0,0,0.3);
        ">
          <!-- Header Image -->
          <div style="position:relative;height:240px;">
            <img src="${product.image}" alt="${product.name}"
              style="width:100%;height:100%;object-fit:cover;border-radius:24px 24px 0 0;"
              onerror="this.src='https://via.placeholder.com/480x240/FFF5E4/E08000?text=Product'"
            >
            <button onclick="PawCareShop.closeProductDetail()" style="
              position:absolute;top:16px;right:16px;
              background:rgba(255,255,255,0.9);border:none;
              width:36px;height:36px;border-radius:50%;
              cursor:pointer;font-size:18px;
              display:flex;align-items:center;justify-content:center;
              box-shadow:0 2px 8px rgba(0,0,0,0.2);
            ">×</button>
            ${product.badge ? `<span style="
              position:absolute;top:16px;left:16px;
              background:${badgeColor(product.badge)};color:#fff;
              font-size:11px;font-weight:700;padding:4px 12px;border-radius:20px;
              font-family:'Poppins',sans-serif;
            ">${product.badge}</span>` : ''}
          </div>

          <!-- Content -->
          <div style="padding:24px;">
            <div style="font-size:11px;color:#E08000;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:6px;font-family:'Poppins',sans-serif;">
              ${categoryLabel(product.category)} · ${product.brand || 'PawCare'}
            </div>
            <h2 style="font-size:20px;font-weight:700;color:#1a1a1a;margin:0 0 8px;font-family:'Poppins',sans-serif;">
              ${product.name}
            </h2>
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;">
              <div style="display:flex;gap:2px;">
                ${[1,2,3,4,5].map(s => `<span style="color:${s <= Math.round(product.rating) ? '#f5a623' : '#ddd'};font-size:16px;">★</span>`).join('')}
              </div>
              <span style="font-size:14px;color:#555;font-family:'Poppins',sans-serif;">${product.rating} · ${product.reviews} ulasan</span>
            </div>
            <p style="font-size:14px;color:#555;line-height:1.6;margin-bottom:16px;font-family:'Poppins',sans-serif;">
              ${product.description}
            </p>

            <!-- Specs -->
            <div style="background:#f8f6f0;border-radius:16px;padding:14px;margin-bottom:20px;display:flex;gap:16px;flex-wrap:wrap;">
              ${product.weight ? `<div style="font-size:13px;font-family:'Poppins',sans-serif;"><span style="color:#888;">Berat:</span> <strong>${product.weight}</strong></div>` : ''}
              ${product.size ? `<div style="font-size:13px;font-family:'Poppins',sans-serif;"><span style="color:#888;">Ukuran:</span> <strong>${product.size}</strong></div>` : ''}
              <div style="font-size:13px;font-family:'Poppins',sans-serif;"><span style="color:#888;">Stok:</span> <strong>${product.stock} tersisa</strong></div>
            </div>

            <!-- Price & Add to Cart -->
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
              <div>
                <div style="font-size:24px;font-weight:700;color:#C4622D;font-family:'Poppins',sans-serif;">
                  Rp ${formatNumber(product.price)}
                </div>
                ${product.originalPrice ? `
                  <div style="display:flex;align-items:center;gap:8px;">
                    <span style="font-size:13px;color:#aaa;text-decoration:line-through;font-family:'Poppins',sans-serif;">Rp ${formatNumber(product.originalPrice)}</span>
                    <span style="font-size:12px;background:#FFEBEE;color:#E53935;padding:2px 8px;border-radius:20px;font-weight:600;font-family:'Poppins',sans-serif;">-${discount}%</span>
                  </div>
                ` : ''}
              </div>
              <button onclick="PawCareShop.addToCartFromModal(${product.id})" style="
                background:linear-gradient(135deg,#E08000,#C4622D);
                color:#fff;border:none;
                padding:14px 28px;border-radius:16px;
                font-size:15px;font-weight:600;cursor:pointer;
                font-family:'Poppins',sans-serif;
                box-shadow:0 6px 20px rgba(196,98,45,0.35);
                transition:all 0.2s;
              "
              onmouseenter="this.style.transform='scale(1.03)'"
              onmouseleave="this.style.transform='scale(1)'">
                🛒 Tambah ke Keranjang
              </button>
            </div>
          </div>
        </div>
      </div>`;

    // Close on overlay click
    document.getElementById('productDetailOverlay').addEventListener('click', (e) => {
      if (e.target.id === 'productDetailOverlay') closeProductDetail();
    });
  }

  function closeProductDetail() {
    const modal = document.getElementById('productDetailModal');
    if (modal) {
      modal.innerHTML = '';
    }
  }

  function addToCartFromModal(id) {
    addToCart(id);
    closeProductDetail();
    showToast('Produk ditambahkan ke keranjang! 🛒');
  }

  // ─── CART ─────────────────────────────────────────────────────────────────
  function addToCart(id) {
    const product = state.products.find(p => p.id === id);
    if (!product) return;

    const existing = state.cart.find(i => i.id === id);
    if (existing) {
      existing.qty = Math.min(existing.qty + 1, product.stock);
    } else {
      state.cart.push({ id, qty: 1, price: product.price, name: product.name, image: product.image });
    }

    saveCart();
    renderCartBadge();
    renderProducts(); // refresh button state

    if (!document.querySelector('.cart-page')) {
      showToast(`${product.name} ditambahkan ke keranjang! 🛒`);
    }
  }

  function removeFromCart(id) {
    state.cart = state.cart.filter(i => i.id !== id);
    saveCart();
    renderCartBadge();
    if (document.querySelector('.cart-page')) renderCartPage();
  }

  function updateCartQty(id, qty) {
    const item = state.cart.find(i => i.id === id);
    if (item) {
      item.qty = Math.max(1, qty);
      saveCart();
      if (document.querySelector('.cart-page')) renderCartPage();
    }
  }

  function saveCart() {
    localStorage.setItem('pawcare_cart', JSON.stringify(state.cart));
  }

  function getCartTotal() {
    return state.cart.reduce((sum, item) => sum + item.price * item.qty, 0);
  }

  function renderCartBadge() {
    const badge = document.getElementById('cartBadge');
    const total = state.cart.reduce((sum, i) => sum + i.qty, 0);
    if (badge) {
      badge.textContent = total;
      badge.style.display = total > 0 ? 'flex' : 'none';
    }
  }

  function renderCartPage() {
    const container = document.getElementById('cartContainer');
    if (!container) return;

    if (state.cart.length === 0) {
      container.innerHTML = `
        <div style="text-align:center;padding:80px 20px;">
          <div style="font-size:80px;margin-bottom:20px;">🛒</div>
          <h2 style="color:#333;font-family:'Poppins',sans-serif;margin-bottom:8px;">Keranjang Kosong</h2>
          <p style="color:#888;font-family:'Poppins',sans-serif;margin-bottom:24px;">Belum ada produk di keranjang Anda</p>
          <a href="shop.php" style="
            background:linear-gradient(135deg,#E08000,#C4622D);
            color:#fff;text-decoration:none;
            padding:14px 28px;border-radius:16px;
            font-weight:600;font-family:'Poppins',sans-serif;
          ">Mulai Belanja</a>
        </div>`;
      return;
    }

    container.innerHTML = `
      <div style="display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start;">
        <!-- Cart Items -->
        <div>
          ${state.cart.map(item => {
            const product = state.products.find(p => p.id === item.id);
            return `
              <div style="
                background:#fff;border-radius:20px;padding:20px;
                margin-bottom:16px;
                box-shadow:0 4px 20px rgba(0,0,0,0.06);
                display:flex;gap:16px;align-items:center;
              ">
                <img src="${item.image}" alt="${item.name}"
                  style="width:80px;height:80px;object-fit:cover;border-radius:14px;flex-shrink:0;"
                  onerror="this.src='https://via.placeholder.com/80/FFF5E4/E08000?text=P'"
                >
                <div style="flex:1;min-width:0;">
                  <div style="font-size:15px;font-weight:600;color:#1a1a1a;font-family:'Poppins',sans-serif;margin-bottom:4px;
                    white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${item.name}</div>
                  <div style="font-size:16px;font-weight:700;color:#C4622D;font-family:'Poppins',sans-serif;">
                    Rp ${formatNumber(item.price)}
                  </div>
                </div>
                <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
                  <button onclick="PawCareShop.updateCartQty(${item.id}, ${item.qty - 1})" style="
                    width:32px;height:32px;border-radius:10px;border:2px solid #e0e0e0;
                    background:#fff;cursor:pointer;font-size:18px;
                    display:flex;align-items:center;justify-content:center;
                  ">−</button>
                  <span style="font-size:16px;font-weight:600;font-family:'Poppins',sans-serif;min-width:24px;text-align:center;">${item.qty}</span>
                  <button onclick="PawCareShop.updateCartQty(${item.id}, ${item.qty + 1})" style="
                    width:32px;height:32px;border-radius:10px;
                    background:linear-gradient(135deg,#E08000,#C4622D);
                    color:#fff;border:none;cursor:pointer;font-size:18px;
                    display:flex;align-items:center;justify-content:center;
                  ">+</button>
                  <button onclick="PawCareShop.removeFromCart(${item.id})" style="
                    width:32px;height:32px;border-radius:10px;border:none;
                    background:#FFEBEE;color:#E53935;cursor:pointer;font-size:16px;
                    display:flex;align-items:center;justify-content:center;margin-left:4px;
                  ">🗑</button>
                </div>
              </div>`;
          }).join('')}
        </div>

        <!-- Order Summary -->
        <div style="background:#fff;border-radius:20px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,0.06);position:sticky;top:90px;">
          <h3 style="font-family:'Poppins',sans-serif;font-size:18px;font-weight:700;color:#1a1a1a;margin:0 0 20px;">
            Ringkasan Pesanan
          </h3>
          <div style="display:flex;justify-content:space-between;margin-bottom:12px;font-family:'Poppins',sans-serif;font-size:14px;">
            <span style="color:#666;">Subtotal (${state.cart.reduce((s,i) => s+i.qty,0)} item)</span>
            <span style="font-weight:600;">Rp ${formatNumber(getCartTotal())}</span>
          </div>
          <div style="display:flex;justify-content:space-between;margin-bottom:12px;font-family:'Poppins',sans-serif;font-size:14px;">
            <span style="color:#666;">Ongkos Kirim</span>
            <span style="color:#4CAF50;font-weight:600;">GRATIS</span>
          </div>
          <div style="display:flex;justify-content:space-between;margin-bottom:20px;font-family:'Poppins',sans-serif;font-size:14px;">
            <span style="color:#666;">Pajak (11%)</span>
            <span style="font-weight:600;">Rp ${formatNumber(Math.round(getCartTotal() * 0.11))}</span>
          </div>
          <div style="height:1px;background:#f0f0f0;margin-bottom:20px;"></div>
          <div style="display:flex;justify-content:space-between;margin-bottom:24px;font-family:'Poppins',sans-serif;">
            <span style="font-size:16px;font-weight:700;color:#1a1a1a;">Total</span>
            <span style="font-size:18px;font-weight:700;color:#C4622D;">
              Rp ${formatNumber(Math.round(getCartTotal() * 1.11))}
            </span>
          </div>
          <a href="checkout.php" style="
            display:block;text-align:center;text-decoration:none;
            background:linear-gradient(135deg,#E08000,#C4622D);
            color:#fff;padding:16px;border-radius:16px;
            font-size:16px;font-weight:700;font-family:'Poppins',sans-serif;
            box-shadow:0 6px 20px rgba(196,98,45,0.35);
            transition:transform 0.2s;
          "
          onmouseenter="this.style.transform='scale(1.02)'"
          onmouseleave="this.style.transform='scale(1)'">
            Checkout Sekarang →
          </a>
        </div>
      </div>`;
  }

  // ─── CHECKOUT ─────────────────────────────────────────────────────────────
  function renderCheckoutPage() {
    const container = document.getElementById('checkoutContainer');
    if (!container) return;

    const subtotal = getCartTotal();
    const tax = Math.round(subtotal * 0.11);
    const total = subtotal + tax;

    container.innerHTML = `
      <div style="display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start;">
        <!-- Left: Delivery & Payment -->
        <div>
          <!-- Delivery Info -->
          <div style="background:#fff;border-radius:20px;padding:24px;margin-bottom:20px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
            <h3 style="font-family:'Poppins',sans-serif;font-weight:700;margin:0 0 20px;font-size:16px;">
              📍 Informasi Pengiriman
            </h3>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
              <div>
                <label style="font-family:'Poppins',sans-serif;font-size:13px;color:#555;display:block;margin-bottom:6px;">Nama Penerima</label>
                <input type="text" placeholder="Nama lengkap" value="Gusmadut" style="
                  width:100%;padding:12px 16px;border:2px solid #f0f0f0;border-radius:12px;
                  font-family:'Poppins',sans-serif;font-size:14px;outline:none;box-sizing:border-box;
                  transition:border-color 0.2s;
                " onfocus="this.style.borderColor='#E08000'" onblur="this.style.borderColor='#f0f0f0'">
              </div>
              <div>
                <label style="font-family:'Poppins',sans-serif;font-size:13px;color:#555;display:block;margin-bottom:6px;">No. HP</label>
                <input type="text" placeholder="+62..." value="+62 812-3456-7890" style="
                  width:100%;padding:12px 16px;border:2px solid #f0f0f0;border-radius:12px;
                  font-family:'Poppins',sans-serif;font-size:14px;outline:none;box-sizing:border-box;
                " onfocus="this.style.borderColor='#E08000'" onblur="this.style.borderColor='#f0f0f0'">
              </div>
            </div>
            <div style="margin-top:16px;">
              <label style="font-family:'Poppins',sans-serif;font-size:13px;color:#555;display:block;margin-bottom:6px;">Alamat Lengkap</label>
              <textarea placeholder="Jl. Contoh No. 123, Kota..." style="
                width:100%;padding:12px 16px;border:2px solid #f0f0f0;border-radius:12px;
                font-family:'Poppins',sans-serif;font-size:14px;outline:none;box-sizing:border-box;
                height:80px;resize:none;
              " onfocus="this.style.borderColor='#E08000'" onblur="this.style.borderColor='#f0f0f0'">Jl. Melati No. 123, Kel. Kebon Jeruk, Jakarta Barat, 11530</textarea>
            </div>
          </div>

          <!-- Payment Method -->
          <div style="background:#fff;border-radius:20px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
            <h3 style="font-family:'Poppins',sans-serif;font-weight:700;margin:0 0 20px;font-size:16px;">
              💳 Metode Pembayaran
            </h3>
            <!-- E-Wallet -->
            <div style="margin-bottom:16px;">
              <div style="font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;color:#555;margin-bottom:10px;display:flex;align-items:center;justify-content:space-between;cursor:pointer;"
                onclick="togglePaymentGroup('ewallet')">
                E-Wallet <span id="ewalletArrow">▲</span>
              </div>
              <div id="ewalletGroup" style="display:grid;grid-template-columns:repeat(2,1fr);gap:10px;">
                ${['QRIS','GoPay','DANA','OVO'].map((m,i) => `
                  <label style="
                    display:flex;align-items:center;gap:10px;
                    padding:12px 16px;border-radius:14px;cursor:pointer;
                    border:2px solid ${i===0?'#E08000':'#f0f0f0'};
                    background:${i===0?'#FFF5E4':'#fff'};
                    transition:all 0.2s;
                  " onclick="selectPayment(this)">
                    <input type="radio" name="payment" value="${m}" ${i===0?'checked':''} style="display:none;">
                    <span style="font-size:20px;">${['📱','🟢','🔵','🟣'][i]}</span>
                    <span style="font-family:'Poppins',sans-serif;font-size:14px;font-weight:600;">${m}</span>
                  </label>`).join('')}
              </div>
            </div>
            <!-- Virtual Account -->
            <div>
              <div style="font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;color:#555;margin-bottom:10px;display:flex;align-items:center;justify-content:space-between;cursor:pointer;"
                onclick="togglePaymentGroup('va')">
                Virtual Account <span id="vaArrow">▲</span>
              </div>
              <div id="vaGroup" style="display:grid;grid-template-columns:repeat(2,1fr);gap:10px;">
                ${['BCA Virtual Account','Mandiri Virtual Account'].map(m => `
                  <label style="
                    display:flex;align-items:center;gap:10px;
                    padding:12px 16px;border-radius:14px;cursor:pointer;
                    border:2px solid #f0f0f0;background:#fff;transition:all 0.2s;
                  " onclick="selectPayment(this)">
                    <input type="radio" name="payment" value="${m}" style="display:none;">
                    <span style="font-size:20px;">🏦</span>
                    <span style="font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;">${m}</span>
                  </label>`).join('')}
              </div>
            </div>
          </div>
        </div>

        <!-- Right: Summary -->
        <div style="background:#fff;border-radius:20px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,0.06);position:sticky;top:90px;">
          <h3 style="font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;margin:0 0 20px;">
            Ringkasan Pesanan
          </h3>
          ${state.cart.map(item => `
            <div style="display:flex;gap:12px;align-items:center;margin-bottom:12px;">
              <img src="${item.image}" style="width:48px;height:48px;border-radius:10px;object-fit:cover;"
                onerror="this.src='https://via.placeholder.com/48/FFF5E4/E08000?text=P'">
              <div style="flex:1;min-width:0;">
                <div style="font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;
                  white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${item.name}</div>
                <div style="font-family:'Poppins',sans-serif;font-size:12px;color:#888;">x${item.qty}</div>
              </div>
              <div style="font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;color:#C4622D;flex-shrink:0;">
                Rp ${formatNumber(item.price * item.qty)}
              </div>
            </div>`).join('')}
          <div style="height:1px;background:#f0f0f0;margin:16px 0;"></div>
          <div style="display:flex;justify-content:space-between;margin-bottom:8px;font-family:'Poppins',sans-serif;font-size:13px;">
            <span style="color:#666;">Subtotal</span><span>Rp ${formatNumber(subtotal)}</span>
          </div>
          <div style="display:flex;justify-content:space-between;margin-bottom:8px;font-family:'Poppins',sans-serif;font-size:13px;">
            <span style="color:#666;">Pajak (11%)</span><span>Rp ${formatNumber(tax)}</span>
          </div>
          <div style="display:flex;justify-content:space-between;margin-bottom:8px;font-family:'Poppins',sans-serif;font-size:13px;">
            <span style="color:#666;">Ongkir</span><span style="color:#4CAF50;font-weight:600;">GRATIS</span>
          </div>
          <div style="height:1px;background:#f0f0f0;margin:16px 0;"></div>
          <div style="display:flex;justify-content:space-between;margin-bottom:24px;font-family:'Poppins',sans-serif;">
            <span style="font-weight:700;font-size:15px;">Total</span>
            <span style="font-weight:700;font-size:17px;color:#C4622D;">Rp ${formatNumber(total)}</span>
          </div>
          <button onclick="PawCareShop.processCheckout()" style="
            width:100%;padding:16px;border-radius:16px;border:none;
            background:linear-gradient(135deg,#E08000,#C4622D);
            color:#fff;font-size:16px;font-weight:700;cursor:pointer;
            font-family:'Poppins',sans-serif;
            box-shadow:0 6px 20px rgba(196,98,45,0.35);
          ">Bayar Sekarang</button>
          <p style="font-family:'Poppins',sans-serif;font-size:11px;color:#888;text-align:center;margin-top:12px;">
            Dengan menekan tombol di atas, Anda menyetujui <a href="#" style="color:#E08000;">Syarat & Ketentuan</a> PawCare
          </p>
        </div>
      </div>`;
  }

  function processCheckout() {
    // Save order to localStorage
    const orders = JSON.parse(localStorage.getItem('pawcare_orders') || '[]');
    const newOrder = {
      id: 'ORD-' + Math.random().toString(36).substr(2, 6).toUpperCase(),
      items: [...state.cart],
      total: Math.round(getCartTotal() * 1.11),
      status: 'processing',
      date: new Date().toISOString(),
      estimatedDelivery: new Date(Date.now() + 3 * 24 * 60 * 60 * 1000).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }),
    };
    orders.unshift(newOrder);
    localStorage.setItem('pawcare_orders', JSON.stringify(orders));

    // Clear cart
    state.cart = [];
    saveCart();
    renderCartBadge();

    // Redirect to success
    window.location.href = 'payment.php?status=success&order=' + newOrder.id;
  }

  // ─── ORDER HISTORY ────────────────────────────────────────────────────────
  function renderOrderHistory() {
    const container = document.getElementById('orderHistoryContainer');
    if (!container) return;

    const orders = JSON.parse(localStorage.getItem('pawcare_orders') || '[]');

    if (orders.length === 0) {
      container.innerHTML = `
        <div style="text-align:center;padding:80px 20px;">
          <div style="font-size:80px;margin-bottom:20px;">📦</div>
          <h2 style="font-family:'Poppins',sans-serif;margin-bottom:8px;">Belum ada pesanan</h2>
          <p style="color:#888;font-family:'Poppins',sans-serif;margin-bottom:24px;">Mulai belanja untuk melihat riwayat pesanan</p>
          <a href="shop.php" style="
            background:linear-gradient(135deg,#E08000,#C4622D);
            color:#fff;text-decoration:none;
            padding:14px 28px;border-radius:16px;
            font-weight:600;font-family:'Poppins',sans-serif;
          ">Belanja Sekarang</a>
        </div>`;
      return;
    }

    container.innerHTML = orders.map(order => {
      const statusConfig = {
        processing: { label: 'Diproses', color: '#FF9800', bg: '#FFF3E0' },
        shipped: { label: 'Dikirim', color: '#2196F3', bg: '#E3F2FD' },
        delivered: { label: 'Terkirim', color: '#4CAF50', bg: '#E8F5E9' },
        cancelled: { label: 'Dibatalkan', color: '#F44336', bg: '#FFEBEE' },
      };
      const s = statusConfig[order.status] || statusConfig.processing;
      return `
        <div style="
          background:#fff;border-radius:20px;padding:20px;
          margin-bottom:16px;box-shadow:0 4px 20px rgba(0,0,0,0.06);
        ">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:8px;">
            <div>
              <div style="font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;color:#1a1a1a;">#${order.id}</div>
              <div style="font-family:'Poppins',sans-serif;font-size:12px;color:#888;">${new Date(order.date).toLocaleDateString('id-ID', {day:'numeric',month:'long',year:'numeric'})}</div>
            </div>
            <span style="
              background:${s.bg};color:${s.color};
              font-size:13px;font-weight:600;font-family:'Poppins',sans-serif;
              padding:6px 14px;border-radius:20px;
            ">● ${s.label}</span>
          </div>
          <div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap;">
            ${order.items.slice(0,3).map(item => `
              <img src="${item.image}" style="width:56px;height:56px;border-radius:12px;object-fit:cover;"
                onerror="this.src='https://via.placeholder.com/56/FFF5E4/E08000?text=P'"
              >`).join('')}
            ${order.items.length > 3 ? `<div style="
              width:56px;height:56px;border-radius:12px;
              background:#f0f0f0;display:flex;align-items:center;justify-content:center;
              font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;color:#888;
            ">+${order.items.length - 3}</div>` : ''}
          </div>
          <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
            <div style="font-family:'Poppins',sans-serif;">
              <div style="font-size:12px;color:#888;margin-bottom:2px;">${order.items.length} produk · Total</div>
              <div style="font-size:16px;font-weight:700;color:#C4622D;">Rp ${formatNumber(order.total)}</div>
            </div>
            ${order.status === 'delivered' ? `
              <button style="
                background:linear-gradient(135deg,#E08000,#C4622D);
                color:#fff;border:none;padding:10px 20px;border-radius:12px;
                font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;cursor:pointer;
              ">Beli Lagi</button>` : ''}
          </div>
        </div>`;
    }).join('');
  }

  // ─── WISHLIST ─────────────────────────────────────────────────────────────
  function toggleWishlist(id, btn) {
    const idx = state.wishlist.indexOf(id);
    if (idx === -1) {
      state.wishlist.push(id);
      btn.textContent = '♥';
      btn.style.color = '#E53935';
      showToast('Ditambahkan ke wishlist ❤️');
    } else {
      state.wishlist.splice(idx, 1);
      btn.textContent = '♡';
      btn.style.color = '#ccc';
      showToast('Dihapus dari wishlist');
    }
    localStorage.setItem('pawcare_wishlist', JSON.stringify(state.wishlist));
  }

  // ─── CART DRAWER ──────────────────────────────────────────────────────────
  function openCartDrawer() {
    let drawer = document.getElementById('cartDrawer');
    if (!drawer) {
      drawer = document.createElement('div');
      drawer.id = 'cartDrawer';
      document.body.appendChild(drawer);
    }

    const total = getCartTotal();

    drawer.innerHTML = `
      <div style="
        position:fixed;inset:0;z-index:9998;
        background:rgba(0,0,0,0.4);backdrop-filter:blur(4px);
        animation:fadeIn 0.2s ease;
      " onclick="PawCareShop.closeCartDrawer()"></div>
      <div style="
        position:fixed;right:0;top:0;bottom:0;z-index:9999;
        width:380px;max-width:100vw;
        background:#fff;box-shadow:-8px 0 40px rgba(0,0,0,0.15);
        display:flex;flex-direction:column;
        animation:slideInRight 0.3s ease;
      ">
        <div style="padding:24px;border-bottom:1px solid #f0f0f0;display:flex;justify-content:space-between;align-items:center;">
          <h3 style="font-family:'Poppins',sans-serif;font-size:18px;font-weight:700;margin:0;">
            🛒 Keranjang (${state.cart.reduce((s,i)=>s+i.qty,0)})
          </h3>
          <button onclick="PawCareShop.closeCartDrawer()" style="
            background:none;border:none;font-size:24px;cursor:pointer;color:#888;
          ">×</button>
        </div>

        <div style="flex:1;overflow-y:auto;padding:20px;">
          ${state.cart.length === 0 ? `
            <div style="text-align:center;padding:40px;color:#888;font-family:'Poppins',sans-serif;">
              <div style="font-size:48px;margin-bottom:12px;">🛒</div>
              <p>Keranjang masih kosong</p>
            </div>` :
            state.cart.map(item => `
              <div style="display:flex;gap:12px;align-items:center;margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid #f9f9f9;">
                <img src="${item.image}" style="width:60px;height:60px;border-radius:12px;object-fit:cover;"
                  onerror="this.src='https://via.placeholder.com/60/FFF5E4/E08000?text=P'">
                <div style="flex:1;min-width:0;">
                  <div style="font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;
                    white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${item.name}</div>
                  <div style="font-family:'Poppins',sans-serif;font-size:13px;color:#C4622D;font-weight:600;">
                    Rp ${formatNumber(item.price * item.qty)}
                  </div>
                </div>
                <div style="display:flex;align-items:center;gap:6px;flex-shrink:0;">
                  <button onclick="PawCareShop.updateCartQty(${item.id},${item.qty-1})" style="
                    width:28px;height:28px;border-radius:8px;border:1px solid #e0e0e0;
                    background:#fff;cursor:pointer;font-size:16px;
                  ">−</button>
                  <span style="font-family:'Poppins',sans-serif;font-size:14px;font-weight:600;min-width:20px;text-align:center;">${item.qty}</span>
                  <button onclick="PawCareShop.updateCartQty(${item.id},${item.qty+1})" style="
                    width:28px;height:28px;border-radius:8px;
                    background:linear-gradient(135deg,#E08000,#C4622D);
                    color:#fff;border:none;cursor:pointer;font-size:16px;
                  ">+</button>
                </div>
              </div>`).join('')}
        </div>

        ${state.cart.length > 0 ? `
          <div style="padding:20px;border-top:1px solid #f0f0f0;">
            <div style="display:flex;justify-content:space-between;margin-bottom:16px;font-family:'Poppins',sans-serif;">
              <span style="font-size:16px;color:#666;">Total</span>
              <span style="font-size:18px;font-weight:700;color:#C4622D;">Rp ${formatNumber(total)}</span>
            </div>
            <a href="checkout.php" style="
              display:block;text-align:center;text-decoration:none;
              background:linear-gradient(135deg,#E08000,#C4622D);
              color:#fff;padding:16px;border-radius:16px;
              font-size:16px;font-weight:700;font-family:'Poppins',sans-serif;
            ">Checkout →</a>
          </div>` : ''}
      </div>`;
  }

  function closeCartDrawer() {
    const drawer = document.getElementById('cartDrawer');
    if (drawer) drawer.innerHTML = '';
  }

  // ─── PROMO SLIDER ─────────────────────────────────────────────────────────
  function initPromoSlider() {
    const slider = document.getElementById('promoSlider');
    if (!slider) return;

    const promos = [
      { title: 'Diskon 20% Pesanan Pertama!', code: 'PAWCARE20', color: 'linear-gradient(135deg,#E08000,#C4622D)' },
      { title: 'Gratis Ongkir Tanpa Minimum!', code: 'FREEONGKIR', color: 'linear-gradient(135deg,#4CAF50,#2E7D32)' },
      { title: 'Beli 2 Gratis 1 Snack!', code: 'BUY2FREE1', color: 'linear-gradient(135deg,#9C27B0,#6A1B9A)' },
    ];

    let current = 0;
    slider.innerHTML = promos.map((p, i) => `
      <div style="
        display:${i === 0 ? 'flex' : 'none'};
        background:${p.color};
        border-radius:20px;padding:20px 24px;
        align-items:center;justify-content:space-between;
        color:#fff;
      ">
        <div>
          <div style="font-family:'Poppins',sans-serif;font-size:18px;font-weight:700;margin-bottom:4px;">${p.title}</div>
          <div style="font-family:'Poppins',sans-serif;font-size:13px;opacity:0.85;">Gunakan kode: <strong>${p.code}</strong></div>
        </div>
        <span style="font-size:32px;">🐾</span>
      </div>`).join('');

    setInterval(() => {
      const slides = slider.querySelectorAll('div');
      slides[current].style.display = 'none';
      current = (current + 1) % promos.length;
      slides[current].style.display = 'flex';
    }, 4000);
  }

  // ─── PAGINATION ───────────────────────────────────────────────────────────
  function renderPagination() {
    const container = document.getElementById('pagination');
    if (!container) return;

    const totalPages = Math.ceil(state.filtered.length / state.itemsPerPage);
    if (totalPages <= 1) { container.innerHTML = ''; return; }

    let html = '';
    for (let i = 1; i <= totalPages; i++) {
      html += `<button onclick="PawCareShop.goToPage(${i})" style="
        width:36px;height:36px;border-radius:10px;border:2px solid ${i === state.currentPage ? '#E08000' : '#e0e0e0'};
        background:${i === state.currentPage ? 'linear-gradient(135deg,#E08000,#C4622D)' : '#fff'};
        color:${i === state.currentPage ? '#fff' : '#555'};
        font-family:'Poppins',sans-serif;font-size:14px;font-weight:600;cursor:pointer;
        transition:all 0.2s;margin:0 3px;
      ">${i}</button>`;
    }
    container.innerHTML = `<div style="display:flex;justify-content:center;align-items:center;padding:24px 0;">${html}</div>`;
  }

  function goToPage(page) {
    state.currentPage = page;
    renderProducts();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function renderResultCount() {
    const el = document.getElementById('resultCount');
    if (el) {
      el.textContent = `${state.filtered.length} produk ditemukan`;
    }
  }

  // ─── HELPERS ─────────────────────────────────────────────────────────────
  function formatNumber(n) {
    return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function categoryLabel(cat) {
    const map = { food: 'Dog Food', snack: 'Dog Snack', toy: 'Dog Toy', accessories: 'Accessories' };
    return map[cat] || cat;
  }

  function badgeColor(badge) {
    const map = {
      'Best Seller': '#E08000',
      'Sale': '#E53935',
      'New': '#9C27B0',
      'Premium': '#C4622D',
      'Popular': '#2196F3',
      'Vet Approved': '#4CAF50',
      'Our Brand': '#00BCD4',
    };
    return map[badge] || '#888';
  }

  function animateCartButton(btn) {
    btn.textContent = '✓';
    btn.style.background = '#4CAF50';
    setTimeout(() => {
      btn.textContent = '+';
      btn.style.background = 'linear-gradient(135deg,#E08000,#C4622D)';
    }, 1500);
  }

  function showToast(msg) {
    let toast = document.getElementById('shopToast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'shopToast';
      document.body.appendChild(toast);
    }
    toast.textContent = msg;
    Object.assign(toast.style, {
      position: 'fixed', bottom: '80px', left: '50%',
      transform: 'translateX(-50%) translateY(0)',
      background: '#1a1a1a', color: '#fff',
      padding: '12px 24px', borderRadius: '20px',
      fontFamily: "'Poppins',sans-serif", fontSize: '14px',
      zIndex: '99999', boxShadow: '0 8px 30px rgba(0,0,0,0.2)',
      opacity: '1', transition: 'all 0.3s ease',
    });
    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => { toast.style.opacity = '0'; }, 2500);
  }

  function debounce(fn, delay) {
    let t;
    return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), delay); };
  }

  // Global helpers for inline onclick
  window.togglePaymentGroup = function(group) {
    const el = document.getElementById(group === 'ewallet' ? 'ewalletGroup' : 'vaGroup');
    const arrow = document.getElementById(group === 'ewallet' ? 'ewalletArrow' : 'vaArrow');
    if (el) {
      const hidden = el.style.display === 'none';
      el.style.display = hidden ? 'grid' : 'none';
      if (arrow) arrow.textContent = hidden ? '▲' : '▼';
    }
  };

  window.selectPayment = function(label) {
    document.querySelectorAll('[onclick="selectPayment(this)"]').forEach(l => {
      l.style.border = '2px solid #f0f0f0';
      l.style.background = '#fff';
    });
    label.style.border = '2px solid #E08000';
    label.style.background = '#FFF5E4';
  };

  // ─── PUBLIC API ───────────────────────────────────────────────────────────
  return {
    init,
    addToCart,
    removeFromCart,
    updateCartQty,
    toggleWishlist,
    openCartDrawer,
    closeCartDrawer,
    openProductDetail,
    closeProductDetail,
    addToCartFromModal,
    processCheckout,
    goToPage,
  };
})();

document.addEventListener('DOMContentLoaded', PawCareShop.init);