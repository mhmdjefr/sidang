        <!-- Deployment tracking: pembagian bimbingan diproses per mahasiswa. -->
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('form:filled', function (e) {
    var modalEl = e.target;
    if (!modalEl.querySelectorAll) return;

    var locked = e.detail && e.detail.mode === 'detail';
    var selectedStatus = modalEl.querySelector('input[name="status"]:checked');

    modalEl.querySelectorAll('.js-status-choice').forEach(function (choice) {
        var input = choice.querySelector('input[name="status"]');
        choice.classList.toggle('d-none', locked && selectedStatus && input !== selectedStatus);
    });
}, true);

(function () {
    var shell    = document.getElementById('appShell');
    var toggle   = document.getElementById('sidebarToggle');
    var backdrop = document.getElementById('sbBackdrop');
 
    if (toggle) {
        toggle.addEventListener('click', function () {
            shell.classList.toggle('sidebar-open');
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', function () {
            shell.classList.remove('sidebar-open');
        });
    }
})();

document.querySelectorAll('.sort-dropdown').forEach(function (dropdown) {
    var input = dropdown.querySelector('input[name="sort"]');
    var label = dropdown.querySelector('button.form-select span');

    dropdown.querySelectorAll('.sort-item').forEach(function (item) {
        item.addEventListener('click', function () {
            // 1. simpan nilai untuk form
            input.value = item.dataset.value;

            // 2. ganti tulisan "Urutkan" dengan pilihan
            label.textContent = item.textContent.trim();

            // 3. pindahkan baris biru muda dan centang ke pilihan ini
            dropdown.querySelectorAll('.sort-item').forEach(function (i) {
                i.classList.remove('is-selected');
            });
            item.classList.add('is-selected');

            // 4. aktifkan baris di bawah ini kalau logika pencarian sudah jalan
            // dropdown.closest('form').submit();
        });
    });
});

document.querySelectorAll('.js-flash-notification').forEach(function (notification) {
    window.setTimeout(function () {
        notification.classList.add('is-hiding');
        window.setTimeout(function () {
            if (notification.parentNode) notification.parentNode.removeChild(notification);
        }, 500);
    }, 2000);
});

