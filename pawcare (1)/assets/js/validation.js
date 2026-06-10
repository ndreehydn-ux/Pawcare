/**
 * PawCare - validation.js
 * Complete client-side validation library
 * Covers: Auth forms, Booking forms, Profile, Shop checkout, Payment
 */

const PawValidation = (() => {

    // ============================================================
    // CORE VALIDATORS
    // ============================================================

    const rules = {

        required(value) {
            const v = typeof value === 'string' ? value.trim() : String(value ?? '').trim();
            return v.length > 0;
        },

        minLength(value, min) {
            return String(value).trim().length >= min;
        },

        maxLength(value, max) {
            return String(value).trim().length <= max;
        },

        email(value) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(String(value).trim().toLowerCase());
        },

        phone(value) {
            // Indonesian phone format: 08xx, +628xx, 628xx
            const re = /^(\+62|62|0)8[1-9][0-9]{6,11}$/;
            return re.test(String(value).replace(/[\s\-]/g, ''));
        },

        password(value) {
            return String(value).length >= 6;
        },

        passwordStrong(value) {
            const v = String(value);
            return v.length >= 8
                && /[A-Z]/.test(v)
                && /[a-z]/.test(v)
                && /[0-9]/.test(v);
        },

        passwordMatch(value, confirmValue) {
            return value === confirmValue;
        },

        date(value) {
            if (!value) return false;
            const d = new Date(value);
            return !isNaN(d.getTime());
        },

        futureDate(value) {
            if (!rules.date(value)) return false;
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            return new Date(value) >= today;
        },

        time(value) {
            return /^([01]\d|2[0-3]):([0-5]\d)$/.test(String(value));
        },

        positiveInt(value) {
            const n = parseInt(value, 10);
            return !isNaN(n) && n > 0;
        },

        number(value) {
            return !isNaN(parseFloat(value)) && isFinite(value);
        },

        alphanumeric(value) {
            return /^[a-zA-Z0-9\s]+$/.test(String(value).trim());
        },

        noScript(value) {
            return !/<script[\s\S]*?>[\s\S]*?<\/script>/gi.test(String(value));
        },
    };

    // ============================================================
    // ERROR MESSAGES
    // ============================================================

    const messages = {
        required:       'Kolom ini wajib diisi.',
        minLength:      (min) => `Minimal ${min} karakter.`,
        maxLength:      (max) => `Maksimal ${max} karakter.`,
        email:          'Masukkan alamat email yang valid.',
        phone:          'Masukkan nomor telepon Indonesia yang valid (contoh: 081234567890).',
        password:       'Password minimal 6 karakter.',
        passwordStrong: 'Password minimal 8 karakter dengan huruf besar, kecil, dan angka.',
        passwordMatch:  'Password dan konfirmasi password tidak cocok.',
        date:           'Masukkan tanggal yang valid.',
        futureDate:     'Tanggal harus hari ini atau yang akan datang.',
        time:           'Masukkan waktu yang valid (HH:MM).',
        positiveInt:    'Harus berupa angka positif.',
        number:         'Harus berupa angka.',
        alphanumeric:   'Hanya boleh huruf dan angka.',
        noScript:       'Input tidak valid.',
        custom:         (msg) => msg,
    };

    // ============================================================
    // FIELD VALIDATION ENGINE
    // ============================================================

    /**
     * Validate a single field.
     * @param {string|HTMLElement} fieldOrSelector
     * @param {Array} fieldRules  [{ rule: 'required' }, { rule: 'minLength', param: 3 }, ...]
     * @param {string} [confirmValue] used only for passwordMatch
     * @returns {{ valid: boolean, error: string }}
     */
    function validateField(fieldOrSelector, fieldRules, confirmValue = null) {
        const el = typeof fieldOrSelector === 'string'
            ? document.querySelector(fieldOrSelector)
            : fieldOrSelector;

        if (!el) return { valid: true, error: '' };

        const value = el.type === 'checkbox' ? el.checked : el.value;

        for (const r of fieldRules) {
            let passed = true;
            let errorMsg = '';

            switch (r.rule) {
                case 'required':
                    passed = rules.required(value);
                    errorMsg = messages.required;
                    break;
                case 'minLength':
                    passed = rules.minLength(value, r.param);
                    errorMsg = messages.minLength(r.param);
                    break;
                case 'maxLength':
                    passed = rules.maxLength(value, r.param);
                    errorMsg = messages.maxLength(r.param);
                    break;
                case 'email':
                    passed = rules.email(value);
                    errorMsg = messages.email;
                    break;
                case 'phone':
                    passed = rules.phone(value);
                    errorMsg = messages.phone;
                    break;
                case 'password':
                    passed = rules.password(value);
                    errorMsg = messages.password;
                    break;
                case 'passwordStrong':
                    passed = rules.passwordStrong(value);
                    errorMsg = messages.passwordStrong;
                    break;
                case 'passwordMatch':
                    passed = rules.passwordMatch(value, confirmValue ?? r.param ?? '');
                    errorMsg = messages.passwordMatch;
                    break;
                case 'date':
                    passed = rules.date(value);
                    errorMsg = messages.date;
                    break;
                case 'futureDate':
                    passed = rules.futureDate(value);
                    errorMsg = messages.futureDate;
                    break;
                case 'time':
                    passed = rules.time(value);
                    errorMsg = messages.time;
                    break;
                case 'positiveInt':
                    passed = rules.positiveInt(value);
                    errorMsg = messages.positiveInt;
                    break;
                case 'noScript':
                    passed = rules.noScript(value);
                    errorMsg = messages.noScript;
                    break;
                case 'custom':
                    passed = r.validator(value);
                    errorMsg = r.message || messages.custom(r.message);
                    break;
            }

            if (!passed) {
                showFieldError(el, errorMsg);
                return { valid: false, error: errorMsg };
            }
        }

        clearFieldError(el);
        return { valid: true, error: '' };
    }

    // ============================================================
    // UI ERROR DISPLAY
    // ============================================================

    function showFieldError(el, message) {
        el.classList.add('is-invalid');
        el.classList.remove('is-valid');

        // Find or create error element
        let errEl = el.parentElement.querySelector('.field-error');
        if (!errEl) {
            errEl = document.createElement('span');
            errEl.className = 'field-error';
            el.parentElement.appendChild(errEl);
        }
        errEl.textContent = message;
        errEl.style.display = 'block';
    }

    function clearFieldError(el) {
        el.classList.remove('is-invalid');
        el.classList.add('is-valid');

        const errEl = el.parentElement?.querySelector('.field-error');
        if (errEl) {
            errEl.textContent = '';
            errEl.style.display = 'none';
        }
    }

    function clearAllErrors(formSelector) {
        const form = typeof formSelector === 'string'
            ? document.querySelector(formSelector)
            : formSelector;
        if (!form) return;

        form.querySelectorAll('.is-invalid').forEach(el => {
            el.classList.remove('is-invalid', 'is-valid');
        });
        form.querySelectorAll('.field-error').forEach(el => {
            el.textContent = '';
            el.style.display = 'none';
        });
    }

    function showFormError(formSelector, message) {
        const form = typeof formSelector === 'string'
            ? document.querySelector(formSelector)
            : formSelector;
        if (!form) return;

        let alertEl = form.querySelector('.form-alert-error');
        if (!alertEl) {
            alertEl = document.createElement('div');
            alertEl.className = 'form-alert form-alert-error';
            form.prepend(alertEl);
        }
        alertEl.textContent = message;
        alertEl.style.display = 'flex';
        alertEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function showFormSuccess(formSelector, message) {
        const form = typeof formSelector === 'string'
            ? document.querySelector(formSelector)
            : formSelector;
        if (!form) return;

        let alertEl = form.querySelector('.form-alert-success');
        if (!alertEl) {
            alertEl = document.createElement('div');
            alertEl.className = 'form-alert form-alert-success';
            form.prepend(alertEl);
        }
        alertEl.textContent = message;
        alertEl.style.display = 'flex';
    }

    // ============================================================
    // FORM SCHEMAS
    // ============================================================

    const schemas = {

        login: [
            { field: '#email',    rules: [{ rule: 'required' }, { rule: 'email' }] },
            { field: '#password', rules: [{ rule: 'required' }, { rule: 'password' }] },
        ],

        register: [
            { field: '#name',             rules: [{ rule: 'required' }, { rule: 'minLength', param: 2 }, { rule: 'maxLength', param: 50 }] },
            { field: '#email',            rules: [{ rule: 'required' }, { rule: 'email' }] },
            { field: '#phone',            rules: [{ rule: 'required' }, { rule: 'phone' }] },
            { field: '#password',         rules: [{ rule: 'required' }, { rule: 'password' }] },
            { field: '#confirm_password', rules: [{ rule: 'required' }, { rule: 'passwordMatch' }], confirmField: '#password' },
        ],

        forgotPassword: [
            { field: '#email', rules: [{ rule: 'required' }, { rule: 'email' }] },
        ],

        editProfile: [
            { field: '#name',  rules: [{ rule: 'required' }, { rule: 'minLength', param: 2 }] },
            { field: '#email', rules: [{ rule: 'required' }, { rule: 'email' }] },
            { field: '#phone', rules: [{ rule: 'required' }, { rule: 'phone' }] },
        ],

        bookingGrooming: [
            { field: '#groomer_id',  rules: [{ rule: 'required' }] },
            { field: '#package_id',  rules: [{ rule: 'required' }] },
            { field: '#date',        rules: [{ rule: 'required' }, { rule: 'futureDate' }] },
            { field: '#time_slot',   rules: [{ rule: 'required' }] },
        ],

        bookingWalking: [
            { field: '#pickup_location',    rules: [{ rule: 'required' }, { rule: 'minLength', param: 5 }] },
            { field: '#walking_destination',rules: [{ rule: 'required' }, { rule: 'minLength', param: 5 }] },
            { field: '#duration',           rules: [{ rule: 'required' }] },
        ],

        bookingHotel: [
            { field: '#hotel_id',   rules: [{ rule: 'required' }] },
            { field: '#room_type',  rules: [{ rule: 'required' }] },
            { field: '#check_in',   rules: [{ rule: 'required' }, { rule: 'futureDate' }] },
            { field: '#check_out',  rules: [{ rule: 'required' }, { rule: 'date' }] },
            { field: '#pet_name',   rules: [{ rule: 'required' }, { rule: 'minLength', param: 2 }] },
        ],

        bookingTaxi: [
            { field: '#pickup_location',  rules: [{ rule: 'required' }, { rule: 'minLength', param: 5 }] },
            { field: '#destination',      rules: [{ rule: 'required' }, { rule: 'minLength', param: 5 }] },
            { field: '#service_type',     rules: [{ rule: 'required' }] },
        ],

        savedAddress: [
            { field: '#label',   rules: [{ rule: 'required' }, { rule: 'minLength', param: 2 }] },
            { field: '#address', rules: [{ rule: 'required' }, { rule: 'minLength', param: 10 }] },
            { field: '#city',    rules: [{ rule: 'required' }] },
        ],

        checkout: [
            { field: '#shipping_address', rules: [{ rule: 'required' }, { rule: 'minLength', param: 10 }] },
            { field: '#payment_method',   rules: [{ rule: 'required' }] },
        ],

        review: [
            { field: '#rating', rules: [{ rule: 'required' }, { rule: 'positiveInt' }] },
            { field: '#review_text', rules: [{ rule: 'required' }, { rule: 'minLength', param: 10 }, { rule: 'maxLength', param: 500 }] },
        ],

        addStaff: [
            { field: '#staff_name',       rules: [{ rule: 'required' }, { rule: 'minLength', param: 2 }] },
            { field: '#staff_email',      rules: [{ rule: 'required' }, { rule: 'email' }] },
            { field: '#staff_phone',      rules: [{ rule: 'required' }, { rule: 'phone' }] },
            { field: '#staff_role',       rules: [{ rule: 'required' }] },
            { field: '#staff_experience', rules: [{ rule: 'required' }] },
        ],

        addProduct: [
            { field: '#product_name',     rules: [{ rule: 'required' }, { rule: 'minLength', param: 3 }] },
            { field: '#product_category', rules: [{ rule: 'required' }] },
            { field: '#product_price',    rules: [{ rule: 'required' }, { rule: 'positiveInt' }] },
            { field: '#product_stock',    rules: [{ rule: 'required' }, { rule: 'positiveInt' }] },
        ],
    };

    // ============================================================
    // FORM VALIDATION RUNNER
    // ============================================================

    /**
     * Validate an entire form using a schema name or custom schema array.
     * @param {string|Array} schemaNameOrArray
     * @param {HTMLElement|string} [formEl]  optional form element to scope queries
     * @returns {boolean} true if all fields pass
     */
    function validateForm(schemaNameOrArray, formEl = null) {
        const schema = typeof schemaNameOrArray === 'string'
            ? schemas[schemaNameOrArray]
            : schemaNameOrArray;

        if (!schema) {
            console.warn('PawValidation: unknown schema', schemaNameOrArray);
            return false;
        }

        let allValid = true;

        for (const entry of schema) {
            const el = formEl
                ? formEl.querySelector(entry.field)
                : document.querySelector(entry.field);

            if (!el) continue;

            // For passwordMatch, get confirm value from sibling field
            let confirmValue = null;
            if (entry.confirmField) {
                const confirmEl = formEl
                    ? formEl.querySelector(entry.confirmField)
                    : document.querySelector(entry.confirmField);
                confirmValue = confirmEl ? confirmEl.value : null;
            }

            const result = validateField(el, entry.rules, confirmValue);
            if (!result.valid) allValid = false;
        }

        return allValid;
    }

    // ============================================================
    // REAL-TIME INLINE VALIDATION
    // ============================================================

    /**
     * Attach blur/input listeners to a form schema for inline validation.
     * @param {string} schemaName
     * @param {HTMLElement|string} [formEl]
     */
    function attachInlineValidation(schemaName, formEl = null) {
        const schema = schemas[schemaName];
        if (!schema) return;

        schema.forEach(entry => {
            const el = formEl
                ? formEl.querySelector(entry.field)
                : document.querySelector(entry.field);
            if (!el) return;

            const run = () => {
                let confirmValue = null;
                if (entry.confirmField) {
                    const cEl = formEl
                        ? formEl.querySelector(entry.confirmField)
                        : document.querySelector(entry.confirmField);
                    confirmValue = cEl ? cEl.value : null;
                }
                validateField(el, entry.rules, confirmValue);
            };

            el.addEventListener('blur', run);
            el.addEventListener('input', () => {
                // Only clear errors on typing, don't validate until blur
                if (el.classList.contains('is-invalid')) run();
            });
        });
    }

    // ============================================================
    // SPECIFIC HELPERS
    // ============================================================

    /**
     * Validate hotel check-in / check-out pair.
     */
    function validateHotelDates(checkInSelector, checkOutSelector) {
        const checkInEl  = document.querySelector(checkInSelector);
        const checkOutEl = document.querySelector(checkOutSelector);
        if (!checkInEl || !checkOutEl) return true;

        const ci = new Date(checkInEl.value);
        const co = new Date(checkOutEl.value);

        if (!checkInEl.value) {
            showFieldError(checkInEl, messages.required);
            return false;
        }
        if (!checkOutEl.value) {
            showFieldError(checkOutEl, messages.required);
            return false;
        }
        if (co <= ci) {
            showFieldError(checkOutEl, 'Check-out harus setelah check-in.');
            return false;
        }

        clearFieldError(checkInEl);
        clearFieldError(checkOutEl);
        return true;
    }

    /**
     * Validate star rating selection (1-5).
     */
    function validateStarRating(value) {
        const n = parseInt(value, 10);
        return n >= 1 && n <= 5;
    }

    /**
     * Password strength meter.
     * @param {string} password
     * @returns {{ score: number, label: string, color: string }}
     */
    function passwordStrength(password) {
        let score = 0;
        if (password.length >= 6)  score++;
        if (password.length >= 10) score++;
        if (/[A-Z]/.test(password)) score++;
        if (/[0-9]/.test(password)) score++;
        if (/[^A-Za-z0-9]/.test(password)) score++;

        const levels = [
            { label: 'Sangat Lemah', color: '#ef4444' },
            { label: 'Lemah',        color: '#f97316' },
            { label: 'Sedang',       color: '#eab308' },
            { label: 'Kuat',         color: '#22c55e' },
            { label: 'Sangat Kuat',  color: '#16a34a' },
        ];

        return { score, ...levels[Math.min(score, 4)] };
    }

    /**
     * Attach password strength meter to an input.
     */
    function attachPasswordStrengthMeter(inputSelector, meterSelector) {
        const input = document.querySelector(inputSelector);
        const meter = document.querySelector(meterSelector);
        if (!input || !meter) return;

        input.addEventListener('input', () => {
            const { score, label, color } = passwordStrength(input.value);
            meter.innerHTML = `
                <div class="pw-meter-bar" style="width:${(score/5)*100}%; background:${color}; height:4px; border-radius:2px; transition:all .3s;"></div>
                <span class="pw-meter-label" style="color:${color}; font-size:11px;">${label}</span>
            `;
        });
    }

    // ============================================================
    // BOOKING DATE HELPERS
    // ============================================================

    /**
     * Returns minimum booking date string (today).
     */
    function getMinBookingDate() {
        return new Date().toISOString().split('T')[0];
    }

    /**
     * Returns max booking date (30 days from now).
     */
    function getMaxBookingDate(days = 30) {
        const d = new Date();
        d.setDate(d.getDate() + days);
        return d.toISOString().split('T')[0];
    }

    /**
     * Check if selected date is not a past date.
     */
    function isValidBookingDate(dateString) {
        if (!dateString) return false;
        const selected = new Date(dateString);
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        return selected >= today;
    }

    // ============================================================
    // PHONE FORMATTING
    // ============================================================

    function formatPhoneDisplay(phone) {
        const cleaned = String(phone).replace(/\D/g, '');
        if (cleaned.startsWith('62')) {
            return '+62 ' + cleaned.slice(2).replace(/(\d{3})(\d{4})(\d{4,5})/, '$1-$2-$3');
        }
        if (cleaned.startsWith('0')) {
            return cleaned.replace(/(\d{4})(\d{4})(\d{3,4})/, '$1-$2-$3');
        }
        return phone;
    }

    /**
     * Auto-format phone input as user types.
     */
    function attachPhoneFormatter(inputSelector) {
        const input = document.querySelector(inputSelector);
        if (!input) return;

        input.addEventListener('input', (e) => {
            let val = e.target.value.replace(/[^\d+]/g, '');
            if (val.length > 15) val = val.slice(0, 15);
            e.target.value = val;
        });
    }

    // ============================================================
    // CURRENCY INPUT FORMATTING
    // ============================================================

    function formatCurrency(value) {
        const num = parseInt(String(value).replace(/\D/g, ''), 10);
        if (isNaN(num)) return '';
        return 'Rp ' + num.toLocaleString('id-ID');
    }

    function parseCurrency(formatted) {
        return parseInt(String(formatted).replace(/[^\d]/g, ''), 10) || 0;
    }

    // ============================================================
    // EXPOSE PUBLIC API
    // ============================================================

    return {
        // Core
        rules,
        validateField,
        validateForm,
        attachInlineValidation,

        // UI
        showFieldError,
        clearFieldError,
        clearAllErrors,
        showFormError,
        showFormSuccess,

        // Schemas
        schemas,

        // Specific helpers
        validateHotelDates,
        validateStarRating,
        passwordStrength,
        attachPasswordStrengthMeter,

        // Date helpers
        getMinBookingDate,
        getMaxBookingDate,
        isValidBookingDate,

        // Formatters
        formatPhoneDisplay,
        attachPhoneFormatter,
        formatCurrency,
        parseCurrency,
    };

})();

