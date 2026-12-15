// Buka dan tutup popup dialog
function bukaPopup(popupId) {
    const el = document.getElementById(popupId);
    if (el) {
        el.style.display = 'flex';
        el.classList.add('show');
        syncCustomSelects(el);
        syncCustomDatePickers(el);
    }
}

function tutupPopup(popupId) {
    const el = document.getElementById(popupId);
    if (el) {
        el.style.display = 'none';
        el.classList.remove('show');
    }
}

// Komponen popup konfirmasi reusable
function bukaPopupKonfirmasi(opsi) {
    const popup = document.getElementById('popup-konfirmasi-global') ||
        document.getElementById('modal-konfirmasi-global');
    if (!popup) return;

    const judulEl   = document.getElementById('konfirmasi-judul');
    const pesanEl   = document.getElementById('konfirmasi-pesan');
    const btnSubmit = document.getElementById('konfirmasi-btn-submit');
    const formEl    = document.getElementById('konfirmasi-form');
    const inputsBox = document.getElementById('konfirmasi-hidden-inputs');

    judulEl.textContent   = opsi.judul || 'Konfirmasi Tindakan';
    pesanEl.textContent   = opsi.pesan || opsi.deskripsi || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
    btnSubmit.textContent = opsi.teksTombol || 'Ya, Lanjutkan';

    const kelasBtn = opsi.kelasTombol || (opsi.berbahaya ? 'btn-danger' : 'btn-dark');
    btnSubmit.className = 'btn ' + kelasBtn;

    if (opsi.action) {
        formEl.setAttribute('action', opsi.action);
    } else {
        formEl.setAttribute('action', '#');
    }

    inputsBox.innerHTML = '';
    if (opsi.fields) {
        for (const key in opsi.fields) {
            if (Object.prototype.hasOwnProperty.call(opsi.fields, key)) {
                const input = document.createElement('input');
                input.type  = 'hidden';
                input.name  = key;
                input.value = opsi.fields[key];
                inputsBox.appendChild(input);
            }
        }
    }

    formEl.onsubmit = function (e) {
        if (!opsi.action || opsi.action === '#') {
            e.preventDefault();
            tutupPopup('popup-konfirmasi-global');
            tutupPopup('modal-konfirmasi-global');
            if (typeof opsi.onConfirm === 'function') {
                opsi.onConfirm();
            }
        }
    };

    const targetId = document.getElementById('popup-konfirmasi-global') ? 'popup-konfirmasi-global' : 'modal-konfirmasi-global';
    bukaPopup(targetId);
}

window.bukaKonfirmasi = bukaPopupKonfirmasi;

// Toggle tampilkan atau sembunyikan password
function togglePassword(inputId = 'password', iconId = 'icon-eye', labelId = 'label-toggle-pass') {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    const label = document.getElementById(labelId);
    if (!input) return;

    if (input.type === 'password') {
        input.type = 'text';
        if (icon) {
            icon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>';
        }
        if (label) {
            label.textContent = 'Sembunyikan';
        }
    } else {
        input.type = 'password';
        if (icon) {
            icon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
        }
        if (label) {
            label.textContent = 'Tampilkan';
        }
    }
}

function togglePasswordInput(inputId, btnEl) {
    const input = document.getElementById(inputId);
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        btnEl.textContent = 'Sembunyikan';
    } else {
        input.type = 'password';
        btnEl.textContent = 'Tampilkan';
    }
}

// Toggle sidebar drawer untuk layar tablet dan smartphone (Jobsheet 05 & 12 PWeb)
function initSidebarToggle() {
    const sidebar   = document.getElementById('oes-sidebar');
    const toggleBtn = document.getElementById('btn-toggle-sidebar');
    const closeBtn  = document.getElementById('btn-close-sidebar');
    const backdrop  = document.getElementById('sidebar-backdrop');

    if (!sidebar || !toggleBtn) return;

    function setSidebarState(isOpen) {
        sidebar.classList.toggle('open', isOpen);
        if (backdrop) {
            backdrop.classList.toggle('show', isOpen);
        }
        toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    }

    toggleBtn.addEventListener('click', function () {
        const willOpen = !sidebar.classList.contains('open');
        setSidebarState(willOpen);
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            setSidebarState(false);
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', function () {
            setSidebarState(false);
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && sidebar.classList.contains('open')) {
            setSidebarState(false);
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 1024 && sidebar.classList.contains('open')) {
            setSidebarState(false);
        }
    });
}