(function () {
    function setDropdownOpen(wrapper, open, focusChoice) {
        var trigger = wrapper.querySelector('.js-rubrik-select-trigger');
        var options = wrapper.querySelector('.js-rubrik-select-options');
        var arrow = wrapper.querySelector('.js-combobox-arrow');

        wrapper.classList.toggle('is-open', open);
        options.classList.toggle('d-none', !open);
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (arrow) arrow.classList.toggle('is-open', open);

        if (open) {
            options.classList.remove('dropup');
            var modalBody = wrapper.closest('.modal-scroll-body .modal-body');
            if (modalBody) {
                var triggerRect = trigger.getBoundingClientRect();
                var bodyRect = modalBody.getBoundingClientRect();
                var below = bodyRect.bottom - triggerRect.bottom;
                var above = triggerRect.top - bodyRect.top;
                var listHeight = Math.min(options.scrollHeight, 256);
                var openUp = below < listHeight && above > below;
                var available = openUp ? above : below;

                options.classList.toggle('dropup', openUp);
                options.style.maxHeight = Math.max(0, Math.min(256, available - 4)) + 'px';
            }
        } else {
            options.style.removeProperty('max-height');
        }

        if (open && focusChoice) {
            var choices = Array.prototype.slice.call(options.querySelectorAll('.js-rubrik-select-choice:not(:disabled)'));
            var selected = choices.find(function (choice) {
                return choice.getAttribute('aria-selected') === 'true';
            });
            (selected || choices[0] || trigger).focus();
        }
    }

    document.querySelectorAll('.js-rubrik-select').forEach(function (wrapper) {
        var select = wrapper.querySelector('.js-rubrik-select-native');
        var trigger = wrapper.querySelector('.js-rubrik-select-trigger');
        var label = wrapper.querySelector('.js-rubrik-select-label');
        var options = wrapper.querySelector('.js-rubrik-select-options');
        var arrow = wrapper.querySelector('.js-combobox-arrow');
        var error = wrapper.querySelector('.js-rubrik-select-error');
        var form = select.form;
        var fieldLabel = document.getElementById(select.id + '-label');
        var required = select.required;

        select.dataset.required = required ? 'true' : 'false';
        select.required = false;
        select.classList.add('d-none');
        select.setAttribute('aria-hidden', 'true');
        select.tabIndex = -1;
        if (fieldLabel) fieldLabel.htmlFor = trigger.id;
        trigger.classList.remove('d-none');

        Array.prototype.forEach.call(select.options, function (option) {
            var choice = document.createElement('button');
            choice.type = 'button';
            choice.className = 'list-group-item list-group-item-action text-start js-rubrik-select-choice';
            choice.setAttribute('role', 'option');
            choice.setAttribute('aria-selected', 'false');
            choice.dataset.value = option.value;
            choice.textContent = option.textContent.trim();
            choice.disabled = option.disabled;
            options.appendChild(choice);
        });

        function syncSelection() {
            var selectedOption = select.options[select.selectedIndex];
            label.textContent = selectedOption ? selectedOption.textContent.trim() : '';
            Array.prototype.forEach.call(options.querySelectorAll('.js-rubrik-select-choice'), function (choice) {
                var selected = selectedOption && choice.dataset.value === selectedOption.value;
                choice.classList.toggle('active', Boolean(selected));
                choice.setAttribute('aria-selected', selected ? 'true' : 'false');
            });
            if (select.value === '' && trigger.classList.contains('is-invalid')) {
                trigger.setAttribute('aria-invalid', 'true');
            } else {
                trigger.removeAttribute('aria-invalid');
            }
            if (select.value !== '') {
                trigger.classList.remove('is-invalid');
                trigger.removeAttribute('aria-invalid');
                error.classList.remove('d-block');
                error.classList.add('d-none');
            }
        }

        syncSelection();

        trigger.addEventListener('click', function () {
            var open = !wrapper.classList.contains('is-open');
            document.querySelectorAll('.js-rubrik-select.is-open').forEach(function (other) {
                if (other !== wrapper) setDropdownOpen(other, false, false);
            });
            setDropdownOpen(wrapper, open, false);
        });

        trigger.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                setDropdownOpen(wrapper, true, true);
            } else if (event.key === 'Escape') {
                setDropdownOpen(wrapper, false, false);
            }
        });

        options.addEventListener('click', function (event) {
            var choice = event.target.closest('.js-rubrik-select-choice');
            if (!choice || choice.disabled) return;

            select.value = choice.dataset.value;
            select.dispatchEvent(new Event('change', { bubbles: true }));
            syncSelection();
            setDropdownOpen(wrapper, false, false);
            trigger.focus();
        });

        options.addEventListener('keydown', function (event) {
            var choice = event.target.closest('.js-rubrik-select-choice');
            if (!choice) return;

            var choices = Array.prototype.slice.call(options.querySelectorAll('.js-rubrik-select-choice:not(:disabled)'));
            var index = choices.indexOf(choice);
            if (event.key === 'Escape') {
                event.preventDefault();
                setDropdownOpen(wrapper, false, false);
                trigger.focus();
            } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                var direction = event.key === 'ArrowDown' ? 1 : -1;
                choices[(index + direction + choices.length) % choices.length].focus();
            } else if (event.key === 'Home' || event.key === 'End') {
                event.preventDefault();
                choices[event.key === 'Home' ? 0 : choices.length - 1].focus();
            }
        });

        select.addEventListener('change', syncSelection);

        if (form && !form.dataset.rubrikSelectValidationBound) {
            form.dataset.rubrikSelectValidationBound = 'true';
            form.addEventListener('submit', function (event) {
                var invalidSelect = Array.prototype.find.call(
                    form.querySelectorAll('.js-rubrik-select-native[data-required="true"]'),
                    function (field) {
                        return field.value === '';
                    }
                );
                if (!invalidSelect) return;

                event.preventDefault();
                var invalidWrapper = invalidSelect.closest('.js-rubrik-select');
                var invalidTrigger = invalidWrapper.querySelector('.js-rubrik-select-trigger');
                invalidTrigger.classList.add('is-invalid');
                invalidTrigger.setAttribute('aria-invalid', 'true');
                invalidWrapper.querySelector('.js-rubrik-select-error').classList.replace('d-none', 'd-block');
                invalidTrigger.focus();
            });
        }

        if (form) {
            form.addEventListener('reset', function () {
                window.setTimeout(function () {
                    trigger.classList.remove('is-invalid');
                    trigger.removeAttribute('aria-invalid');
                    error.classList.remove('d-block');
                    error.classList.add('d-none');
                    syncSelection();
                    setDropdownOpen(wrapper, false, false);
                }, 0);
            });
        }

        if (arrow) arrow.classList.remove('is-open');
    });

    document.addEventListener('click', function (event) {
        if (event.target.closest('.js-rubrik-select')) return;
        document.querySelectorAll('.js-rubrik-select.is-open').forEach(function (wrapper) {
            setDropdownOpen(wrapper, false, false);
        });
    });
})();

