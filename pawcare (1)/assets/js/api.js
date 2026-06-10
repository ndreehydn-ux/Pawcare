/**
 * PawCare - api.js
 * API Placeholder Layer
 * All functions simulate async responses using PHP Array data via AJAX.
 * Ready to swap fetch() URLs when real backend is connected.
 */

const PawAPI = (() => {

    // ============================================================
    // CONFIG
    // ============================================================

    const BASE_URL  = '/pawcare/api';
    const TIMEOUT   = 10000; // 10s

    // Default headers sent with every request
    const defaultHeaders = {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };

    // Read CSRF token from meta tag (set by PHP)
    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    // ============================================================
    // HTTP LAYER
    // ============================================================

    /**
     * Core fetch wrapper with timeout, error handling, and CSRF.
     */
    async function request(method, endpoint, body = null, extraHeaders = {}) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), TIMEOUT);

        const headers = {
            ...defaultHeaders,
            'X-CSRF-Token': getCsrfToken(),
            ...extraHeaders,
        };

        const options = {
            method: method.toUpperCase(),
            headers,
            credentials: 'same-origin',
            signal: controller.signal,
        };

        if (body && method !== 'GET') {
            options.body = body instanceof FormData ? body : JSON.stringify(body);
            if (body instanceof FormData) {
                delete headers['Content-Type']; // Let browser set multipart boundary
            }
        }

        try {
            const res = await fetch(`${BASE_URL}/${endpoint}`, options);
            clearTimeout(timer);

            if (!res.ok) {
                const err = await res.json().catch(() => ({ message: `HTTP ${res.status}` }));
                return { success: false, message: err.message || 'Terjadi kesalahan server.', data: null };
            }

            return await res.json();
        } catch (err) {
            clearTimeout(timer);
            if (err.name === 'AbortError') {
                return { success: false, message: 'Request timeout. Coba lagi.', data: null };
            }
            console.error('[PawAPI Error]', endpoint, err);
            return { success: false, message: 'Koneksi gagal. Periksa internet Anda.', data: null };
        }
    }

    const get    = (endpoint, params = {}) => {
        const qs = new URLSearchParams(params).toString();
        return request('GET', qs ? `${endpoint}?${qs}` : endpoint);
    };
    const post   = (endpoint, body) => request('POST',   endpoint, body);
    const put    = (endpoint, body) => request('PUT',    endpoint, body);
    const patch  = (endpoint, body) => request('PATCH',  endpoint, body);
    const del    = (endpoint)       => request('DELETE', endpoint);
    const upload = (endpoint, formData) => request('POST', endpoint, formData);

    // ============================================================
    // USER / AUTH
    // ============================================================

    const User = {
        /**
         * Login as customer.
         * @param {{ email: string, password: string, remember?: boolean }} payload
         */
        login(payload) {
            return post('user.php?action=login', payload);
        },

        /**
         * Login as admin.
         */
        adminLogin(payload) {
            return post('user.php?action=admin_login', payload);
        },

        /**
         * Register new customer.
         */
        register(payload) {
            return post('user.php?action=register', payload);
        },

        /**
         * Logout current user.
         */
        logout() {
            return post('user.php?action=logout', {});
        },

        /**
         * Send forgot-password email.
         */
        forgotPassword(email) {
            return post('user.php?action=forgot_password', { email });
        },

        /**
         * Fetch current user profile.
         */
        fetchProfile() {
            return get('profile.php?action=get');
        },

        /**
         * Update profile fields.
         * @param {{ name?: string, phone?: string, address?: string }} payload
         */
        updateProfile(payload) {
            return post('profile.php?action=update', payload);
        },

        /**
         * Upload profile avatar.
         * @param {FormData} formData
         */
        uploadAvatar(formData) {
            return upload('profile.php?action=upload_avatar', formData);
        },

        /**
         * Fetch saved addresses.
         */
        fetchAddresses() {
            return get('profile.php?action=addresses');
        },

        /**
         * Add a new saved address.
         */
        addAddress(payload) {
            return post('profile.php?action=add_address', payload);
        },

        /**
         * Delete a saved address.
         */
        deleteAddress(addressId) {
            return post('profile.php?action=delete_address', { id: addressId });
        },

        /**
         * Set default address.
         */
        setDefaultAddress(addressId) {
            return post('profile.php?action=set_default_address', { id: addressId });
        },
    };

    // ============================================================
    // BOOKING
    // ============================================================

    const Booking = {
        /**
         * Fetch all bookings for the logged-in customer.
         * @param {{ status?: string, type?: string, page?: number }} params
         */
        fetchAll(params = {}) {
            return get('booking.php?action=list', params);
        },

        /**
         * Fetch single booking detail.
         */
        fetchById(bookingId) {
            return get('booking.php?action=detail', { id: bookingId });
        },

        /**
         * Create a new grooming booking.
         */
        createGrooming(payload) {
            // payload: { groomer_id, package_id, date, time_slot, pet_name, notes? }
            return post('booking.php?action=create_grooming', payload);
        },

        /**
         * Create a new walking booking.
         */
        createWalking(payload) {
            // payload: { pickup, destination, duration, schedule, pet_name }
            return post('booking.php?action=create_walking', payload);
        },

        /**
         * Create a new hotel booking.
         */
        createHotel(payload) {
            // payload: { hotel_id, room_type, check_in, check_out, pet_name }
            return post('booking.php?action=create_hotel', payload);
        },

        /**
         * Create a new taxi booking.
         */
        createTaxi(payload) {
            // payload: { pickup, destination, service_type, pet_size, schedule? }
            return post('booking.php?action=create_taxi', payload);
        },

        /**
         * Cancel a booking.
         */
        cancel(bookingId, reason = '') {
            return post('booking.php?action=cancel', { id: bookingId, reason });
        },

        /**
         * Submit a review for a completed booking.
         */
        submitReview(bookingId, rating, reviewText, photo = null) {
            if (photo) {
                const fd = new FormData();
                fd.append('booking_id', bookingId);
                fd.append('rating', rating);
                fd.append('review', reviewText);
                fd.append('photo', photo);
                return upload('booking.php?action=submit_review', fd);
            }
            return post('booking.php?action=submit_review', {
                booking_id: bookingId, rating, review: reviewText
            });
        },

        /**
         * Fetch grooming queue status.
         */
        fetchGroomingQueue() {
            return get('booking.php?action=grooming_queue');
        },

        /**
         * Fetch hotel live camera token.
         */
        fetchHotelCamToken(bookingId) {
            return get('booking.php?action=hotel_cam', { booking_id: bookingId });
        },
    };

    // ============================================================
    // PRODUCT / SHOP
    // ============================================================

    const Product = {
        /**
         * Fetch product list.
         * @param {{ category?: string, search?: string, sort?: string, page?: number }} params
         */
        fetchAll(params = {}) {
            return get('product.php?action=list', params);
        },

        /**
         * Fetch single product detail.
         */
        fetchById(productId) {
            return get('product.php?action=detail', { id: productId });
        },

        /**
         * Search products.
         */
        search(query) {
            return get('product.php?action=search', { q: query });
        },

        /**
         * Toggle wishlist for a product.
         */
        toggleWishlist(productId) {
            return post('product.php?action=toggle_wishlist', { product_id: productId });
        },

        /**
         * Fetch wishlist.
         */
        fetchWishlist() {
            return get('product.php?action=wishlist');
        },

        /**
         * Add product to cart (server-side sync).
         */
        addToCart(productId, qty = 1) {
            return post('product.php?action=add_to_cart', { product_id: productId, qty });
        },

        /**
         * Get cart from server.
         */
        fetchCart() {
            return get('product.php?action=cart');
        },

        /**
         * Update cart item quantity.
         */
        updateCartItem(productId, qty) {
            return post('product.php?action=update_cart', { product_id: productId, qty });
        },

        /**
         * Remove item from cart.
         */
        removeCartItem(productId) {
            return post('product.php?action=remove_cart', { product_id: productId });
        },

        /**
         * Checkout cart.
         */
        checkout(payload) {
            // payload: { address_id, payment_method, notes? }
            return post('product.php?action=checkout', payload);
        },

        /**
         * Fetch order history.
         */
        fetchOrderHistory(params = {}) {
            return get('product.php?action=order_history', params);
        },

        /**
         * Fetch order detail.
         */
        fetchOrderById(orderId) {
            return get('product.php?action=order_detail', { id: orderId });
        },
    };

    // ============================================================
    // PAYMENT
    // ============================================================

    const Payment = {
        /**
         * Initiate payment for a booking or order.
         * @param {{ reference_id: string, type: 'booking'|'order', method: string, amount: number }} payload
         */
        initiate(payload) {
            return post('payment.php?action=initiate', payload);
        },

        /**
         * Check payment status.
         */
        checkStatus(paymentId) {
            return get('payment.php?action=status', { id: paymentId });
        },

        /**
         * Confirm payment (for VA / manual confirmation).
         */
        confirm(paymentId) {
            return post('payment.php?action=confirm', { payment_id: paymentId });
        },

        /**
         * Generate QRIS code for payment.
         */
        generateQris(amount, referenceId) {
            return post('payment.php?action=generate_qris', { amount, reference_id: referenceId });
        },

        /**
         * Fetch payment methods available.
         */
        fetchMethods() {
            return get('payment.php?action=methods');
        },
    };

    // ============================================================
    // ANALYTICS (Admin)
    // ============================================================

    const Analytics = {
        /**
         * Fetch dashboard overview stats.
         */
        fetchDashboard() {
            return get('analytics.php?action=dashboard');
        },

        /**
         * Fetch income report.
         * @param {{ period?: 'daily'|'weekly'|'monthly', date_from?: string, date_to?: string }} params
         */
        fetchIncomeReport(params = {}) {
            return get('analytics.php?action=income', params);
        },

        /**
         * Fetch service performance breakdown.
         */
        fetchServiceBreakdown(params = {}) {
            return get('analytics.php?action=services', params);
        },

        /**
         * Fetch top groomers ranking.
         */
        fetchTopGroomers() {
            return get('analytics.php?action=top_groomers');
        },

        /**
         * Fetch top walkers ranking.
         */
        fetchTopWalkers() {
            return get('analytics.php?action=top_walkers');
        },

        /**
         * Fetch revenue chart data.
         * @param {{ range?: '7d'|'30d'|'90d'|'1y' }} params
         */
        fetchRevenueChart(params = { range: '30d' }) {
            return get('analytics.php?action=revenue_chart', params);
        },
    };

    // ============================================================
    // ADMIN OPERATIONS
    // ============================================================

    const Admin = {
        // Grooming queue
        fetchGroomingQueue() {
            return get('booking.php?action=admin_grooming_queue');
        },

        assignGroomer(bookingId, groomerId) {
            return post('booking.php?action=assign_groomer', {
                booking_id: bookingId, groomer_id: groomerId
            });
        },

        updateGroomingStatus(bookingId, status) {
            return post('booking.php?action=update_grooming_status', {
                booking_id: bookingId, status
            });
        },

        // Walking
        fetchWalkingOrders() {
            return get('booking.php?action=admin_walking_orders');
        },

        assignWalker(bookingId, walkerId, time) {
            return post('booking.php?action=assign_walker', {
                booking_id: bookingId, walker_id: walkerId, time
            });
        },

        updateWalkingStatus(bookingId, status) {
            return post('booking.php?action=update_walking_status', {
                booking_id: bookingId, status
            });
        },

        // Hotel
        fetchHotelReservations() {
            return get('booking.php?action=admin_hotel');
        },

        checkInPet(bookingId) {
            return post('booking.php?action=hotel_checkin', { booking_id: bookingId });
        },

        checkOutPet(bookingId) {
            return post('booking.php?action=hotel_checkout', { booking_id: bookingId });
        },

        // Taxi
        fetchTaxiOrders() {
            return get('booking.php?action=admin_taxi');
        },

        assignDriver(bookingId, driverId) {
            return post('booking.php?action=assign_driver', {
                booking_id: bookingId, driver_id: driverId
            });
        },

        // Staff CRUD
        fetchStaff(params = {}) {
            return get('user.php?action=staff_list', params);
        },

        addStaff(payload) {
            return post('user.php?action=add_staff', payload);
        },

        updateStaff(staffId, payload) {
            return post('user.php?action=update_staff', { id: staffId, ...payload });
        },

        deleteStaff(staffId) {
            return post('user.php?action=delete_staff', { id: staffId });
        },

        // Product CRUD (Admin)
        addProduct(formData) {
            return upload('product.php?action=admin_add', formData);
        },

        updateProduct(productId, formData) {
            formData.append('product_id', productId);
            return upload('product.php?action=admin_update', formData);
        },

        deleteProduct(productId) {
            return post('product.php?action=admin_delete', { product_id: productId });
        },

        updateOrderStatus(orderId, status) {
            return post('product.php?action=update_order_status', { order_id: orderId, status });
        },

        // Settings
        updateSettings(payload) {
            return post('user.php?action=update_settings', payload);
        },
    };

    // ============================================================
    // GEOLOCATION HELPERS
    // ============================================================

    const Geo = {
        /**
         * Get browser geolocation as Promise.
         * @returns {Promise<{ lat: number, lng: number }>}
         */
        getCurrentPosition() {
            return new Promise((resolve, reject) => {
                if (!navigator.geolocation) {
                    reject(new Error('Geolocation tidak didukung browser ini.'));
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    (pos) => resolve({ lat: pos.coords.latitude, lng: pos.coords.longitude }),
                    (err) => reject(err),
                    { enableHighAccuracy: true, timeout: 8000 }
                );
            });
        },

        /**
         * Reverse geocode coordinates to address string.
         * Uses OpenStreetMap Nominatim (no API key needed).
         */
        async reverseGeocode(lat, lng) {
            try {
                const res = await fetch(
                    `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`,
                    { headers: { 'Accept-Language': 'id' } }
                );
                const data = await res.json();
                return data.display_name || `${lat}, ${lng}`;
            } catch {
                return `${lat}, ${lng}`;
            }
        },

        /**
         * Estimate distance between two lat/lng points (Haversine).
         * Returns km.
         */
        distance(lat1, lng1, lat2, lng2) {
            const R = 6371;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLng = (lng2 - lng1) * Math.PI / 180;
            const a =
                Math.sin(dLat / 2) ** 2 +
                Math.cos(lat1 * Math.PI / 180) *
                Math.cos(lat2 * Math.PI / 180) *
                Math.sin(dLng / 2) ** 2;
            return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        },
    };

    // ============================================================
    // LOADING STATE HELPERS
    // ============================================================

    /**
     * Wrap an async API call with loading state on a button.
     * @param {HTMLButtonElement} btn
     * @param {string} loadingText
     * @param {() => Promise<any>} fn
     */
    async function withLoading(btn, loadingText, fn) {
        if (!btn) return fn();
        const original = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<span class="btn-spinner"></span> ${loadingText}`;
        try {
            return await fn();
        } finally {
            btn.disabled = false;
            btn.innerHTML = original;
        }
    }

    /**
     * Show/hide global page loader.
     */
    function showLoader(show = true) {
        const loader = document.getElementById('page-loader');
        if (loader) loader.style.display = show ? 'flex' : 'none';
    }

    // ============================================================
    // TOAST NOTIFICATION
    // ============================================================

    /**
     * Show a toast notification.
     * @param {string} message
     * @param {'success'|'error'|'warning'|'info'} type
     * @param {number} duration  ms
     */
    function toast(message, type = 'info', duration = 3500) {
        // Reuse existing toast container or create one
        let container = document.getElementById('paw-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'paw-toast-container';
            container.style.cssText = `
                position: fixed; bottom: 90px; left: 50%; transform: translateX(-50%);
                z-index: 9999; display: flex; flex-direction: column; align-items: center; gap: 8px;
                pointer-events: none; width: 90%; max-width: 400px;
            `;
            document.body.appendChild(container);
        }

        const icons = { success: '✓', error: '✗', warning: '⚠', info: 'ℹ' };
        const colors = {
            success: '#22c55e',
            error:   '#ef4444',
            warning: '#f97316',
            info:    '#D97706',
        };

        const toast = document.createElement('div');
        toast.style.cssText = `
            background: #fff; border-left: 4px solid ${colors[type]};
            padding: 12px 16px; border-radius: 12px;
            box-shadow: 0 4px 24px rgba(0,0,0,.12);
            display: flex; align-items: center; gap: 10px;
            font-family: 'Poppins', sans-serif; font-size: 14px;
            color: #1a1a1a; pointer-events: auto;
            animation: toastIn .3s ease; width: 100%;
        `;
        toast.innerHTML = `
            <span style="color:${colors[type]};font-weight:700;font-size:16px;">${icons[type]}</span>
            <span>${message}</span>
        `;

        // Inject animation keyframes once
        if (!document.getElementById('paw-toast-style')) {
            const style = document.createElement('style');
            style.id = 'paw-toast-style';
            style.textContent = `
                @keyframes toastIn  { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:translateY(0); } }
                @keyframes toastOut { from { opacity:1; transform:translateY(0); }   to { opacity:0; transform:translateY(20px); } }
            `;
            document.head.appendChild(style);
        }

        container.appendChild(toast);

        setTimeout(() => {
            toast.style.animation = 'toastOut .3s ease forwards';
            setTimeout(() => toast.remove(), 300);
        }, duration);
    }

    // ============================================================
    // PUBLIC API
    // ============================================================

    return {
        // HTTP primitives
        get, post, put, patch, del, upload,

        // Domain modules
        User,
        Booking,
        Product,
        Payment,
        Analytics,
        Admin,
        Geo,

        // Utilities
        withLoading,
        showLoader,
        toast,
    };

})();

// Expose globally
window.PawAPI = PawAPI;


// ============================================================
// CONVENIENCE GLOBAL SHORTCUTS (match PHP helper names)
// ============================================================
window.fetchUser        = (params)  => PawAPI.User.fetchProfile(params);
window.fetchBooking     = (params)  => PawAPI.Booking.fetchAll(params);
window.fetchProduct     = (params)  => PawAPI.Product.fetchAll(params);
window.fetchProfile     = ()        => PawAPI.User.fetchProfile();
window.updateProfile    = (payload) => PawAPI.User.updateProfile(payload);
window.createBooking    = (type, p) => {
    const map = {
        grooming: PawAPI.Booking.createGrooming,
        walking:  PawAPI.Booking.createWalking,
        hotel:    PawAPI.Booking.createHotel,
        taxi:     PawAPI.Booking.createTaxi,
    };
    return (map[type] || PawAPI.Booking.createGrooming)(p);
};
window.cancelBooking    = (id, r)   => PawAPI.Booking.cancel(id, r);
window.fetchAnalytics   = ()        => PawAPI.Analytics.fetchDashboard();