// Custom dropdown ringan untuk select.form-select (Jobsheet 05 DOM Manipulation)
function syncCustomSelects(root) {
    const scope = root || document;
    scope.querySelectorAll('.oes-select-wrap').forEach(function (wrap) {
        if (typeof wrap._syncOesSelect === 'function') {
            wrap._syncOesSelect();
        }
    });
}

function closeAllCustomSelects(exceptWrap) {
    document.querySelectorAll('.oes-select-wrap.is-open').forEach(function (wrap) {
        if (wrap === exceptWrap) return;
        wrap.classList.remove('is-open', 'open-up');
        const trigger = wrap.querySelector('.oes-select-trigger');
        if (trigger) {
            trigger.setAttribute('aria-expanded', 'false');
        }
    });
}

function initCustomSelects() {
    const selects = document.querySelectorAll('select.form-select');
    if (!selects.length) return;

    selects.forEach(function (select) {
        if (select.multiple || select.dataset.oesSelectInit === '1') return;
        select.dataset.oesSelectInit = '1';

        const wrap = document.createElement('div');
        wrap.className = 'oes-select-wrap';
        if (select.classList.contains('w-full') || select.closest('.form-group')) {
            wrap.classList.add('oes-select-full');
        }

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'oes-select-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');

        const labelSpan = document.createElement('span');
        labelSpan.className = 'oes-select-label';

        const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        chevron.setAttribute('viewBox', '0 0 24 24');
        chevron.setAttribute('fill', 'none');
        chevron.setAttribute('stroke', 'currentColor');
        chevron.setAttribute('stroke-width', '2');
        chevron.setAttribute('aria-hidden', 'true');
        chevron.setAttribute('class', 'oes-select-chevron');
        chevron.innerHTML = '<polyline points="6 9 12 15 18 9"/>';

        trigger.appendChild(labelSpan);
        trigger.appendChild(chevron);

        const menu = document.createElement('div');
        menu.className = 'oes-select-menu';
        menu.setAttribute('role', 'listbox');

        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(select);
        wrap.appendChild(trigger);
        wrap.appendChild(menu);
        select.classList.add('oes-select-native');
        select.tabIndex = -1;

        function buildOptions() {
            menu.innerHTML = '';
            const currentOpt = select.options[select.selectedIndex] || select.options[0];
            labelSpan.textContent = currentOpt ? currentOpt.textContent.trim() : '';
            trigger.disabled = select.disabled;

            Array.from(select.options).forEach(function (opt) {
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'oes-select-option';
                item.setAttribute('role', 'option');
                item.disabled = opt.disabled;

                const isSelected = (opt.value === select.value);
                if (isSelected) {
                    item.classList.add('is-selected');
                    item.setAttribute('aria-selected', 'true');
                }

                const textEl = document.createElement('span');
                textEl.textContent = opt.textContent.trim();
                item.appendChild(textEl);

                if (isSelected) {
                    const check = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                    check.setAttribute('viewBox', '0 0 24 24');
                    check.setAttribute('fill', 'none');
                    check.setAttribute('stroke', 'currentColor');
                    check.setAttribute('stroke-width', '2.4');
                    check.setAttribute('aria-hidden', 'true');
                    check.setAttribute('class', 'oes-select-check');
                    check.innerHTML = '<polyline points="20 6 9 17 4 12"/>';
                    item.appendChild(check);
                }

                item.addEventListener('click', function () {
                    if (opt.disabled) return;
                    const changed = (select.value !== opt.value);
                    select.value = opt.value;
                    buildOptions();
                    closeAllCustomSelects();
                    if (changed) {
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });

                menu.appendChild(item);
            });
        }

        wrap._syncOesSelect = buildOptions;
        buildOptions();

        select.addEventListener('change', buildOptions);

        trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            if (select.disabled) return;

            const willOpen = !wrap.classList.contains('is-open');
            closeAllCustomSelects(wrap);

            if (willOpen) {
                buildOptions();
                const rect = trigger.getBoundingClientRect();
                const spaceBelow = window.innerHeight - rect.bottom;
                wrap.classList.toggle('open-up', spaceBelow < 220 && rect.top > spaceBelow);
                wrap.classList.add('is-open');
                trigger.setAttribute('aria-expanded', 'true');
            } else {
                wrap.classList.remove('is-open', 'open-up');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.oes-select-wrap')) {
            closeAllCustomSelects();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAllCustomSelects();
        }
    });
}

