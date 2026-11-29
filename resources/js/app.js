import './bootstrap';

// ---------- แบนเนอร์สไลด์ ----------
function initSlider(root) {
    const slides = [...root.querySelectorAll('.slide')];
    const dots = [...root.querySelectorAll('[data-dot]')];
    if (slides.length < 2) return;

    let index = 0;
    let timer;

    const go = (i) => {
        index = (i + slides.length) % slides.length;
        slides.forEach((s, n) => s.classList.toggle('is-active', n === index));
        dots.forEach((d, n) => {
            d.classList.toggle('w-8', n === index);
            d.classList.toggle('bg-white', n === index);
            d.classList.toggle('w-2.5', n !== index);
            d.classList.toggle('bg-white/50', n !== index);
            d.setAttribute('aria-current', n === index ? 'true' : 'false');
        });
    };
    const start = () => {
        clearInterval(timer);
        timer = setInterval(() => go(index + 1), 5000);
    };

    root.querySelector('[data-prev]')?.addEventListener('click', () => { go(index - 1); start(); });
    root.querySelector('[data-next]')?.addEventListener('click', () => { go(index + 1); start(); });
    dots.forEach((d, n) => d.addEventListener('click', () => { go(n); start(); }));
    root.addEventListener('mouseenter', () => clearInterval(timer));
    root.addEventListener('mouseleave', start);

    go(0);
    start();
}

// ---------- ยืนยันก่อนส่งฟอร์ม (ลบ ฯลฯ) ----------
document.addEventListener('submit', (e) => {
    const msg = e.target.dataset.confirm;
    if (msg && !window.confirm(msg)) e.preventDefault();
});

// ---------- เมนูมือถือ ----------
document.addEventListener('click', (e) => {
    const toggle = e.target.closest('[data-menu-toggle]');
    if (toggle) document.getElementById(toggle.dataset.menuToggle)?.classList.toggle('hidden');
});

// ---------- ปิดข้อความแจ้งเตือนอัตโนมัติ ----------
document.querySelectorAll('[data-flash]').forEach((el) => {
    setTimeout(() => el.classList.add('opacity-0'), 5000);
    setTimeout(() => el.remove(), 5600);
});

document.querySelectorAll('[data-slider]').forEach(initSlider);