// Expose globally
window.PawValidation = PawValidation;


// ============================================================
// AUTO-ATTACH: Inline validation on common forms
// ============================================================
document.addEventListener('DOMContentLoaded', () => {

    // Login form
    if (document.getElementById('form-login')) {
        PawValidation.attachInlineValidation('login', document.getElementById('form-login'));
        document.getElementById('form-login').addEventListener('submit', (e) => {
            if (!PawValidation.validateForm('login', document.getElementById('form-login'))) {
                e.preventDefault();
            }
        });
    }

    // Register form
    if (document.getElementById('form-register')) {
        PawValidation.attachInlineValidation('register', document.getElementById('form-register'));
        PawValidation.attachPasswordStrengthMeter('#password', '#password-strength-meter');
        PawValidation.attachPhoneFormatter('#phone');

        document.getElementById('form-register').addEventListener('submit', (e) => {
            if (!PawValidation.validateForm('register', document.getElementById('form-register'))) {
                e.preventDefault();
            }
        });
    }

    // Edit profile form
    if (document.getElementById('form-edit-profile')) {
        PawValidation.attachInlineValidation('editProfile', document.getElementById('form-edit-profile'));
        PawValidation.attachPhoneFormatter('#phone');

        document.getElementById('form-edit-profile').addEventListener('submit', (e) => {
            if (!PawValidation.validateForm('editProfile', document.getElementById('form-edit-profile'))) {
                e.preventDefault();
            }
        });
    }

    // Set min date on all date inputs
    const dateInputs = document.querySelectorAll('input[type="date"].booking-date');
    dateInputs.forEach(inp => {
        if (!inp.min) inp.min = PawValidation.getMinBookingDate();
        if (!inp.max) inp.max = PawValidation.getMaxBookingDate(60);
    });

    // Auto-format phone inputs
    document.querySelectorAll('input[type="tel"]').forEach(inp => {
        PawValidation.attachPhoneFormatter('#' + inp.id);
    });
});