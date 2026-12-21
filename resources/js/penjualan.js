(function () {
    'use strict';

    var form = document.getElementById('form-penjualan');
    if (!form || !window.MoneyInput) return;

    var M = window.MoneyInput;
    var tbody = document.getElementById('item-rows');
    var template = document.getElementById('row-template');
    var itemError = document.getElementById('item-error');
    var btnSimpan = document.getElementById('btn-simpan');
    var ongkirInput = document.getElementById('ongkir');
    var ringkasanJumlah = document.getElementById('ringkasan-jumlah-barang');
    var ringkasanSubtotal = document.getElementById('ringkasan-subtotal');
    var ringkasanTotal = document.getElementById('ringkasan-total');

    var counter = 0;

    function field(row, name) {
        return row.querySelector('[data-field="' + name + '"]');
    }

    function rows() {
        return Array.prototype.slice.call(tbody.querySelectorAll('[data-row]'));
    }

    function selectedOption(select) {
        return select.options[select.selectedIndex] || null;
    }

    function fillDetail(row, opt) {
        var d = opt && opt.value ? opt.dataset : null;
        field(row, 'kategori').value = d ? (d.kategori || '') : '';
        field(row, 'lingkar').value = d ? (d.lingkar || '') : '';
        field(row, 'panjang').value = d ? (d.panjang || '') : '';
        field(row, 'harga-beli').value = d && d.hargaBeli !== undefined && d.hargaBeli !== ''
            ? M.format(Number(d.hargaBeli))
            : '';
    }

    function addRow() {
        var html = template.innerHTML.replace(/__INDEX__/g, String(counter++));
        var holder = document.createElement('tbody');
        holder.innerHTML = html.trim();
        var row = holder.firstElementChild;

        tbody.appendChild(row);
        refreshOptions();
        recalc();
        return row;
    }

    function refreshOptions() {
        var chosen = {};
        rows().forEach(function (row) {
            var v = field(row, 'pakaian').value;
            if (v) chosen[v] = true;
        });
        rows().forEach(function (row) {
            var select = field(row, 'pakaian');
            Array.prototype.forEach.call(select.options, function (opt) {
                if (!opt.value) return;
                var taken = chosen[opt.value] && opt.value !== select.value;
                opt.disabled = taken;
                opt.hidden = taken;
            });
        });
    }

    function recalc() {
        var subtotal = 0;
        var jumlah = 0;
        rows().forEach(function (row) {
            if (field(row, 'pakaian').value) {
                jumlah++;
                subtotal += M.parse(field(row, 'harga-jual').value);
            }
        });
        var ongkir = M.parse(ongkirInput ? ongkirInput.value : '');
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
        var el = form.querySelector('[data-error-for="' + name + '"]');
        var input = form.elements[name];
        if (el) {
            el.textContent = message || '';
            el.classList.toggle('hidden', !message);
        }
        var wrap = form.querySelector('[data-wrap-for="' + name + '"]');
        [input, wrap].forEach(function (target) {
            if (!target) return;
            if (message) {
                target.setAttribute('aria-invalid', 'true');
            } else {
                target.removeAttribute('aria-invalid');
            }
        });
    }

    ['tanggal', 'pelanggan_id', 'ongkir'].forEach(function (name) {
        var input = form.elements[name];
        if (!input) return;
        ['input', 'change'].forEach(function (evt) {
            input.addEventListener(evt, function () {
                if (input.hasAttribute('aria-invalid')) setFieldError(name, '');
            });
        });
    });

    tbody.addEventListener('change', function (e) {
        var row = e.target.closest('[data-row]');
        if (!row || e.target.getAttribute('data-field') !== 'pakaian') return;

        var opt = selectedOption(e.target);
        var has = opt && opt.value;

        fillDetail(row, opt);
        var hargaJual = field(row, 'harga-jual');
        hargaJual.value = has ? M.format(Number(opt.dataset.hargaJual)) : '';
        M.apply(hargaJual);
        setInvalid(e.target, false);
        setInvalid(field(row, 'harga-jual'), false);
        setInvalid(field(row, 'harga-jual').parentElement, false);
        setItemError('');
        refreshOptions();
        recalc();
    });

    tbody.addEventListener('input', function (e) {
        if (e.target.getAttribute('data-field') !== 'harga-jual') return;

        M.apply(e.target);
        if (e.target.hasAttribute('aria-invalid')) {
            setInvalid(e.target, false);
            setInvalid(e.target.parentElement, false);
            setItemError('');
        }
        recalc();
    });

    tbody.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-remove]');
        if (!btn) return;
        var row = btn.closest('[data-row]');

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
    });

    document.getElementById('btn-add-row').addEventListener('click', function () {
        var row = addRow();
        field(row, 'pakaian').focus();
    });

    if (ongkirInput) {
        ongkirInput.addEventListener('input', function () {
            M.apply(ongkirInput);
            recalc();
        });
    }

    form.addEventListener('submit', function (e) {
        var valid = true;

        var tanggal = form.elements['tanggal'];
        var pelanggan = form.elements['pelanggan_id'];
        var ongkir = form.elements['ongkir'];
        setFieldError('tanggal', !tanggal.value ? 'Tanggal penjualan wajib diisi.' : '');
        setFieldError('pelanggan_id', !pelanggan.value ? 'Pelanggan wajib dipilih.' : '');
        setFieldError('ongkir', !ongkir.value.trim() ? 'Ongkir wajib diisi.' : '');
        if (!tanggal.value || !pelanggan.value || !ongkir.value.trim()) valid = false;

        var message = '';
        var list = rows();
        if (!list.length) message = 'Tambahkan minimal satu pakaian.';

        list.forEach(function (row) {
            var select = field(row, 'pakaian');
            var harga = M.parse(field(row, 'harga-jual').value);
            var hargaInput = field(row, 'harga-jual');
            var badPakaian = !select.value;
            var badHarga = !badPakaian && harga <= 0;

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
            var firstError = form.querySelector('input[aria-invalid="true"], select[aria-invalid="true"]');
            if (firstError) firstError.focus();
            return;
        }

        btnSimpan.disabled = true;
    });

    rows().forEach(function (row) {
        var idx = parseInt(row.getAttribute('data-index'), 10);
        if (!isNaN(idx) && idx >= counter) counter = idx + 1;
    });
    if (!rows().length) addRow();

    M.applyAll(form);
    refreshOptions();
    recalc();
})();
