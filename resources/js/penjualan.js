(function () {
    'use strict';

    const form = document.getElementById('form-penjualan');
    if (!form || !window.MoneyInput) return;

    const M = window.MoneyInput;
    const tbody = document.getElementById('item-rows');
    const template = document.getElementById('row-template');
    const itemError = document.getElementById('item-error');
    const btnSimpan = document.getElementById('btn-simpan');
    const ongkirInput = document.getElementById('ongkir');
    const ringkasanJumlah = document.getElementById('ringkasan-jumlah-barang');
    const ringkasanSubtotal = document.getElementById('ringkasan-subtotal');
    const ringkasanTotal = document.getElementById('ringkasan-total');

    let counter = 0;

    function field(row, name) {
        return row.querySelector('[data-field="' + name + '"]');
    }

    function rows() {
        return Array.from(tbody.querySelectorAll('[data-row]'));
    }

    function selectedOption(select) {
        return select.options[select.selectedIndex] || null;
    }

    function fillDetail(row, opt) {
        const d = opt && opt.value ? opt.dataset : null;
        field(row, 'kategori').value = d ? (d.kategori || '') : '';
        field(row, 'lingkar').value = d ? (d.lingkar || '') : '';
        field(row, 'panjang').value = d ? (d.panjang || '') : '';
        field(row, 'harga-beli').value = d && d.hargaBeli !== undefined && d.hargaBeli !== ''
            ? M.format(Number(d.hargaBeli))
            : '';
    }

    function addRow() {
        const html = template.innerHTML.replace(/__INDEX__/g, String(counter++));
        const holder = document.createElement('tbody');
        holder.innerHTML = html.trim();
        const row = holder.firstElementChild;

        tbody.appendChild(row);
        refreshOptions();
        recalc();
        return row;
    }

    function refreshOptions() {
        const chosen = {};
        rows().forEach(function (row) {
            const v = field(row, 'pakaian').value;
            if (v) chosen[v] = true;
        });
        rows().forEach(function (row) {
            const select = field(row, 'pakaian');
            Array.prototype.forEach.call(select.options, function (opt) {
                if (!opt.value) return;
                const taken = chosen[opt.value] && opt.value !== select.value;
                opt.disabled = taken;
                opt.hidden = taken;
            });
        });
    }

    function recalc() {
        let subtotal = 0;
        let jumlah = 0;
        rows().forEach(function (row) {
            if (field(row, 'pakaian').value) {
                jumlah++;
                subtotal += M.parse(field(row, 'harga-jual').value);
            }
        });
        const ongkir = M.parse(ongkirInput ? ongkirInput.value : '');
        if (ringkasanJumlah) ringkasanJumlah.textContent = String(jumlah);
        if (ringkasanSubtotal) ringkasanSubtotal.textContent = M.rupiah(subtotal);
        if (ringkasanTotal) ringkasanTotal.textContent = M.rupiah(subtotal + ongkir);
    }

    function setItemError(message) {
        itemError.textContent = message || '';
        itemError.classList.toggle('hidden', !message);
    }

    function setInvalid(el, invalid) {
        if (!el) return;
        if (invalid) {
            el.setAttribute('aria-invalid', 'true');
        } else {
            el.removeAttribute('aria-invalid');
        }
    }

    function setFieldError(name, message) {
        const el = form.querySelector('[data-error-for="' + name + '"]');
        const input = form.elements[name];
        if (el) {
            el.textContent = message || '';
            el.classList.toggle('hidden', !message);
        }
        const wrap = form.querySelector('[data-wrap-for="' + name + '"]');
        [input, wrap].forEach(function (target) {
            if (!target) return;
            if (message) {
                target.setAttribute('aria-invalid', 'true');
            } else {
                target.removeAttribute('aria-invalid');
            }
        });
    }

    function setupFieldErrorListeners() {
        ['tanggal', 'pelanggan_id', 'ongkir'].forEach(function (name) {
            const input = form.elements[name];
            if (!input) return;
            ['input', 'change'].forEach(function (evt) {
                input.addEventListener(evt, function () {
                    if (input.hasAttribute('aria-invalid')) setFieldError(name, '');
                });
            });
        });
    }

    function handleTbodyChange(e) {
        const row = e.target.closest('[data-row]');
        if (!row || e.target.getAttribute('data-field') !== 'pakaian') return;

        const opt = selectedOption(e.target);
        const has = opt && opt.value;

        fillDetail(row, opt);
        const hargaJual = field(row, 'harga-jual');
        hargaJual.value = has ? M.format(Number(opt.dataset.hargaJual)) : '';
        M.apply(hargaJual);
        setInvalid(e.target, false);
        setInvalid(field(row, 'harga-jual'), false);
        setInvalid(field(row, 'harga-jual').parentElement, false);
        setItemError('');
        refreshOptions();
        recalc();
    }

    function handleTbodyInput(e) {
        if (e.target.getAttribute('data-field') !== 'harga-jual') return;

        M.apply(e.target);
        if (e.target.hasAttribute('aria-invalid')) {
            setInvalid(e.target, false);
            setInvalid(e.target.parentElement, false);
            setItemError('');
        }
        recalc();
    }

    function handleTbodyClick(e) {
        const btn = e.target.closest('[data-remove]');
        if (!btn) return;
        const row = btn.closest('[data-row]');

        if (rows().length === 1) {
            field(row, 'pakaian').value = '';
            fillDetail(row, null);
            field(row, 'harga-jual').value = '';
        } else {
            row.remove();
        }
        setItemError('');
        refreshOptions();
        recalc();
    }

    function handleAddRowClick() {
        const row = addRow();
        field(row, 'pakaian').focus();
    }

    function handleOngkirInput() {
        M.apply(ongkirInput);
        recalc();
    }

    function handleFormSubmit(e) {
        let valid = true;

        const tanggal = form.elements['tanggal'];
        const pelanggan = form.elements['pelanggan_id'];
        const ongkir = form.elements['ongkir'];
        setFieldError('tanggal', !tanggal.value ? 'Tanggal penjualan wajib diisi.' : '');
        setFieldError('pelanggan_id', !pelanggan.value ? 'Pelanggan wajib dipilih.' : '');
        setFieldError('ongkir', !ongkir.value.trim() ? 'Ongkir wajib diisi.' : '');
        if (!tanggal.value || !pelanggan.value || !ongkir.value.trim()) valid = false;

        let message = '';
        const list = rows();
        if (!list.length) message = 'Tambahkan minimal satu pakaian.';

        list.forEach(function (row) {
            const select = field(row, 'pakaian');
            const harga = M.parse(field(row, 'harga-jual').value);
            const hargaInput = field(row, 'harga-jual');
            const badPakaian = !select.value;
            const badHarga = !badPakaian && harga <= 0;

            if (badPakaian) {
                message = message || 'Pilih pakaian pada setiap baris, atau hapus baris yang kosong.';
            } else if (badHarga) {
                message = message || 'Harga jual minimal 1.';
            }

            setInvalid(select, badPakaian);
            setInvalid(hargaInput, badHarga);
            setInvalid(hargaInput.parentElement, badHarga);
        });

        setItemError(message);
        if (message) valid = false;

        if (!valid) {
            e.preventDefault();
            const firstError = form.querySelector('input[aria-invalid="true"], select[aria-invalid="true"]');
            if (firstError) firstError.focus();
            return;
        }

        btnSimpan.disabled = true;
    }

    function initCounter() {
        rows().forEach(function (row) {
            const idx = parseInt(row.getAttribute('data-index'), 10);
            if (!isNaN(idx) && idx >= counter) counter = idx + 1;
        });
        if (!rows().length) addRow();
    }

    setupFieldErrorListeners();

    tbody.addEventListener('change', handleTbodyChange);
    tbody.addEventListener('input', handleTbodyInput);
    tbody.addEventListener('click', handleTbodyClick);

    document.getElementById('btn-add-row').addEventListener('click', handleAddRowClick);

    if (ongkirInput) {
        ongkirInput.addEventListener('input', handleOngkirInput);
    }

    form.addEventListener('submit', handleFormSubmit);

    initCounter();
    M.applyAll(form);
    refreshOptions();
    recalc();
})();