// ---------- ฟอร์มจอง: โหลดคิวรถใหม่เมื่อเปลี่ยนวันที่ ----------
function initVehiclePicker(box) {
    const form = box.closest('form');
    const start = form.querySelector('#travel_date');
    const end = form.querySelector('#return_date');
    let seq = 0;

    const reload = async () => {
        const selected = form.querySelector('input[name="vehicle_id"]:checked')?.value ?? '';
        const params = new URLSearchParams({ start: start.value, end: end.value || start.value, selected });
        const mine = ++seq;
        box.classList.add('opacity-50');
        try {
            const res = await fetch(`${box.dataset.url}?${params}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (res.ok && mine === seq) box.innerHTML = await res.text();
        } finally {
            if (mine === seq) box.classList.remove('opacity-50');
        }
    };

    start.addEventListener('change', () => {
        if (end.value && end.value < start.value) end.value = '';
        end.min = start.value || end.min;
        reload();
    });
    end.addEventListener('change', reload);
}

document.querySelectorAll('[data-vehicle-picker]').forEach(initVehiclePicker);

// ---------- ดรอปดาวน์ค้นหาได้ (พิมพ์คำใกล้เคียงเพื่อกรองรายการ) ----------
// ตัดช่องว่าง/เครื่องหมาย และคำนำหน้าที่ซ้ำกันทุกรายการ เพื่อให้พิมพ์สั้น ๆ ก็เจอ
const PREFIXES = /หน่วยเบิก|สาขาวิชา|แผนกวิชา|ประเภทวิชา|^\d+\.\s*/g;
const norm = (s) => s.toLowerCase().replace(PREFIXES, '').replace(/[\s.,/\-–—()]/g, '');

// คะแนนความใกล้เคียง: 3 = ขึ้นต้นตรงกัน, 2 = มีคำนี้อยู่, 1 = ตัวอักษรเรียงตามลำดับ (พิมพ์ตกหล่น/ย่อ), 0 = ไม่ตรง
function score(query, text) {
    if (!query) return 2;
    const i = text.indexOf(query);
    if (i === 0) return 3;
    if (i > 0) return 2;
    let k = 0;
    for (const ch of text) if (ch === query[k]) k++;
    return k === query.length && query.length >= 2 ? 1 : 0;
}

function initSearchableSelect(select) {
    const groups = [...select.querySelectorAll('optgroup')].map((g) => ({
        label: g.label,
        items: [...g.querySelectorAll('option')].map((o) => ({ value: o.value, text: o.textContent.trim(), key: norm(o.textContent + g.label) })),
    }));
    const all = groups.flatMap((g) => g.items);

    // โครงสร้าง: [ช่องพิมพ์ + ปุ่มลูกศร] + แผงรายการ  (select เดิมซ่อนไว้เพื่อส่งค่าในฟอร์ม)
    const wrap = document.createElement('div');
    wrap.className = 'relative';
    const input = document.createElement('input');
    input.type = 'text';
    input.autocomplete = 'off';
    input.id = select.id;
    select.id = `${select.id}__native`;
    input.className = `${select.className} pr-10`;
    input.placeholder = select.dataset.placeholder || 'พิมพ์เพื่อค้นหา';
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-expanded', 'false');
    input.setAttribute('aria-autocomplete', 'list');
    const caret = document.createElement('button');
    caret.type = 'button';
    caret.tabIndex = -1;
    caret.setAttribute('aria-label', 'แสดงรายการทั้งหมด');
    caret.className = 'absolute inset-y-0 right-0 grid w-10 place-items-center text-slate-400 hover:text-slate-600 cursor-pointer';
    caret.innerHTML = '<svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.17l3.71-3.94a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z"/></svg>';
    const panel = document.createElement('div');
    panel.setAttribute('role', 'listbox');
    panel.className = 'absolute left-0 right-0 z-30 mt-1 hidden max-h-80 overflow-y-auto rounded border border-slate-300 bg-white py-1 shadow-lg';

    select.classList.add('hidden');
    select.required = false;
    select.after(wrap);
    wrap.append(input, caret, panel);

    let visible = [];   // รายการที่แสดงอยู่ (เรียงตามลำดับบนจอ)
    let active = -1;

    const current = () => all.find((it) => it.value === select.value);
    const showCurrent = () => { input.value = current()?.text ?? ''; };

    const mark = (text, query) => {
        const span = document.createElement('span');
        const i = query ? text.indexOf(query) : -1;
        if (i < 0) { span.textContent = text; return span; }
        const m = document.createElement('mark');
        m.className = 'rounded-sm bg-amber-100 text-inherit';
        m.textContent = text.slice(i, i + query.length);
        span.append(text.slice(0, i), m, text.slice(i + query.length));
        return span;
    };

    const render = (raw) => {
        const q = norm(raw);
        const plain = raw.trim();
        panel.replaceChildren();
        visible = [];
        // ถ้ามีรายการที่ตรงชัดเจน (คะแนน ≥ 2) จะไม่แสดงแบบตัวอักษรตกหล่น เพื่อไม่ให้รก
        const best = Math.max(0, ...all.map((it) => score(q, it.key)));
        const min = best >= 2 ? 2 : 1;

        for (const g of groups) {
            const hits = g.items.filter((it) => score(q, it.key) >= min);
            if (!hits.length) continue;
            const head = document.createElement('div');
            head.className = 'sticky top-0 z-10 border-b border-slate-100 bg-slate-50 px-3 py-1.5 text-[13px] font-semibold text-brand-800';
            head.textContent = g.label;
            panel.append(head);
            for (const it of hits) {
                const opt = document.createElement('div');
                opt.setAttribute('role', 'option');
                opt.dataset.index = visible.length;
                const selected = it.value === select.value;
                opt.setAttribute('aria-selected', selected ? 'true' : 'false');
                opt.className = `flex cursor-pointer items-center gap-1.5 py-2 pl-4 pr-3 text-sm leading-snug ${selected ? 'font-semibold text-brand-800' : 'text-slate-700'}`;
                const tick = document.createElement('span');
                tick.className = 'w-4 shrink-0 text-brand-700';
                tick.textContent = selected ? '✓' : '';
                opt.append(tick, mark(it.text, plain));
                opt.addEventListener('mousedown', (e) => { e.preventDefault(); choose(it); });
                opt.addEventListener('mousemove', () => setActive(Number(opt.dataset.index), false));
                panel.append(opt);
                visible.push({ it, el: opt });
            }
        }
        if (!visible.length) {
            const empty = document.createElement('div');
            empty.className = 'px-4 py-6 text-center text-sm text-slate-500';
            empty.textContent = `ไม่พบหน่วยงานที่ตรงกับ “${plain}” ลองพิมพ์คำสั้นลง`;
            panel.append(empty);
        }
        const sel = visible.findIndex((v) => v.it.value === select.value);
        setActive(sel >= 0 ? sel : (q ? 0 : -1), true);
    };

    const setActive = (i, scroll) => {
        visible[active]?.el.classList.remove('bg-brand-50');
        active = i;
        const v = visible[active];
        if (!v) return;
        v.el.classList.add('bg-brand-50');
        if (scroll) v.el.scrollIntoView({ block: 'nearest' });
    };

    const open = (query = '') => {
        render(query);
        panel.classList.remove('hidden');
        input.setAttribute('aria-expanded', 'true');
    };
    const close = () => {
        panel.classList.add('hidden');
        input.setAttribute('aria-expanded', 'false');
        showCurrent();
    };
    const choose = (it) => {
        select.value = it.value;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        input.classList.remove('input-error');
        wrap.parentElement.querySelector('[data-dept-error]')?.remove();
        close();
    };

    const isOpen = () => !panel.classList.contains('hidden');
    const openAll = () => {
        if (isOpen()) return;
        open('');
        input.select();
    };

    // เปิดได้ทุกครั้งที่คลิก/แตะ แม้ช่องจะโฟกัสอยู่แล้ว (เช่น หลังเพิ่งเลือกรายการ)
    input.addEventListener('focus', openAll);
    input.addEventListener('click', openAll);
    input.addEventListener('input', () => open(input.value));
    input.addEventListener('blur', close);
    caret.addEventListener('mousedown', (e) => {
        e.preventDefault();
        if (isOpen()) return close();
        if (document.activeElement === input) openAll(); else input.focus();
    });
    input.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            if (!isOpen()) return openAll();
            const n = visible.length;
            if (n) setActive((active + (e.key === 'ArrowDown' ? 1 : -1) + n) % n, true);
        } else if (e.key === 'Enter') {
            if (!panel.classList.contains('hidden')) {
                e.preventDefault();
                if (visible[active]) choose(visible[active].it);
            }
        } else if (e.key === 'Escape') {
            close();
        }
    });

    // ต้องเลือกจากรายการก่อนส่งฟอร์ม
    select.form?.addEventListener('submit', (e) => {
        if (select.value) return;
        e.preventDefault();
        input.classList.add('input-error');
        if (!wrap.parentElement.querySelector('[data-dept-error]')) {
            const p = document.createElement('p');
            p.className = 'error-text';
            p.dataset.deptError = '';
            p.textContent = 'กรุณาเลือกแผนกวิชา/ฝ่ายจากรายการ';
            wrap.after(p);
        }
        input.focus();
    });

    showCurrent();
}

document.querySelectorAll('select[data-searchable-select]').forEach(initSearchableSelect);