document.querySelectorAll('.js-pembagian-form').forEach(function (form) {
    // =============================================================
    // 1. COMBOBOX DOSEN (pada form Tambah)
    // =============================================================
    var dosenWrapper = form.querySelector('.js-dosen-wrapper');
    var dosenInput, dosenOptions, dosenArrow, dosenHidden, dosenChoices, dosenEmpty;
    var selectedDosenLabel = '';

    if (dosenWrapper) {
        dosenInput   = dosenWrapper.querySelector('.js-dosen-search');
        dosenOptions = dosenWrapper.querySelector('.js-dosen-options');
        dosenArrow   = dosenWrapper.querySelector('.js-combobox-arrow');
        dosenHidden  = dosenWrapper.querySelector('.js-dosen-id');
        dosenChoices = Array.prototype.slice.call(dosenOptions.querySelectorAll('.js-dosen-choice'));
        dosenEmpty   = dosenOptions.querySelector('.js-dosen-empty');

        function toggleDosenDropdown(open) {
            dosenOptions.classList.toggle('d-none', !open);
            if (dosenArrow) dosenArrow.classList.toggle('is-open', open);
            dosenInput.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        function filterDosenChoices(open) {
            var query = dosenInput.value.trim().toLocaleLowerCase();
            if (query === selectedDosenLabel.toLocaleLowerCase()) {
                query = '';
            }
            var matches = 0;
            dosenChoices.forEach(function (choice) {
                var visible = choice.dataset.search.toLocaleLowerCase().indexOf(query) !== -1;
                choice.classList.toggle('d-none', !visible);
                if (visible) matches++;
            });
            if (dosenEmpty) dosenEmpty.classList.toggle('d-none', matches > 0);
            toggleDosenDropdown(open);
        }

        function selectDosen(choice) {
            dosenHidden.value = choice.dataset.dosenId;
            selectedDosenLabel = choice.dataset.label;
            dosenInput.value = selectedDosenLabel;
            dosenInput.setCustomValidity('');

            dosenChoices.forEach(function (c) {
                var isSelected = (c === choice);
                c.classList.toggle('active', isSelected);
                c.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            });

            toggleDosenDropdown(false);
        }

        dosenInput.addEventListener('click', function () {
            var isOpen = !dosenOptions.classList.contains('d-none');
            if (isOpen) {
                toggleDosenDropdown(false);
            } else {
                filterDosenChoices(true);
            }
        });

        dosenInput.addEventListener('input', function () {
            dosenInput.setCustomValidity('');
            if (dosenInput.value !== selectedDosenLabel) {
                dosenHidden.value = '';
                selectedDosenLabel = '';
                dosenChoices.forEach(function (c) {
                    c.classList.remove('active');
                    c.setAttribute('aria-selected', 'false');
                });
            }
            filterDosenChoices(true);
        });

        dosenOptions.addEventListener('click', function (event) {
            var choice = event.target.closest('.js-dosen-choice');
            if (choice) selectDosen(choice);
        });

        dosenInput.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                toggleDosenDropdown(false);
            } else if (event.key === 'Enter' && !dosenOptions.classList.contains('d-none')) {
                event.preventDefault();
                var firstChoice = dosenChoices.find(function (choice) {
                    return !choice.classList.contains('d-none');
                });
                if (firstChoice) selectDosen(firstChoice);
            }
        });

        form.addEventListener('submit', function (event) {
            if (!dosenHidden.value || dosenHidden.value === '0') {
                event.preventDefault();
                dosenInput.setCustomValidity('Pilih dosen pembimbing terlebih dahulu.');
                dosenInput.reportValidity();
            }
        });
    }

    // =============================================================
    // 2. COMBOBOX MAHASISWA (pada form Tambah & Edit)
    // =============================================================
    var mhsWrapper = form.querySelector('.js-student-wrapper');
    var search     = form.querySelector('.js-student-search');
    var options    = form.querySelector('.js-student-options');
    var selected   = form.querySelector('.js-selected-students');
    var mhsArrow   = mhsWrapper ? mhsWrapper.querySelector('.js-combobox-arrow') : null;

    if (search && options && selected) {
        var choices     = Array.prototype.slice.call(options.querySelectorAll('.js-student-choice'));
        var emptyChoice = options.querySelector('.js-student-empty');

        function isSelected(studentId) {
            return Array.prototype.some.call(
                selected.querySelectorAll('[data-selected-student-id]'),
                function (input) {
                    return input.dataset.selectedStudentId === studentId;
                }
            );
        }

        function updateEmptyState() {
            var emptyStudents = selected.querySelector('.js-no-students');
            var hasStudents   = selected.querySelector('.js-selected-student');
            if (emptyStudents) emptyStudents.classList.toggle('d-none', Boolean(hasStudents));
        }

        function toggleMhsDropdown(open) {
            options.classList.toggle('d-none', !open);
            if (mhsArrow) mhsArrow.classList.toggle('is-open', open);
            search.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        function filterChoices(showOptions) {
            var query = search.value.trim().toLocaleLowerCase();
            var matches = 0;
            choices.forEach(function (choice) {
                var visible = !isSelected(choice.dataset.studentId)
                    && choice.dataset.search.toLocaleLowerCase().indexOf(query) !== -1;
                choice.classList.toggle('d-none', !visible);
                if (visible) matches++;
            });
            if (emptyChoice) emptyChoice.classList.toggle('d-none', matches > 0);
            toggleMhsDropdown(showOptions);
        }

        function createStudentRow(mahasiswa, studentId) {
            var row = document.createElement('div');
            row.className = 'd-flex align-items-center gap-3 border-bottom py-2 js-selected-student';
            row.dataset.selectedStudentId = studentId;

            var details = document.createElement('div');
            details.className = 'flex-grow-1 min-w-0';
            var name = document.createElement('div');
            name.className = 'fw-semibold';
            name.textContent = mahasiswa.nama || '';
            var sub = document.createElement('div');
            sub.className = 'small text-secondary';
            var line = 'NIM ' + (mahasiswa.nim || '');
            if (mahasiswa.program_studi) line += ' • ' + mahasiswa.program_studi;
            if (mahasiswa.kelas) line += ' • ' + mahasiswa.kelas;
            sub.textContent = line;
            details.appendChild(name);
            details.appendChild(sub);

            var remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'btn btn-link text-danger p-1 js-remove-student';
            remove.dataset.studentId = studentId;
            remove.title = 'Hapus mahasiswa ini';
            remove.setAttribute('aria-label', 'Hapus mahasiswa ini');
            var icon = document.createElement('i');
            icon.className = 'bi bi-x-lg';
            remove.appendChild(icon);

            row.appendChild(details);
            row.appendChild(remove);
            return row;
        }

        function addStudent(choice) {
            var studentId = choice.dataset.studentId;
            if (isSelected(studentId)) return;

            var hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'mahasiswa_ids[]';
            hidden.value = studentId;
            hidden.dataset.selectedStudentId = studentId;
            selected.insertBefore(hidden, selected.firstChild);

            var mahasiswa = JSON.parse(choice.dataset.student || '{}');
            selected.appendChild(createStudentRow(mahasiswa, studentId));

            search.value = '';
            updateEmptyState();
            filterChoices(false);
        }

        options.addEventListener('click', function (event) {
            var choice = event.target.closest('.js-student-choice');
            if (choice) addStudent(choice);
        });

        selected.addEventListener('click', function (event) {
            var remove = event.target.closest('.js-remove-student');
            if (!remove) return;

            var studentId = remove.dataset.studentId;
            Array.prototype.forEach.call(
                selected.querySelectorAll('[data-selected-student-id], .js-selected-student'),
                function (item) {
                    if (item.dataset.selectedStudentId === studentId) {
                        item.remove();
                    }
                }
            );
            updateEmptyState();
            filterChoices(false);
        });

        search.addEventListener('click', function () {
            var isOpen = !options.classList.contains('d-none');
            if (isOpen) {
                toggleMhsDropdown(false);
            } else {
                filterChoices(true);
            }
        });

        search.addEventListener('input', function () {
            filterChoices(true);
        });

        search.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                toggleMhsDropdown(false);
            } else if (event.key === 'Enter' && !options.classList.contains('d-none')) {
                event.preventDefault();
                var firstChoice = choices.find(function (choice) {
                    return !choice.classList.contains('d-none');
                });
                if (firstChoice) addStudent(firstChoice);
            }
        });

        updateEmptyState();
    }

    // =============================================================
    // 3. TUTUP DROPDOWN SAAT TIDAK TERPILIH (KLIK DI LUAR COMBOBOX)
    // =============================================================
    document.addEventListener('click', function (event) {
        if (dosenWrapper && !dosenWrapper.contains(event.target)) {
            toggleDosenDropdown(false);
            if (dosenHidden && !dosenHidden.value) {
                dosenInput.value = '';
            } else if (selectedDosenLabel) {
                dosenInput.value = selectedDosenLabel;
            }
        }
        if (mhsWrapper && !mhsWrapper.contains(event.target)) {
            if (typeof toggleMhsDropdown === 'function') {
                toggleMhsDropdown(false);
            }
        }
    });
});