function initCollapsibleDescriptions() {
    const wraps = document.querySelectorAll('.proker-desc-wrap');
    if (!wraps.length) return;

    function syncToggleVisibility() {
        wraps.forEach(function (wrap) {
            const textEl = wrap.querySelector('.proker-desc-text');
            const btn    = wrap.querySelector('.proker-desc-toggle');
            if (!textEl || !btn) return;

            const wasExpanded = !textEl.classList.contains('is-clamped');
            if (wasExpanded) textEl.classList.add('is-clamped');
            const overflows = textEl.scrollHeight > textEl.clientHeight + 2;
            if (wasExpanded) textEl.classList.remove('is-clamped');

            btn.hidden = !overflows;
            if (!overflows) {
                textEl.classList.add('is-clamped');
                btn.setAttribute('aria-expanded', 'false');
                btn.textContent = 'Selengkapnya';
            }
        });
    }

    wraps.forEach(function (wrap) {
        const textEl = wrap.querySelector('.proker-desc-text');
        const btn    = wrap.querySelector('.proker-desc-toggle');
        if (!textEl || !btn) return;

        btn.addEventListener('click', function () {
            const expanded = !textEl.classList.toggle('is-clamped');
            btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            btn.textContent = expanded ? 'Lebih sedikit' : 'Selengkapnya';
        });
    });

    syncToggleVisibility();
    window.addEventListener('resize', syncToggleVisibility);
}

function unlockFormSubmit(form) {
    if (!form) return;
    form.dataset.submitting = '';
    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (btn) {
        btn.disabled = false;
        if (btn.dataset.origText) {
            btn.textContent = btn.dataset.origText;
            delete btn.dataset.origText;
        }
    });
}

function lockFormSubmit(form, loadingText) {
    if (!form) return true;
    if (form.dataset.submitting === '1') {
        return false;
    }
    form.dataset.submitting = '1';
    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (btn) {
        if (!btn.dataset.origText) {
            btn.dataset.origText = btn.textContent;
        }
        btn.disabled = true;
        if (loadingText && btn.tagName === 'BUTTON') {
            btn.textContent = loadingText;
        }
    });
    return true;
}

function initActiveTabScroll() {
    const STORAGE_KEY = 'oes_tab_scroll_state';
    const tabsEl  = document.querySelector('.oes-tabs');
    const pillsEl = document.querySelector('.jd-pills');

    // Simpan posisi scroll tepat sebelum klik tab / pill agar tidak loncat
    document.querySelectorAll('.oes-tabs a.oes-tab, .jd-pills a.btn').forEach(function (link) {
        link.addEventListener('click', function () {
            try {
                sessionStorage.setItem(STORAGE_KEY, JSON.stringify({
                    path: window.location.pathname,
                    y: window.scrollY,
                    tabLeft: tabsEl ? tabsEl.scrollLeft : 0,
                    pillLeft: pillsEl ? pillsEl.scrollLeft : 0,
                    ts: Date.now()
                }));
            } catch (e) {}
        });
    });

    let saved = null;
    try {
        const raw = sessionStorage.getItem(STORAGE_KEY);
        if (raw) {
            const parsed = JSON.parse(raw);
            sessionStorage.removeItem(STORAGE_KEY);
            if (parsed && parsed.path === window.location.pathname && (Date.now() - parsed.ts) < 5000) {
                saved = parsed;
            }
        }
    } catch (e) {}

    if (saved && typeof saved.y === 'number') {
        window.scrollTo(0, saved.y);
    }

    function glideContainerToActive(container, prevLeft) {
        if (!container || container.scrollWidth <= container.clientWidth) return;
        const activeItem = container.querySelector('.oes-tab.active, .btn-dark');
        if (!activeItem) return;

        const targetLeft = Math.max(
            0,
            activeItem.offsetLeft - (container.clientWidth - activeItem.offsetWidth) / 2
        );

        if (typeof prevLeft === 'number') {
            container.scrollLeft = prevLeft;
            requestAnimationFrame(function () {
                container.scrollTo({ left: targetLeft, behavior: 'smooth' });
            });
        } else {
            container.scrollLeft = targetLeft;
        }
    }

    glideContainerToActive(tabsEl, saved ? saved.tabLeft : null);
    glideContainerToActive(pillsEl, saved ? saved.pillLeft : null);
}

// Custom Date Picker OES (kunci & disable penuh tanggal < min dan > max di Android, iOS, & Desktop)
const OES_MONTHS_ID = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];
const OES_MONTHS_SHORT_ID = [
    'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'
];

