        </main>
    </div>
</div>

<script>
    // Buka / tutup menu di layar kecil
    function toggleMobileMenu() {
        document.getElementById('sidebar-mobile').classList.toggle('hidden');
        document.getElementById('sidebar-overlay').classList.toggle('hidden');
    }

    // Kecilkan sidebar di desktop (diingat di localStorage)
    function toggleSidebar() {
        var collapsed = document.getElementById('sidebar-desktop').classList.toggle('sidebar-collapsed');
        document.getElementById('sidebar-toggle-icon').classList.toggle('rotated', collapsed);
        try { localStorage.setItem('sidebar-collapsed', collapsed); } catch (e) {}
    }
    try {
        if (localStorage.getItem('sidebar-collapsed') === 'true') {
            document.getElementById('sidebar-desktop').classList.add('sidebar-collapsed');
            document.getElementById('sidebar-toggle-icon').classList.add('rotated');
        }
    } catch (e) {}

    // Tutup menu user saat klik di luar
    document.addEventListener('click', function (e) {
        var menu = document.getElementById('user-menu');
        if (menu && !menu.contains(e.target)) {
            document.getElementById('user-dropdown').classList.add('hidden');
        }
    });
</script>
</body>
</html>
