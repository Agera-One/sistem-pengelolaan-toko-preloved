(function (global) {
    'use strict';

    const SELECTOR = '[data-money]';

    function digits(value) {
        return String(value == null ? '' : value).replace(/\D/g, '');
    }

    function format(value) {
        return digits(value).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function parse(value) {
        return Number(digits(value)) || 0;
    }

    function rupiah(value) {
        return 'Rp' + (Number(value) || 0).toLocaleString('id-ID');
    }

    function maxOf(el) {
        if (!el || !el.getAttribute) return '';
        return digits(el.getAttribute('data-max'));
    }

    function normalizeMax(max) {
        return max.replace(/^0+(?=\d)/, '');
    }

    function clamp(value, max) {
        if (!max) return digits(value);

        const normalized = normalizeMax(digits(value));
        if (normalized.length > max.length) return max;
        if (normalized.length === max.length && normalized > max) return max;
        return normalized;
    }

    function adjustCaretPosition(el, before, after, digitsBeforeCaret) {
        let pos = 0;
        let seen = 0;
        while (pos < after.length && seen < digitsBeforeCaret) {
            if (/\d/.test(after.charAt(pos))) seen++;
            pos++;
        }
        try {
            el.setSelectionRange(pos, pos);
        } catch (e) {
        }
    }

    function apply(el) {
        if (!el) return;

        const before = el.value;
        const max = maxOf(el);
        const after = format(max ? clamp(before, max) : before);
        if (before === after) return;

        const caret = el.selectionStart;
        const isFocused = document.activeElement === el;
        const digitsBeforeCaret = caret == null ? null : digits(before.slice(0, caret)).length;

        el.value = after;

        if (isFocused && digitsBeforeCaret !== null && el.setSelectionRange) {
            adjustCaretPosition(el, before, after, digitsBeforeCaret);
        }
    }

    function applyAll(root) {
        (root || document).querySelectorAll(SELECTOR).forEach(apply);
    }

    function strip(form) {
        if (!form) return;
        form.querySelectorAll(SELECTOR).forEach(function (el) {
            el.value = digits(el.value);
        });
    }

    document.addEventListener('input', function (e) {
        if (e.target && e.target.matches && e.target.matches(SELECTOR)) {
            apply(e.target);
        }
    });

    document.addEventListener('paste', function (e) {
        const el = e.target;
        if (!el || !el.matches || !el.matches(SELECTOR) || !maxOf(el)) return;

        const clipboard = e.clipboardData || global.clipboardData;
        if (!clipboard) return;

        const pasted = clipboard.getData('text');
        if (!pasted) return;

        e.preventDefault();
        const start = el.selectionStart == null ? el.value.length : el.selectionStart;
        const end = el.selectionEnd == null ? start : el.selectionEnd;
        el.value = el.value.slice(0, start) + pasted + el.value.slice(end);
        apply(el);
        el.dispatchEvent(new Event('input', { bubbles: true }));
    });

    document.addEventListener('submit', function (e) {
        if (!e.defaultPrevented) strip(e.target);
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            applyAll();
        });
    } else {
        applyAll();
    }

    global.MoneyInput = {
        digits: digits,
        format: format,
        parse: parse,
        rupiah: rupiah,
        apply: apply,
        applyAll: applyAll,
        strip: strip,
    };
})(window);
