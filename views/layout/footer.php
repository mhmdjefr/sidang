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
</script>

</body>
</html>