document.querySelectorAll('.js-assessment-skripsi-form').forEach(function (form) {
    var totalEl = form.querySelector('.js-assessment-skripsi-total');

    form.querySelectorAll('.js-assessment-skripsi-score').forEach(function (input) {
        input.addEventListener('wheel', function () {
            input.blur();
        });
    });

    function formatSkripsiNilai(val) {
        var str = val.toFixed(2).replace(/0$/, '');
        if (str.endsWith('.')) str += '0';
        return str.replace('.', ',');
    }

    function updateSubtotals() {
        var grandTotal = 0;

        form.querySelectorAll('.js-assessment-skripsi-subtotal').forEach(function (subtotal) {
            var jenis = subtotal.dataset.jenis;
            var total = 0;

            form.querySelectorAll('.js-assessment-skripsi-score').forEach(function (input) {
                if (input.dataset.jenis === jenis && input.value !== '') {
                    total += Number(input.value);
                }
            });

            grandTotal += total;
            subtotal.textContent = formatSkripsiNilai(total);
        });

        if (totalEl) {
            totalEl.textContent = formatSkripsiNilai(grandTotal);
        }
    }

    form.addEventListener('input', function (event) {
        if (event.target.matches('.js-assessment-skripsi-score')) {
            updateSubtotals();
        }
    });

    updateSubtotals();
});

