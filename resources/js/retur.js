(function () {
    'use strict';

    function formatRupiah(value) {
        const number = Math.trunc(Number(value) || 0);
        const digits = Math.abs(number).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return 'Rp' + (number < 0 ? '-' : '') + digits;
    }

    function readJsonInput(id) {
        const input = document.getElementById(id);
        if (!input) return null;

        try {
            return JSON.parse(input.value);
        } catch (error) {
            return null;
        }
    }

    function copyToClipboard(text, button) {
        navigator.clipboard.writeText(text).then(() => {
            const originalContent = button.innerHTML;
            button.innerHTML = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg>';
            setTimeout(() => {
                button.innerHTML = originalContent;
            }, 1500);
        });
    }

    function disableUncheckedRows(form, alasanSelector, detailSelector) {
        form.querySelectorAll('.item-checkbox').forEach((checkbox) => {
            if (checkbox.checked) return;

            const row = checkbox.closest('.item-row');
            if (!row) return;

            const alasanInput = row.querySelector(alasanSelector);
            const hiddenInput = row.querySelector(detailSelector);

            if (alasanInput) alasanInput.disabled = true;
            if (hiddenInput) hiddenInput.disabled = true;
        });
    }

    function initReturCreate() {
        const penjualanOptions = readJsonInput('penjualan-options');
        if (!penjualanOptions) return;

        const container = document.getElementById('barangs-retur');
        const ringkasanContainer = document.getElementById('ringkasan-items');
        const totalEl = document.getElementById('total-refund');
        const selectAll = document.getElementById('select-all');
        const penjualanHidden = document.getElementById('penjualan_id');
        const penjualanSearch = document.getElementById('penjualan-search');
        const penjualanCombobox = document.getElementById('penjualan-combobox');
        const penjualanListbox = document.getElementById('penjualan-listbox');
        const penjualanList = document.getElementById('penjualan-list');
        const penjualanEmpty = document.getElementById('penjualan-empty');
        const penjualanClear = document.getElementById('penjualan-clear');
        const penjualanChevron = document.getElementById('penjualan-chevron');

        if (!container || !ringkasanContainer || !totalEl || !penjualanHidden || !penjualanSearch || !penjualanCombobox || !penjualanListbox || !penjualanList || !penjualanEmpty || !penjualanChevron) {
            return;
        }

        const emptyTableHtml = `
            <div class="flex flex-col items-center justify-center border-1.5 border-dashed border-stone-300 rounded-[12px] bg-white min-h-[260px] p-8">
                <svg class="h-10 w-10 text-stone-300 mb-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/></svg>
                <p class="text-[14px] font-bold text-stone-900">Belum ada penjualan dipilih</p>
            </div>
        `;

        const emptySummaryHtml = `
            <div class="flex justify-between">
                <span class="text-[13px] text-stone-600">Pakaian dipilih</span>
                <span id="count-selected" class="text-[13px] font-semibold text-stone-900 tabular-nums">0 pakaian</span>
            </div>
            <p class="text-[12px] text-stone-500 italic">Pakaian yang dipilih beserta nominal refund-nya tampil di sini.</p>
        `;

        let selectedItems = new Set();

        // Payload penjualanOptions memakai key harga; nominal_refund/harga_jual tetap didukung.
        function nominalBaris(item) {
            if (!item) return 0;
            const raw = item.nominal_refund ?? item.harga ?? item.harga_jual ?? 0;
            if (typeof raw === 'number') return Number.isFinite(raw) ? raw : 0;
            const num = Number(String(raw).replace(/[^\d-]/g, ''));
            return Number.isFinite(num) ? num : 0;
        }

        function renderItems(penjualanId) {
            selectedItems.clear();

            const penjualan = penjualanOptions.find(p => p.id == penjualanId);

            if (!penjualan || !penjualan.items || penjualan.items.length === 0) {
                container.innerHTML = emptyTableHtml;
                ringkasanContainer.innerHTML = emptySummaryHtml;
                totalEl.textContent = formatRupiah(0);
                updateIndeterminateState();
                return;
            }

            let html = '';
            penjualan.items.forEach((item, index) => {
                const isSelected = selectedItems.has(index);
                const alasan = item.alasan || '';
                const isCheckedClass = isSelected ? 'bg-[#EDEEEA]' : 'bg-white';
                html += `
                    <div class="flex items-center gap-x-4 md:gap-x-6 overflow-x-auto rounded-[12px] border border-stone-300 px-3 py-4 mb-3 ${isCheckedClass} transition-colors item-row" data-index="${index}">
                        <div class="flex w-10 shrink-0 items-center justify-center">
                            <input type="checkbox" class="item-checkbox accent-[#4A5A2A] h-[18px] w-[18px] rounded-[6px] cursor-pointer" data-index="${index}" ${isSelected ? 'checked' : ''}>
                        </div>
                        <div class="flex w-[260px] shrink-0 flex-col gap-0.5 min-w-0">
                            <span class="text-[14px] font-semibold text-stone-900 truncate" title="${item.nama}">${item.nama}</span>
                            <span class="text-[12px] font-normal text-stone-600 tabular-nums">${item.kode}</span>
                        </div>
                        <div class="flex w-[140px] shrink-0 flex-col justify-center pr-6 text-[14px] font-semibold text-stone-900 tabular-nums whitespace-nowrap text-right">
                            ${formatRupiah(nominalBaris(item))}
                        </div>
                        <div class="min-w-0 flex-1">
                            <input type="text" name="detail_items[${index}][alasan]" data-index="${index}" value="${alasan}" placeholder="Masukkan alasan retur..." aria-label="Alasan retur untuk ${item.nama}"
                                   class="w-full min-w-0 rounded-[10px] border border-stone-500 bg-white px-3 h-[38px] text-[14px] text-stone-900 placeholder:text-stone-400 focus:border-brand focus:ring-4 focus:ring-brand/25 focus:outline-none">
                            <input type="hidden" name="detail_items[${index}][detail_penjualan_id]" value="${item.id}">
                        </div>
                    </div>
                `;
            });

            container.innerHTML = html;
            updateIndeterminateState();

            // Listener dipasang ulang setiap render agar tidak menumpuk saat pilihan penjualan diubah.
            container.querySelectorAll('.item-checkbox').forEach((checkbox) => {
                checkbox.addEventListener('change', function () {
                    const index = parseInt(this.dataset.index);
                    if (this.checked) {
                        selectedItems.add(index);
                    } else {
                        selectedItems.delete(index);
                    }
                    updateUI();
                });
            });

            updateUI();
        }

        function updateUI() {
            // nominal_refund tidak selalu dikirim payload penjualan (pemetaan hanya harga),
            // jadi total dihitung dari snapshot nilai numerik mentah.
            const penjualan = penjualanOptions.find(p => p.id == penjualanHidden.value);
            const totalRefund = Array.from(selectedItems).reduce((sum, index) => {
                return sum + nominalBaris(penjualan?.items?.[index]);
            }, 0);

            if (selectedItems.size === 0) {
                ringkasanContainer.innerHTML = emptySummaryHtml;
                totalEl.textContent = formatRupiah(0);
            } else {
                let itemsHtml = '';
                Array.from(selectedItems).forEach((index) => {
                    const item = penjualan.items[index];
                    itemsHtml += `
                        <div class="flex justify-between items-center">
                            <span class="text-[13px] text-stone-600 truncate min-w-0">${item.nama}</span>
                            <span class="text-[13px] font-semibold text-stone-900 tabular-nums whitespace-nowrap shrink-0">${formatRupiah(nominalBaris(item))}</span>
                        </div>
                    `;
                });
                ringkasanContainer.innerHTML = itemsHtml;
                totalEl.textContent = formatRupiah(totalRefund);
            }

            document.querySelectorAll('.item-checkbox').forEach((checkbox) => {
                const row = checkbox.closest('.item-row');
                if (checkbox.checked) {
                    row.classList.add('bg-[#EDEEEA]');
                    row.classList.remove('bg-white');
                } else {
                    row.classList.remove('bg-[#EDEEEA]');
                    row.classList.add('bg-white');
                }
            });

            updateIndeterminateState();
        }

        function updateIndeterminateState() {
            if (!selectAll) return;

            const checkboxes = Array.from(container.querySelectorAll('.item-checkbox'));
            const total = checkboxes.length;
            const checked = checkboxes.filter(cb => cb.checked).length;
            selectAll.checked = total > 0 && checked === total;
            selectAll.indeterminate = checked > 0 && checked < total;
        }

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                const checkboxes = Array.from(container.querySelectorAll('.item-checkbox'));
                if (this.checked) {
                    selectedItems = new Set(checkboxes.map(cb => parseInt(cb.dataset.index)));
                    checkboxes.forEach(cb => cb.checked = true);
                } else {
                    selectedItems.clear();
                    checkboxes.forEach(cb => cb.checked = false);
                }
                updateUI();
            });
        }

        // Saat submit, input baris yang tidak dicentang dimatikan agar tidak ikut terkirim.
        const returForm = document.querySelector('form[action*="retur"]');
        if (returForm) {
            returForm.addEventListener('submit', function () {
                disableUncheckedRows(
                    returForm,
                    'input[type="text"][name*="[alasan]"]',
                    'input[type="hidden"][name*="[detail_penjualan_id]"]'
                );
            });
        }

        document.querySelectorAll('[data-copy-kode]').forEach((button) => {
            button.addEventListener('click', function () {
                copyToClipboard(this.dataset.copyKode, this);
            });
        });

        let cbOpen = false;
        let cbActive = -1;

        // Saat validasi gagal dan form di-redirect kembali, old() bisa mengembalikan
        // penjualan yang tidak ada di pilihan (mis. sudah punya retur). Tampilkan
        // teksnya di combobox meski tidak ada di daftar opsi.
        const initialSelectedId = penjualanHidden.value ? String(penjualanHidden.value) : '';
        let selectedLabel = '';
        penjualanOptions.forEach((p) => {
            if (String(p.id) === initialSelectedId) selectedLabel = p.label;
        });
        if (!selectedLabel && initialSelectedId) selectedLabel = initialSelectedId;

        function syncCombobox() {
            penjualanSearch.value = selectedLabel;

            const hasValidSelection = penjualanOptions.some((p) => p.label === selectedLabel);
            if (penjualanClear) {
                penjualanClear.classList.toggle('hidden', !hasValidSelection);
            }
        }

        function cbOpenDropdown() {
            if (cbOpen) return;
            cbOpen = true;

            // Reset teks pencarian agar daftar tampil penuh saat dibuka ulang.
            penjualanSearch.value = '';
            cbRenderFilter('');
            penjualanListbox.classList.remove('hidden');
            penjualanSearch.setAttribute('aria-expanded', 'true');
            penjualanChevron.classList.add('rotate-180');
            cbActive = -1;

            if (selectedLabel && penjualanOptions.some((p) => p.label === selectedLabel)) {
                const idx = Array.from(penjualanList.querySelectorAll('li[role="option"]'))
                    .findIndex((el) => el.dataset.label === selectedLabel);
                if (idx >= 0) cbActive = idx;
            }

            highlightActive();
        }

        function cbCloseDropdown() {
            if (!cbOpen) return;
            cbOpen = false;
            penjualanListbox.classList.add('hidden');
            penjualanSearch.setAttribute('aria-expanded', 'false');
            penjualanChevron.classList.remove('rotate-180');
            syncCombobox();
        }

        function cbSelectOption(option) {
            selectedLabel = option.label;
            penjualanHidden.value = option.id ? String(option.id) : '';
            penjualanSearch.value = selectedLabel;
            renderItems(penjualanHidden.value);
            syncCombobox();
            cbCloseDropdown();
        }

        function cbClearSelection() {
            selectedLabel = '';
            penjualanHidden.value = '';
            renderItems('');
            syncCombobox();
            cbOpenDropdown();
            penjualanSearch.focus();
        }

        function cbRenderFilter(query) {
            const q = query.trim().toLowerCase();
            const matches = q
                ? penjualanOptions.filter((p) => p.label.toLowerCase().indexOf(q) !== -1)
                : penjualanOptions;
            cbActive = -1;

            if (matches.length === 0) {
                penjualanList.innerHTML = '';
                penjualanList.classList.add('hidden');
                penjualanEmpty.classList.remove('hidden');
                return;
            }

            penjualanEmpty.classList.add('hidden');
            penjualanList.classList.remove('hidden');
            penjualanList.innerHTML = matches.map((p) => {
                const selected = p.label === selectedLabel;
                const activeClass = selected
                    ? 'flex items-center justify-between gap-2 px-3 py-2 text-[13px] cursor-pointer hover:bg-stone-100 bg-brand/10'
                    : 'flex items-center justify-between gap-2 px-3 py-2 text-[13px] cursor-pointer hover:bg-stone-100';
                return '<li role="option" data-id="' + p.id + '" data-label="' + p.label.replace(/"/g, '&quot;') + '" ' +
                    'aria-selected="' + (selected ? 'true' : 'false') + '" ' +
                    'class="' + activeClass + '">' +
                    '<span class="truncate font-semibold text-stone-900">' + p.label + '</span>' +
                    (selected ? '<svg class="h-4 w-4 shrink-0 text-brand" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>' : '') +
                    '</li>';
            }).join('');
        }

        function highlightActive() {
            const options = Array.from(penjualanList.querySelectorAll('li[role="option"]'));
            options.forEach((el, i) => {
                if (i === cbActive) {
                    el.classList.add('ring-2', 'ring-brand/40');
                    el.scrollIntoView({ block: 'nearest' });
                } else {
                    el.classList.remove('ring-2', 'ring-brand/40');
                }
            });
        }

        penjualanSearch.addEventListener('click', function () {
            cbOpenDropdown();
        });
        penjualanSearch.addEventListener('focus', function () {
            cbOpenDropdown();
        });
        penjualanSearch.addEventListener('input', function () {
            cbOpenDropdown();
            cbRenderFilter(this.value);
        });

        penjualanSearch.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                cbOpenDropdown();
                const options = Array.from(penjualanList.querySelectorAll('li[role="option"]'));
                if (options.length === 0) return;
                if (e.key === 'ArrowDown') cbActive = (cbActive + 1) % options.length;
                else cbActive = (cbActive - 1 + options.length) % options.length;
                highlightActive();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                const options = Array.from(penjualanList.querySelectorAll('li[role="option"]'));
                if (options.length > 0) {
                    const target = cbActive >= 0 ? options[cbActive] : options[0];
                    cbSelectOption({ id: target.dataset.id, label: target.dataset.label });
                }
            } else if (e.key === 'Escape') {
                cbCloseDropdown();
                this.focus();
            }
        });

        document.addEventListener('click', function (e) {
            if (cbOpen && !penjualanCombobox.contains(e.target) && !penjualanListbox.contains(e.target)) {
                cbCloseDropdown();
            }
        });

        if (penjualanClear) {
            penjualanClear.addEventListener('click', function () {
                cbClearSelection();
            });
        }

        penjualanList.addEventListener('click', function (e) {
            const li = e.target.closest('li[role="option"]');
            if (li) cbSelectOption({ id: li.dataset.id, label: li.dataset.label });
        });

        syncCombobox();
        cbRenderFilter('');

        if (initialSelectedId) {
            renderItems(initialSelectedId);
        }
    }

    function initReturEdit() {
        const itemsData = readJsonInput('retur-items-data');
        if (!itemsData) return;

        const totalEl = document.getElementById('total-refund');
        const selectAll = document.getElementById('select-all');
        if (!totalEl) return;

        function updateTotal() {
            const checkboxes = document.querySelectorAll('.item-checkbox');
            let total = 0;

            checkboxes.forEach((checkbox, index) => {
                if (checkbox.checked) {
                    const nominal = Number(itemsData[index] || 0);
                    total += Number.isFinite(nominal) ? nominal : 0;
                }
            });

            totalEl.textContent = formatRupiah(total);

            document.querySelectorAll('.ringkasan-item').forEach((item, index) => {
                const checkbox = document.querySelector(`.item-checkbox[data-index="${index}"]`);
                item.style.display = checkbox && checkbox.checked ? 'flex' : 'none';
            });
        }

        function syncRows() {
            document.querySelectorAll('.item-checkbox').forEach((checkbox) => {
                const row = checkbox.closest('.item-row');
                if (!row) return;

                if (checkbox.checked) {
                    row.classList.add('bg-[#EDEEEA]');
                    row.classList.remove('bg-white');
                } else {
                    row.classList.remove('bg-[#EDEEEA]');
                    row.classList.add('bg-white');
                }
            });

            const checkboxes = document.querySelectorAll('.item-checkbox');
            if (selectAll) {
                const total = checkboxes.length;
                const checked = Array.from(checkboxes).filter((cb) => cb.checked).length;
                selectAll.checked = total > 0 && checked === total;
                selectAll.indeterminate = checked > 0 && checked < total;
            }
        }

        document.querySelectorAll('.item-checkbox').forEach((checkbox) => {
            checkbox.addEventListener('change', function () {
                updateTotal();
                syncRows();
            });
        });

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                const checkboxes = document.querySelectorAll('.item-checkbox');
                checkboxes.forEach((cb) => {
                    cb.checked = this.checked;
                });
                updateTotal();
                syncRows();
            });
        }

        document.querySelectorAll('.alasan-input').forEach((input) => {
            input.addEventListener('input', function () {
                if (this.value.length > 0) {
                    const checkbox = this.closest('.item-row').querySelector('.item-checkbox');
                    if (checkbox && !checkbox.checked) {
                        checkbox.checked = true;
                    }
                }
                updateTotal();
                syncRows();
            });
        });

        const returForm = document.querySelector('form[action*="retur"]');
        if (returForm) {
            returForm.addEventListener('submit', function () {
                disableUncheckedRows(returForm, '.alasan-input', '.detail-id-hidden');
            });
        }

        updateTotal();
        syncRows();
    }

    document.addEventListener('DOMContentLoaded', () => {
        initReturCreate();
        initReturEdit();
    });
})();
