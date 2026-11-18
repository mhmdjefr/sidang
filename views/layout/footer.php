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
</script>

</body>
</html>
