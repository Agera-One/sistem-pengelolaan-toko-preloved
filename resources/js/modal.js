(function () {
    'use strict';

    document.addEventListener('submit', function (e) {
        const message = e.target.dataset ? e.target.dataset.confirm : null;

        if (message && !window.confirm(message)) {
            e.preventDefault();
        }
    });

    document.addEventListener('keydown', function (e) {
        const input = e.target;

        if (input.tagName === 'INPUT' && input.type === 'number') {
            if (e.ctrlKey || e.metaKey) return;

            const allowedKeys = ['Backspace', 'Tab', 'Enter', 'Delete', 'ArrowLeft', 'ArrowRight', 'Home', 'End'];
            if (allowedKeys.includes(e.key)) return;

            if (!/^[0-9]$/.test(e.key)) {
                e.preventDefault();
            }
        }
    });

    document.addEventListener('input', function (e) {
        const input = e.target;

        if (input.tagName === 'INPUT' && input.type === 'number') {
            if (input.value && !/^\d*$/.test(input.value)) {
                input.value = input.value.replace(/[^0-9]/g, '');
            }
        }
    });

    const ruleTests = {
        required: function (value) {
            return value.trim() !== '';
        },
        numeric: function (value) {
            if (value.trim() === '') return true;
            return !isNaN(value) && !isNaN(parseFloat(value));
        },
        string: function () {
            return true;
        },
        min: function (value, n, field) {
            if (value.trim() === '') return true;
            if (field && field.type === 'number') {
                return Number(value) >= Number(n);
            }
            return value.trim().length >= Number(n);
        },
        max: function (value, n, field) {
            if (value.trim() === '') return true;
            if (field && field.type === 'number') {
                return Number(value) <= Number(n);
            }
            return value.length <= Number(n);
        },
        gt: function (value, targetName, field) {
            if (value.trim() === '') return true;
            const form = field ? field.form : null;
            if (!form) return true;

            const targetField = form.querySelector('[name="' + targetName + '"]');
            if (!targetField || targetField.value.trim() === '') return true;

            return Number(value) > Number(targetField.value);
        }
    };

    const ruleMessages = {
        required: function (label) {
            return label + ' wajib diisi.';
        },
        numeric: function (label) {
            return label + ' harus berupa angka.';
        },
        string: function (label) {
            return label + ' harus berupa teks.';
        },
        min: function (label, n, field) {
            if (field && field.type === 'number') {
                return label + ' minimal bernilai ' + n + '.';
            }
            return label + ' minimal ' + n + ' karakter.';
        },
        max: function (label, n, field) {
            if (field && field.type === 'number') {
                return label + ' maksimal bernilai ' + n + '.';
            }
            return label + ' maksimal ' + n + ' karakter.';
        },
        gt: function (label, targetName, field) {
            const form = field ? field.form : null;
            let targetLabel = targetName;
            if (form) {
                const targetField = form.querySelector('[name="' + targetName + '"]');
                if (targetField && targetField.dataset.label) {
                    targetLabel = targetField.dataset.label;
                }
            }
            return label + ' harus lebih besar dari ' + targetLabel + '.';
        }
    };

    function setFieldError(field, message) {
        const errorEl = document.getElementById('err-' + field.id);

        if (message) {
            field.setAttribute('aria-invalid', 'true');
        } else {
            field.removeAttribute('aria-invalid');
        }

        if (errorEl) {
            errorEl.textContent = message;
            errorEl.hidden = !message;
        }
    }

    function validateField(field) {
        const rules = (field.dataset.rules || '').split('|').filter(Boolean);
        const label = field.dataset.label || field.name;
        let message = '';

        for (let i = 0; i < rules.length; i++) {
            const parts = rules[i].split(':');
            const name = parts[0];
            const param = parts[1];

            if (ruleTests[name] && !ruleTests[name](field.value, param, field)) {
                message = ruleMessages[name](label, param, field);
                break;
            }
        }

        setFieldError(field, message);
        return message === '';
    }

    function validateForm(form) {
        let firstInvalid = null;

        form.querySelectorAll('[data-rules]').forEach(function (field) {
            if (!validateField(field) && !firstInvalid) {
                firstInvalid = field;
            }
        });

        if (firstInvalid) firstInvalid.focus();

        return firstInvalid === null;
    }

    function clearErrors(form) {
        form.querySelectorAll('[data-rules]').forEach(function (field) {
            setFieldError(field, '');
        });
    }

    function openModal(dialog) {
        document.dispatchEvent(new CustomEvent('dropdown:close'));
        dialog.showModal();
        document.body.classList.add('overflow-hidden');
    }

    document.querySelectorAll('[data-modal-open]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openModal(document.getElementById(btn.dataset.modalOpen));
        });
    });

    const detailPriceFields = { hargaBeli: true, hargaJual: true };

    function formatRupiah(value) {
        const number = Number(value);

        if (value === '' || value === null || isNaN(number)) {
            return '-';
        }

        return 'Rp' + number.toLocaleString('id-ID');
    }

    function setupDetailOpen(btn) {
        btn.addEventListener('click', function () {
            const dialog = document.getElementById(btn.dataset.detailOpen);

            dialog.querySelectorAll('[data-detail]').forEach(function (el) {
                const key = el.dataset.detail;
                const camelKey = key.replace(/_([a-z])/g, function (m, c) { return c.toUpperCase(); });
                const rawValue = (btn.dataset[camelKey] || '').trim();

                if (detailPriceFields[camelKey]) {
                    el.textContent = formatRupiah(rawValue);
                    return;
                }

                let value = rawValue;
                if (value !== '' && (key === 'lingkar' || key === 'panjang')) {
                    value += ' cm';
                }

                el.textContent = value !== '' ? value : '-';
            });

            const initialEl = dialog.querySelector('[data-detail-initial]');
            if (initialEl) {
                const nama = (btn.dataset.nama || '').trim();
                initialEl.textContent = nama ? nama.charAt(0).toUpperCase() : '?';
            }

            const badge = dialog.querySelector('[data-detail-status-badge]');
            const dot = dialog.querySelector('[data-detail-status-dot]');

            if (badge && dot && btn.dataset.statusBadge) {
                badge.className = 'mt-2 inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ' + btn.dataset.statusBadge;
                dot.className = 'h-1.5 w-1.5 rounded-full ' + btn.dataset.statusDot;
            }

            openModal(dialog);
        });
    }

    function setupEditOpen(btn) {
        btn.addEventListener('click', function () {
            const dialog = document.getElementById(btn.dataset.editOpen);
            const form = dialog.querySelector('form');

            form.setAttribute('action', btn.dataset.action);

            form.querySelectorAll('[data-fill]').forEach(function (field) {
                field.value = btn.dataset[field.dataset.fill] || '';
            });

            openModal(dialog);
        });
    }

    function initDialogs() {
        document.querySelectorAll('[data-detail-open]').forEach(setupDetailOpen);
        document.querySelectorAll('[data-edit-open]').forEach(setupEditOpen);

        document.querySelectorAll('dialog').forEach(function (dialog) {
            const form = dialog.querySelector('form');

            dialog.querySelectorAll('[data-modal-close]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    dialog.close();
                });
            });

            dialog.addEventListener('click', function (e) {
                if (e.target === dialog) dialog.close();
            });

            dialog.addEventListener('close', function () {
                document.body.classList.remove('overflow-hidden');

                if (!form) return;

                form.reset();
                clearErrors(form);
                setLockedFields(dialog, false);

                const submit = form.querySelector('[type="submit"]');
                if (submit) submit.disabled = false;
            });

            if (!form) return;

            form.querySelectorAll('[data-rules]').forEach(function (field) {
                field.addEventListener('change', function () {
                    validateField(field);
                });

                field.addEventListener('input', function () {
                    if (field.hasAttribute('aria-invalid')) validateField(field);
                });
            });

            form.addEventListener('submit', function (e) {
                if (!validateForm(form)) {
                    e.preventDefault();
                    return;
                }

                const submit = form.querySelector('[type="submit"]');
                if (submit) submit.disabled = true;
            });
        });
    }

    function setLockedFields(dialog, locked) {
    }

    initDialogs();
})();