function formatYmdIndo(ymd) {
    if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return '';
    const parts = ymd.split('-');
    const y = parts[0];
    const m = parseInt(parts[1], 10) - 1;
    const d = parseInt(parts[2], 10);
    return d + ' ' + (OES_MONTHS_SHORT_ID[m] || parts[1]) + ' ' + y;
}

function getTodayYmdOes() {
    const now = new Date();
    const y = now.getFullYear();
    const m = String(now.getMonth() + 1).padStart(2, '0');
    const d = String(now.getDate()).padStart(2, '0');
    return y + '-' + m + '-' + d;
}

function syncCustomDatePickers(scope) {
    const root = scope || document;
    root.querySelectorAll('.oes-date-wrap').forEach(function (wrap) {
        const input = wrap.querySelector('input[type="date"]');
        const trigger = wrap.querySelector('.oes-date-trigger');
        const label = wrap.querySelector('.oes-date-trigger-label');
        if (!input || !trigger || !label) return;

        const formatted = formatYmdIndo(input.value);
        label.textContent = formatted || 'Pilih tanggal...';
        trigger.classList.toggle('is-placeholder', !formatted);
        trigger.disabled = !!input.disabled;
    });
}

function initCustomDatePickers() {
    const dateInputs = document.querySelectorAll('input[type="date"].form-control');
    if (!dateInputs.length) return;

    let overlay = document.getElementById('oes-date-overlay');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'oes-date-overlay';
        overlay.className = 'oes-date-overlay';
        overlay.hidden = true;
        overlay.innerHTML =
            '<div class="oes-date-panel" role="dialog" aria-modal="true" aria-label="Pilih Tanggal">' +
                '<div class="oes-date-head">' +
                    '<button type="button" class="oes-date-nav" id="oes-date-prev" aria-label="Bulan sebelumnya">&lsaquo;</button>' +
                    '<div class="oes-date-month-title" id="oes-date-title"></div>' +
                    '<button type="button" class="oes-date-nav" id="oes-date-next" aria-label="Bulan berikutnya">&rsaquo;</button>' +
                '</div>' +
                '<div class="oes-date-weekdays"><span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span></div>' +
                '<div class="oes-date-grid" id="oes-date-grid"></div>' +
                '<div class="oes-date-range-hint" id="oes-date-hint" hidden></div>' +
                '<div class="oes-date-foot">' +
                    '<button type="button" class="oes-date-foot-btn" id="oes-date-clear">Kosongkan</button>' +
                    '<div class="oes-date-foot-right">' +
                        '<button type="button" class="oes-date-foot-btn" id="oes-date-today">Hari Ini</button>' +
                        '<button type="button" class="oes-date-foot-btn" id="oes-date-close">Tutup</button>' +
                    '</div>' +
                '</div>' +
            '</div>';
        document.body.appendChild(overlay);
    }

    const titleEl  = overlay.querySelector('#oes-date-title');
    const gridEl   = overlay.querySelector('#oes-date-grid');
    const hintEl   = overlay.querySelector('#oes-date-hint');
    const prevBtn  = overlay.querySelector('#oes-date-prev');
    const nextBtn  = overlay.querySelector('#oes-date-next');
    const clearBtn = overlay.querySelector('#oes-date-clear');
    const todayBtn = overlay.querySelector('#oes-date-today');
    const closeBtn = overlay.querySelector('#oes-date-close');

    let activeInput = null;
    let viewYear = new Date().getFullYear();
    let viewMonth = new Date().getMonth();

    function closePicker() {
        overlay.hidden = true;
        activeInput = null;
    }

    function applyValue(ymd) {
        if (!activeInput) return;
        const target = activeInput;
        target.value = ymd;
        target.dispatchEvent(new Event('input', { bubbles: true }));
        target.dispatchEvent(new Event('change', { bubbles: true }));
        closePicker();
        setTimeout(function () {
            syncCustomDatePickers(target.form || document);
        }, 0);
    }

    function renderCalendar() {
        if (!activeInput) return;
        const minYmd   = (activeInput.min || '').slice(0, 10);
        const maxYmd   = (activeInput.max || '').slice(0, 10);
        const curYmd   = (activeInput.value || '').slice(0, 10);
        const todayYmd = getTodayYmdOes();

        titleEl.textContent = OES_MONTHS_ID[viewMonth] + ' ' + viewYear;

        // Disable navigasi bulan jika seluruh bulan sebelumnya/berikutnya di luar batas
        const prevMonthLast = new Date(viewYear, viewMonth, 0);
        const prevLastYmd = prevMonthLast.getFullYear() + '-' +
            String(prevMonthLast.getMonth() + 1).padStart(2, '0') + '-' +
            String(prevMonthLast.getDate()).padStart(2, '0');
        prevBtn.disabled = !!(minYmd && prevLastYmd < minYmd);

        const nextMonthFirst = new Date(viewYear, viewMonth + 1, 1);
        const nextFirstYmd = nextMonthFirst.getFullYear() + '-' +
            String(nextMonthFirst.getMonth() + 1).padStart(2, '0') + '-01';
        nextBtn.disabled = !!(maxYmd && nextFirstYmd > maxYmd);

        // Info batas tanggal
        if (minYmd && maxYmd) {
            hintEl.textContent = 'Rentang aktif: ' + formatYmdIndo(minYmd) + ' – ' + formatYmdIndo(maxYmd);
            hintEl.hidden = false;
        } else if (minYmd) {
            hintEl.textContent = 'Minimal tanggal: ' + formatYmdIndo(minYmd);
            hintEl.hidden = false;
        } else if (maxYmd) {
            hintEl.textContent = 'Maksimal tanggal: ' + formatYmdIndo(maxYmd);
            hintEl.hidden = false;
        } else {
            hintEl.hidden = true;
        }

        // Tombol Kosongkan & Hari Ini
        clearBtn.hidden = !!activeInput.required;
        const todayDisabled = (minYmd && todayYmd < minYmd) || (maxYmd && todayYmd > maxYmd);
        todayBtn.disabled = !!todayDisabled;

        // Render sel tanggal
        gridEl.innerHTML = '';
        const firstDay = new Date(viewYear, viewMonth, 1).getDay();
        const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();

        for (let i = 0; i < firstDay; i++) {
            const pad = document.createElement('span');
            gridEl.appendChild(pad);
        }

        const ymPrefix = viewYear + '-' + String(viewMonth + 1).padStart(2, '0') + '-';
        for (let day = 1; day <= daysInMonth; day++) {
            const ymd = ymPrefix + String(day).padStart(2, '0');
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'oes-date-cell';
            btn.textContent = String(day);

            const isOut = (minYmd && ymd < minYmd) || (maxYmd && ymd > maxYmd);
            if (isOut) {
                btn.disabled = true;
            }
            if (ymd === todayYmd) {
                btn.classList.add('is-today');
            }
            if (ymd === curYmd) {
                btn.classList.add('is-selected');
            }

            if (!isOut) {
                btn.addEventListener('click', function () {
                    applyValue(ymd);
                });
            }
            gridEl.appendChild(btn);
        }
    }

    function openPickerFor(input) {
        if (input.disabled || input.readOnly) return;
        activeInput = input;

        const minYmd   = (input.min || '').slice(0, 10);
        const maxYmd   = (input.max || '').slice(0, 10);
        const curYmd   = (input.value || '').slice(0, 10);
        const todayYmd = getTodayYmdOes();

        let seed = curYmd;
        if (!seed || !/^\d{4}-\d{2}-\d{2}$/.test(seed)) {
            if ((!minYmd || todayYmd >= minYmd) && (!maxYmd || todayYmd <= maxYmd)) {
                seed = todayYmd;
            } else if (minYmd) {
                seed = minYmd;
            } else if (maxYmd) {
                seed = maxYmd;
            } else {
                seed = todayYmd;
            }
        }
        const parts = seed.split('-');
        viewYear  = parseInt(parts[0], 10);
        viewMonth = parseInt(parts[1], 10) - 1;

        renderCalendar();
        overlay.hidden = false;
    }

    prevBtn.addEventListener('click', function () {
        if (prevBtn.disabled) return;
        viewMonth--;
        if (viewMonth < 0) { viewMonth = 11; viewYear--; }
        renderCalendar();
    });

    nextBtn.addEventListener('click', function () {
        if (nextBtn.disabled) return;
        viewMonth++;
        if (viewMonth > 11) { viewMonth = 0; viewYear++; }
        renderCalendar();
    });

    clearBtn.addEventListener('click', function () {
        applyValue('');
    });

    todayBtn.addEventListener('click', function () {
        if (todayBtn.disabled) return;
        applyValue(getTodayYmdOes());
    });

    closeBtn.addEventListener('click', closePicker);
    overlay.addEventListener('click', function (e) {
        if (e.target === overlay) closePicker();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !overlay.hidden) closePicker();
    });

    dateInputs.forEach(function (input) {
        if (input.dataset.oesDateInit === '1') return;
        input.dataset.oesDateInit = '1';

        const wrap = document.createElement('div');
        wrap.className = 'oes-date-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);
        input.classList.add('oes-date-native');
        input.tabIndex = -1;

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'oes-date-trigger';
        trigger.innerHTML =
            '<span class="oes-date-trigger-label"></span>' +
            '<span class="oes-date-trigger-icon" aria-hidden="true">' +
                '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">' +
                    '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>' +
                    '<line x1="16" y1="2" x2="16" y2="6"></line>' +
                    '<line x1="8" y1="2" x2="8" y2="6"></line>' +
                    '<line x1="3" y1="10" x2="21" y2="10"></line>' +
                '</svg>' +
            '</span>';
        wrap.appendChild(trigger);

        trigger.addEventListener('click', function () {
            openPickerFor(input);
        });

        input.addEventListener('change', function () {
            syncCustomDatePickers(wrap.parentNode || document);
        });
    });

    syncCustomDatePickers(document);
}

