/* ==========================================================================
   NUSANTARA — CUSTOM SELECT
   Mengganti tampilan <select> bawaan browser dengan dropdown bergaya.
   <select> asli tetap ada (disembunyikan) sehingga nilainya tetap terkirim
   saat form disubmit, dan event "change" tetap berjalan.

   Pemakaian: muat setelah nusantara-theme.css, sebelum </body>.
   Jika ada select yang nilainya diubah lewat JS, panggil:
       NDSelect.refresh(elemenSelect);
   ========================================================================== */
(function () {
    'use strict';

    var SELECTOR = 'select.form-select, select.form-control';
    var openInst = null;

    /* ---------- helper ---------- */

    function sync(inst) {
        var sel = inst.sel;
        var opt = sel.options[sel.selectedIndex];
        inst.btn.querySelector('.nd-select-label').textContent = opt ? opt.text : '';
        inst.btn.classList.toggle('is-placeholder', !opt || opt.value === '');
        inst.btn.disabled = sel.disabled;
        inst.btn.classList.toggle('is-invalid', sel.classList.contains('is-invalid'));
    }

    function buildMenu(inst) {
        var sel = inst.sel;
        inst.menu.innerHTML = '';
        Array.prototype.forEach.call(sel.options, function (o, i) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'nd-select-opt';
            b.setAttribute('role', 'option');
            b.dataset.i = i;
            b.textContent = o.text;
            b.disabled = o.disabled;
            if (o.value === '') b.classList.add('is-placeholder');
            b.setAttribute('aria-selected', i === sel.selectedIndex ? 'true' : 'false');
            inst.menu.appendChild(b);
        });
    }

    function highlight(inst, i) {
        var items = inst.menu.querySelectorAll('.nd-select-opt');
        Array.prototype.forEach.call(items, function (el, k) {
            el.classList.toggle('is-hi', k === i);
        });
        inst.idx = i;
        if (items[i]) items[i].scrollIntoView({ block: 'nearest' });
    }

    /* Menu dipasang di <body> dengan posisi fixed, supaya tidak terpotong
       oleh kartu yang memakai overflow:hidden. */
    function place(inst) {
        var r = inst.btn.getBoundingClientRect();
        var m = inst.menu;
        var below = window.innerHeight - r.bottom - 12;
        var above = r.top - 12;
        var maxH = 300;

        m.style.left = r.left + 'px';
        m.style.width = r.width + 'px';

        if (below < 220 && above > below) {
            m.style.top = '';
            m.style.bottom = (window.innerHeight - r.top + 6) + 'px';
            m.style.maxHeight = Math.min(maxH, above) + 'px';
        } else {
            m.style.bottom = '';
            m.style.top = (r.bottom + 6) + 'px';
            m.style.maxHeight = Math.min(maxH, below) + 'px';
        }
    }

    function open(inst) {
        if (openInst === inst || inst.btn.disabled) return;
        close();
        buildMenu(inst);
        document.body.appendChild(inst.menu);
        place(inst);
        inst.menu.classList.add('open');
        inst.btn.classList.add('is-open');
        inst.btn.setAttribute('aria-expanded', 'true');
        openInst = inst;
        highlight(inst, Math.max(inst.sel.selectedIndex, 0));
    }

    function close() {
        if (!openInst) return;
        var inst = openInst;
        inst.menu.classList.remove('open');
        inst.menu.remove();
        inst.btn.classList.remove('is-open');
        inst.btn.setAttribute('aria-expanded', 'false');
        openInst = null;
    }

    function pick(inst, i) {
        var sel = inst.sel;
        var o = sel.options[i];
        if (!o || o.disabled) return;
        sel.selectedIndex = i;
        sel.dispatchEvent(new Event('change', { bubbles: true }));
        inst.btn.classList.remove('is-invalid');
        sync(inst);
        close();
        inst.btn.focus();
    }

    /* ---------- bangun komponen untuk satu <select> ---------- */

    function build(sel) {
        if (sel._nd || sel.multiple || sel.size > 1) return;

        var wrap = document.createElement('div');
        wrap.className = 'nd-select';

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'nd-select-btn';
        btn.setAttribute('aria-haspopup', 'listbox');
        btn.setAttribute('aria-expanded', 'false');
        btn.innerHTML =
            '<span class="nd-select-label"></span>' +
            '<span class="nd-select-caret" aria-hidden="true"></span>';

        var menu = document.createElement('div');
        menu.className = 'nd-select-menu';
        menu.setAttribute('role', 'listbox');

        sel.parentNode.insertBefore(wrap, sel);
        wrap.appendChild(btn);
        wrap.appendChild(sel);
        sel.classList.add('nd-native');
        sel.tabIndex = -1;

        var inst = { sel: sel, btn: btn, menu: menu, idx: -1 };
        sel._nd = inst;

        btn.addEventListener('click', function () {
            if (openInst === inst) close(); else open(inst);
        });

        btn.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                open(inst);
            }
        });

        menu.addEventListener('click', function (e) {
            var o = e.target.closest('.nd-select-opt');
            if (o) pick(inst, +o.dataset.i);
        });

        menu.addEventListener('mousemove', function (e) {
            var o = e.target.closest('.nd-select-opt');
            if (o && +o.dataset.i !== inst.idx) highlight(inst, +o.dataset.i);
        });

        sel.addEventListener('change', function () { sync(inst); });

        // Saat form disubmit dan select wajib belum diisi, sorot tombolnya
        sel.addEventListener('invalid', function () {
            btn.classList.add('is-invalid');
            btn.focus();
        });

        sync(inst);
    }

    function enhance(root) {
        (root || document).querySelectorAll(SELECTOR).forEach(build);
    }

    /* ---------- event global ---------- */

    // Klik di luar menu: tutup
    document.addEventListener('mousedown', function (e) {
        if (!openInst) return;
        if (openInst.btn.contains(e.target) || openInst.menu.contains(e.target)) return;
        close();
    });

    // Keyboard saat menu terbuka
    document.addEventListener('keydown', function (e) {
        if (!openInst) return;
        var inst = openInst;
        var n = inst.sel.options.length;

        if (e.key === 'Escape') {
            e.preventDefault();
            close();
            inst.btn.focus();
        } else if (e.key === 'Tab') {
            close();
        } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            var d = e.key === 'ArrowDown' ? 1 : -1;
            var i = inst.idx;
            var guard = 0;
            do {
                i = (i + d + n) % n;
                guard++;
            } while (inst.sel.options[i].disabled && guard < n);
            highlight(inst, i);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            pick(inst, inst.idx);
        }
    });

    // Scroll di luar menu atau resize: tutup supaya posisi tidak meleset
    window.addEventListener('scroll', function (e) {
        if (openInst && !openInst.menu.contains(e.target)) close();
    }, true);

    window.addEventListener('resize', close);

    /* ---------- select yang muncul belakangan (misal dari AJAX) ---------- */

    if (window.MutationObserver) {
        new MutationObserver(function (muts) {
            muts.forEach(function (m) {
                Array.prototype.forEach.call(m.addedNodes, function (n) {
                    if (n.nodeType !== 1) return;
                    if (n.matches && n.matches(SELECTOR)) build(n);
                    else if (n.querySelectorAll) n.querySelectorAll(SELECTOR).forEach(build);
                });
            });
        }).observe(document.body, { childList: true, subtree: true });
    }

    /* ---------- start ---------- */

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { enhance(); });
    } else {
        enhance();
    }

    window.NDSelect = {
        enhance: enhance,
        refresh: function (sel) {
            if (sel && sel._nd) sync(sel._nd);
        }
    };
})();