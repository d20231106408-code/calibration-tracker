/* CalTrack — small progressive enhancements. The app works without JS;
   the server always re-validates and enforces every rule. */
(function () {
    'use strict';

    var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    function setError(input, message) {
        var field = input.closest('.field');
        if (!field) return;
        var slot = field.querySelector('.field__error');
        field.classList.toggle('has-error', !!message);
        if (message) {
            input.setAttribute('aria-invalid', 'true');
        } else {
            input.removeAttribute('aria-invalid');
        }
        if (slot) slot.textContent = message || '';
    }

    /* ---------- Confirmation dialog for Delete / Approve / Reject ---------- */
    var dialog = document.getElementById('confirm-dialog');
    var pendingForm = null;

    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        if (!form.matches || !form.matches('form[data-confirm]')) return;
        if (form.dataset.confirmed === '1') return;

        ev.preventDefault();
        var message = form.dataset.confirm;

        if (!dialog || typeof dialog.showModal !== 'function') {
            if (window.confirm(message)) {
                form.dataset.confirmed = '1';
                form.submit();
            }
            return;
        }

        pendingForm = form;
        document.getElementById('confirm-text').textContent = message;
        var ok = document.getElementById('confirm-ok');
        ok.textContent = form.dataset.confirmLabel || 'Confirm';
        ok.className = 'btn ' + (form.dataset.confirmTone === 'danger' ? 'btn--danger' : 'btn--primary');
        dialog.returnValue = '';
        dialog.showModal();
    });

    if (dialog) {
        dialog.addEventListener('close', function () {
            if (dialog.returnValue === 'ok' && pendingForm) {
                pendingForm.dataset.confirmed = '1';
                pendingForm.submit();
            }
            pendingForm = null;
        });
    }

    /* ---------- Dismissible flash messages ---------- */
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest('.alert__close');
        if (btn) btn.closest('.alert').remove();
    });

    /* ---------- Auto-submit status filter ---------- */
    document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
        el.addEventListener('change', function () { el.form.submit(); });
    });

    /* ---------- Login page ---------- */
    var loginForm = document.getElementById('login-form');
    if (loginForm) {
        var email = loginForm.querySelector('#email');
        var password = loginForm.querySelector('#password');

        email.addEventListener('blur', function () {
            var v = email.value.trim();
            if (v && !EMAIL_RE.test(v)) setError(email, 'Please enter a valid email address (e.g. name@example.com).');
        });
        email.addEventListener('input', function () { setError(email, ''); });
        password.addEventListener('input', function () { setError(password, ''); });

        loginForm.addEventListener('submit', function (ev) {
            var ok = true;
            var v = email.value.trim();
            if (!v) { setError(email, 'Email is required.'); ok = false; }
            else if (!EMAIL_RE.test(v)) { setError(email, 'Please enter a valid email address (e.g. name@example.com).'); ok = false; }
            if (!password.value) { setError(password, 'Password is required.'); ok = false; }
            if (!ok) ev.preventDefault();
        });

        document.querySelectorAll('.demo__fill').forEach(function (btn) {
            btn.addEventListener('click', function () {
                email.value = btn.dataset.email;
                password.value = btn.dataset.password;
                setError(email, '');
                setError(password, '');
                password.focus();
            });
        });
    }

    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.dataset.togglePassword);
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Hide' : 'Show';
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });

    /* ---------- Add / Edit record form ---------- */
    var recordForm = document.getElementById('record-form');
    if (recordForm) {
        var labels = {
            equipment_name: 'Equipment Name',
            equipment_id: 'Equipment ID',
            calibration_date: 'Calibration Date',
            calibration_result: 'Calibration Result'
        };
        var inputs = Object.keys(labels).map(function (name) { return recordForm.elements[name]; });

        inputs.forEach(function (input) {
            var evt = input.tagName === 'SELECT' || input.type === 'date' ? 'change' : 'input';
            input.addEventListener(evt, function () {
                if (input.value.trim()) setError(input, '');
            });
        });

        recordForm.addEventListener('submit', function (ev) {
            var firstBad = null;
            inputs.forEach(function (input) {
                if (!input.value.trim()) {
                    setError(input, labels[input.name] + ' is required.');
                    firstBad = firstBad || input;
                }
            });
            if (firstBad) {
                ev.preventDefault();
                firstBad.focus();
            }
        });
    }
})();