/**
 * Clickable Cards global (.oes-card-clickable & .oes-row-clickable).
 * Mendukung data-card-href (navigasi + Ctrl/Cmd+Click tab baru) dan
 * data-card-trigger (klik tombol aksi di dalam kartu) tanpa mengganggu
 * tombol/link internal maupun seleksi teks.
 */
function initClickableCards() {
    const INTERACTIVE_SELECTOR = 'a, button, input, select, textarea, label, summary, [role="button"]';

    function activateCard(card, openNewTab) {
        const href = card.getAttribute('data-card-href');
        if (href) {
            if (openNewTab) {
                window.open(href, '_blank', 'noopener');
            } else {
                window.location.href = href;
            }
            return;
        }
        const triggerSel = card.getAttribute('data-card-trigger');
        if (triggerSel) {
            const btn = card.querySelector(triggerSel);
            if (btn && !btn.disabled) {
                btn.click();
            }
        }
    }

    document.addEventListener('click', function (e) {
        const card = e.target.closest('.oes-card-clickable, .oes-row-clickable');
        if (!card) return;
        if (e.target.closest(INTERACTIVE_SELECTOR)) return;

        const selection = window.getSelection ? window.getSelection().toString().trim() : '';
        if (selection.length > 0) return;

        activateCard(card, e.ctrlKey || e.metaKey);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' && e.key !== ' ') return;
        const card = e.target.closest('.oes-card-clickable, .oes-row-clickable');
        if (!card || e.target !== card) return;
        e.preventDefault();
        activateCard(card, e.ctrlKey || e.metaKey);
    });
}

