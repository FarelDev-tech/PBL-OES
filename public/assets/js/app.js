// Buka dan tutup popup dialog
function bukaPopup(popupId) {
    const el = document.getElementById(popupId);
    if (el) {
        el.style.display = 'flex';
        el.classList.add('show');
        syncCustomSelects(el);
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
    const containers = document.querySelectorAll('.oes-tabs, .jd-pills');
    containers.forEach(function (container) {
        if (container.scrollWidth <= container.clientWidth) return;
        const activeItem = container.querySelector('.oes-tab.active, .btn-dark');
        if (!activeItem) return;

        const targetLeft = activeItem.offsetLeft - (container.clientWidth - activeItem.offsetWidth) / 2;
        container.scrollLeft = Math.max(0, targetLeft);
    });
}

document.addEventListener('DOMContentLoaded', function () {
    initSidebarToggle();
    initCustomSelects();
    initCollapsibleDescriptions();
    initActiveTabScroll();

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
