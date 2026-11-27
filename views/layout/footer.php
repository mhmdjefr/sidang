        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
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
    var mhsWrapper = form.querySelector('.js-group-wrapper');
    var search     = form.querySelector('.js-group-search');
    var options    = form.querySelector('.js-group-options');
    var selected   = form.querySelector('.js-selected-groups');
    var mhsArrow   = mhsWrapper ? mhsWrapper.querySelector('.js-combobox-arrow') : null;

    if (search && options && selected) {
        var choices     = Array.prototype.slice.call(options.querySelectorAll('.js-group-choice'));
        var emptyChoice = options.querySelector('.js-group-empty');

        function isSelected(groupId) {
            return Array.prototype.some.call(
                selected.querySelectorAll('[data-selected-group-id]'),
                function (input) {
                    return input.dataset.selectedGroupId === groupId;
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
                var visible = !isSelected(choice.dataset.groupId)
                    && choice.dataset.search.toLocaleLowerCase().indexOf(query) !== -1;
                choice.classList.toggle('d-none', !visible);
                if (visible) matches++;
            });
            if (emptyChoice) emptyChoice.classList.toggle('d-none', matches > 0);
            toggleMhsDropdown(showOptions);
        }

        function createStudentRow(mahasiswa, groupId) {
            var row = document.createElement('div');
            row.className = 'd-flex align-items-center gap-3 border-bottom py-2 js-selected-student';
            row.dataset.selectedGroup = groupId;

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
            remove.className = 'btn btn-link text-danger p-1 js-remove-group';
            remove.dataset.groupId = groupId;
            remove.title = 'Hapus penugasan kelompok ini';
            remove.setAttribute('aria-label', 'Hapus penugasan kelompok ini');
            var icon = document.createElement('i');
            icon.className = 'bi bi-x-lg';
            remove.appendChild(icon);

            row.appendChild(details);
            row.appendChild(remove);
            return row;
        }

        function addGroup(choice) {
            var groupId = choice.dataset.groupId;
            if (isSelected(groupId)) return;

            var hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'kelompok_ids[]';
            hidden.value = groupId;
            hidden.dataset.selectedGroupId = groupId;
            selected.insertBefore(hidden, selected.firstChild);

            var roster = JSON.parse(choice.dataset.roster || '[]');
            roster.forEach(function (mahasiswa) {
                selected.appendChild(createStudentRow(mahasiswa, groupId));
            });

            search.value = '';
            updateEmptyState();
            filterChoices(false);
        }

        options.addEventListener('click', function (event) {
            var choice = event.target.closest('.js-group-choice');
            if (choice) addGroup(choice);
        });

        selected.addEventListener('click', function (event) {
            var remove = event.target.closest('.js-remove-group');
            if (!remove) return;

            var groupId = remove.dataset.groupId;
            Array.prototype.forEach.call(
                selected.querySelectorAll('[data-selected-group-id], .js-selected-student'),
                function (item) {
                    if (item.dataset.selectedGroupId === groupId || item.dataset.selectedGroup === groupId) {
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
                if (firstChoice) addGroup(firstChoice);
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
</script>

</body>
</html>