document.addEventListener('DOMContentLoaded', function () {
    initSidebarToggle();
    initCustomSelects();
    initCustomDatePickers();
    initCollapsibleDescriptions();
    initActiveTabScroll();
    initClickableCards();

    window.addEventListener('pageshow', function () {
        document.querySelectorAll('form[data-submitting="1"]').forEach(unlockFormSubmit);
    });

    const avatarBtn = document.getElementById('topbar-avatar-btn');
    const dropdown  = document.getElementById('profile-dropdown');

    if (avatarBtn && dropdown) {
        avatarBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            dropdown.classList.toggle('show');
        });

        document.addEventListener('click', function () {
            dropdown.classList.remove('show');
        });
    }

    const backdrops = document.querySelectorAll('.popup-backdrop, .popup-overlay, .modal-backdrop, .modal-overlay');
    backdrops.forEach(function (backdrop) {
        backdrop.addEventListener('click', function (e) {
            if (e.target === backdrop) {
                backdrop.classList.remove('show');
                backdrop.style.display = 'none';
            }
        });
    });

    const closeButtons = document.querySelectorAll('[data-popup-close], [data-modal-close]');
    closeButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.getAttribute('data-popup-close') || btn.getAttribute('data-modal-close');
            if (targetId) {
                tutupPopup(targetId);
            }
        });
    });

    const flashToast = document.querySelector('.flash-banner');
    if (flashToast) {
        setTimeout(function () {
            flashToast.classList.add('hide-toast');
            setTimeout(function () {
                flashToast.remove();
            }, 300);
        }, 4000);
    }
});
