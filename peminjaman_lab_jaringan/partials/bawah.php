</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    var html = document.documentElement, ikon = document.getElementById('ikonTema');
    function setIkon() { ikon.className = 'bi ' + (html.getAttribute('data-bs-theme') === 'dark' ? 'bi-sun' : 'bi-moon-stars'); }
    setIkon();
    document.getElementById('btnTema').addEventListener('click', function () {
        var baru = html.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        html.setAttribute('data-bs-theme', baru);
        try { localStorage.setItem('tema', baru); } catch (err) {}
        setIkon();
        if (window.Chart) { location.reload(); }   // grafik menyesuaikan warna tema
    });
    // Sidebar versi HP
    var sb = document.getElementById('sidebar'), bd = document.getElementById('sbBackdrop');
    function toggle(buka) { sb.classList.toggle('terbuka', buka); bd.classList.toggle('terbuka', buka); }
    document.getElementById('btnMenu').addEventListener('click', function () { toggle(true); });
    bd.addEventListener('click', function () { toggle(false); });
})();
</script>
<?php echo $skrip_tambahan ?? ''; ?>
</body>
</html>