document.querySelectorAll('.js-assessment-form').forEach(function (form) {
    var rows = Array.prototype.slice.call(form.querySelectorAll('.assessment-rubric tbody tr'));
    var total = form.querySelector('.js-assessment-total');

    function updateWeightedScores() {
        var lengkap = rows.length > 0;
        var nilaiAkhir = 0;

        rows.forEach(function (row) {
            var input = row.querySelector('input[name^="nilai["]:checked');
            var hasil = row.querySelector('.js-weighted-score');

            if (!input) {
                lengkap = false;
                hasil.textContent = '—';
                return;
            }

            var nilai = Number(input.value) * Number(input.dataset.bobot);
            nilaiAkhir += nilai;
            hasil.textContent = nilai.toFixed(2)
                .replace(/\.?0+$/, '');
        });

        if (total) {
            total.textContent = lengkap
                ? nilaiAkhir.toFixed(2).replace(/\.?0+$/, '')
                : '—';
        }
    }

    form.addEventListener('change', function (event) {
        if (event.target.matches('input[name^="nilai["]')) {
            updateWeightedScores();
        }
    });

    updateWeightedScores();
});

document.querySelectorAll('[data-auto-show="1"]').forEach(function (element) {
    if (window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(element).show();
    }
});

(function () {
    var root = document.getElementById('notifDropdown');
    if (!root) return;

    var fetchUrl    = root.dataset.fetchUrl || '';
    var markUrl     = root.dataset.markUrl || '';
    var baseUrl     = (root.dataset.baseUrl || '').replace(/\/+$/, '');
    var toggleBtn   = root.querySelector('#notifDropdownToggle');
    var badgeEl     = root.querySelector('.js-notif-badge');
    var countPillEl = root.querySelector('.js-notif-count-pill');
    var readAllBtn  = root.querySelector('.js-notif-read-all');
    var listEl      = root.querySelector('.js-notif-list');
    var tabButtons  = Array.prototype.slice.call(root.querySelectorAll('.js-notif-tab'));

    var activeFilter = 'all';
    var itemsCache   = null;
    var isFetching   = false;

    function buildHref(relativeUrl) {
        var clean = String(relativeUrl || '').replace(/^\/+/, '');
        if (!clean || clean === '#') return '#';
        return baseUrl + '/' + clean;
    }

    function updateUnreadIndicators(count) {
        var unread = Math.max(0, Number(count) || 0);
        if (badgeEl) {
            badgeEl.textContent = unread > 99 ? '99+' : String(unread);
            badgeEl.classList.toggle('d-none', unread === 0);
        }
        if (countPillEl) {
            countPillEl.textContent = unread + ' baru';
            countPillEl.classList.toggle('d-none', unread === 0);
        }
        if (readAllBtn) {
            readAllBtn.classList.toggle('d-none', unread === 0);
        }
    }

    function createEmptyNode(message) {
        var empty = document.createElement('div');
        empty.className = 'notif-empty text-center py-4 px-3 text-muted small';
        var icon = document.createElement('i');
        icon.className = 'bi bi-bell-slash d-block fs-4 mb-2 opacity-50';
        var text = document.createElement('div');
        text.textContent = message;
        empty.appendChild(icon);
        empty.appendChild(text);
        return empty;
    }

    function renderItems(items) {
        if (!listEl) return;
        listEl.innerHTML = '';

        var filtered = items.filter(function (item) {
            return activeFilter === 'all' || !item.is_read;
        });

        if (filtered.length === 0) {
            var emptyText = activeFilter === 'unread'
                ? 'Semua notifikasi sudah dibaca.'
                : 'Belum ada notifikasi terbaru.';
            listEl.appendChild(createEmptyNode(emptyText));
            return;
        }

        filtered.forEach(function (item) {
            var isUnread = !item.is_read;
            var tone = String(item.tone || 'primary').toLowerCase().replace(/[^a-z]/g, '') || 'primary';
            var iconName = String(item.icon || 'bi-bell').replace(/[^a-z0-9\-]/gi, '') || 'bi-bell';

            var link = document.createElement('a');
            link.href = buildHref(item.url);
            link.className = 'notif-item js-notif-item' + (isUnread ? ' is-unread' : '');
            link.dataset.notifKey = item.key || '';
            link.dataset.read = isUnread ? '0' : '1';

            var iconWrap = document.createElement('span');
            iconWrap.className = 'notif-icon notif-tone-' + tone;
            var iconEl = document.createElement('i');
            iconEl.className = 'bi ' + iconName;
            iconWrap.appendChild(iconEl);

            var body = document.createElement('span');
            body.className = 'notif-body min-w-0 flex-grow-1';

            var topRow = document.createElement('span');
            topRow.className = 'd-flex align-items-start justify-content-between gap-2';
            var titleEl = document.createElement('span');
            titleEl.className = 'notif-title';
            titleEl.textContent = item.title || '';
            topRow.appendChild(titleEl);

            if (isUnread) {
                var dot = document.createElement('span');
                dot.className = 'notif-unread-dot js-notif-dot';
                dot.setAttribute('aria-hidden', 'true');
                topRow.appendChild(dot);
            }

            var msgEl = document.createElement('span');
            msgEl.className = 'notif-message';
            msgEl.textContent = item.message || '';

            var metaEl = document.createElement('span');
            metaEl.className = 'notif-meta';
            var catEl = document.createElement('span');
            catEl.textContent = item.category || '';
            metaEl.appendChild(catEl);

            if (item.time_label) {
                var sep = document.createElement('span');
                sep.setAttribute('aria-hidden', 'true');
                sep.textContent = '•';
                var timeEl = document.createElement('span');
                timeEl.textContent = item.time_label;
                if (item.time_full) timeEl.title = item.time_full;
                metaEl.appendChild(sep);
                metaEl.appendChild(timeEl);
            }

            body.appendChild(topRow);
            body.appendChild(msgEl);
            body.appendChild(metaEl);

            link.appendChild(iconWrap);
            link.appendChild(body);
            listEl.appendChild(link);
        });
    }

    function applyFilterToServerRenderedList() {
        if (!listEl) return;
        var nodes = Array.prototype.slice.call(listEl.querySelectorAll('.js-notif-item'));
        var existingEmpty = listEl.querySelector('.notif-empty');
        if (existingEmpty) existingEmpty.remove();

        var visibleCount = 0;
        nodes.forEach(function (node) {
            var isUnread = node.dataset.read === '0';
            var show = activeFilter === 'all' || isUnread;
            node.classList.toggle('d-none', !show);
            if (show) visibleCount++;
        });

        if (visibleCount === 0) {
            var emptyText = activeFilter === 'unread'
                ? 'Semua notifikasi sudah dibaca.'
                : 'Belum ada notifikasi terbaru.';
            listEl.appendChild(createEmptyNode(emptyText));
        }
    }

    function fetchNotifications(shouldRenderList) {
        if (!fetchUrl || isFetching) return;
        isFetching = true;

        fetch(fetchUrl, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        })
            .then(function (res) { return res.ok ? res.json() : null; })
            .then(function (payload) {
                if (!payload || !payload.ok || !Array.isArray(payload.items)) return;
                itemsCache = payload.items;
                updateUnreadIndicators(payload.unread_count);
                if (shouldRenderList) {
                    renderItems(itemsCache);
                }
            })
            .catch(function () {
                // Abaikan error jaringan sementara agar tidak mengganggu navigasi
            })
            .finally(function () {
                isFetching = false;
            });
    }

    function postMark(params, keepalive) {
        if (!markUrl) return Promise.resolve(null);
        var body = new URLSearchParams(params);
        return fetch(markUrl, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: Boolean(keepalive),
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'Accept': 'application/json'
            },
            body: body.toString()
        })
            .then(function (res) { return res.ok ? res.json() : null; })
            .catch(function () { return null; });
    }

    if (toggleBtn) {
        root.addEventListener('show.bs.dropdown', function () {
            fetchNotifications(true);
        });
    }

    tabButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeFilter = btn.dataset.filter || 'all';
            tabButtons.forEach(function (other) {
                other.classList.toggle('is-active', other === btn);
            });
            if (itemsCache !== null) {
                renderItems(itemsCache);
            } else {
                applyFilterToServerRenderedList();
            }
        });
    });

    if (readAllBtn) {
        readAllBtn.addEventListener('click', function () {
            readAllBtn.disabled = true;
            postMark({ action: 'read_all' }, false)
                .then(function (payload) {
                    if (itemsCache !== null) {
                        itemsCache = itemsCache.map(function (item) {
                            return Object.assign({}, item, { is_read: true });
                        });
                        renderItems(itemsCache);
                    } else if (listEl) {
                        listEl.querySelectorAll('.js-notif-item').forEach(function (node) {
                            node.dataset.read = '1';
                            node.classList.remove('is-unread');
                            var dot = node.querySelector('.js-notif-dot');
                            if (dot) dot.remove();
                        });
                        applyFilterToServerRenderedList();
                    }
                    updateUnreadIndicators(payload && typeof payload.unread_count === 'number' ? payload.unread_count : 0);
                })
                .finally(function () {
                    readAllBtn.disabled = false;
                });
        });
    }

    if (listEl) {
        listEl.addEventListener('click', function (event) {
            var itemNode = event.target.closest('.js-notif-item');
            if (!itemNode) return;

            var key = itemNode.dataset.notifKey || '';
            var isUnread = itemNode.dataset.read === '0';
            if (!key || !isUnread) return;

            itemNode.dataset.read = '1';
            itemNode.classList.remove('is-unread');
            var dot = itemNode.querySelector('.js-notif-dot');
            if (dot) dot.remove();

            if (itemsCache !== null) {
                itemsCache = itemsCache.map(function (item) {
                    return item.key === key ? Object.assign({}, item, { is_read: true }) : item;
                });
                var remaining = itemsCache.filter(function (item) { return !item.is_read; }).length;
                updateUnreadIndicators(remaining);
            } else {
                var remainingNodes = listEl.querySelectorAll('.js-notif-item[data-read="0"]').length;
                updateUnreadIndicators(remainingNodes);
            }

            postMark({ action: 'read', notif_key: key }, true);
        });
    }

    // Polling ringan setiap 60 detik saat tab aktif agar badge selalu up-to-date
    window.setInterval(function () {
        if (document.visibilityState !== 'visible') return;
        var menuOpen = root.querySelector('.dropdown-menu.show') !== null;
        fetchNotifications(menuOpen);
    }, 60000);
})();
</script>

</body>
</html>
