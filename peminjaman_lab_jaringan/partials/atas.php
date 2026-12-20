<?php
// Layout bersama: sidebar kiri + area konten. Set $judul dan $menu sebelum include.
$menu = $menu ?? '';
$admin_menu = adalah_admin();
$item = function ($kunci, $href, $ikon, $teks) use ($menu) {
    $aktif = $menu === $kunci ? 'active' : '';
    return "<a class='nav-item-lab $aktif' href='$href'><i class='bi $ikon'></i><span>$teks</span></a>";
};
$inisial = mb_strtoupper(mb_substr($_SESSION['nama_lengkap'] ?? '?', 0, 1));
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($judul ?? 'LabNet Sekolah'); ?> - LabNet Sekolah</title>
    <script>
        // Terapkan tema sebelum halaman digambar agar tidak berkedip
        try {
            var t = localStorage.getItem('tema') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-bs-theme', t);
        } catch (err) {}
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --sb-w: 260px;
            --brand: #0f4c75; --brand-2: #0e9aa7;
            --surface: #f4f6fb; --card: #ffffff; --line: #e6eaf2; --muted: #6b7a90; --thead: #f0f4fa;
            --bs-body-font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
        }
        [data-bs-theme="dark"] {
            --surface: #0e141d; --card: #161f2c; --line: #243042; --muted: #92a0b5; --thead: #1b2636;
            --bs-body-bg: var(--surface); --bs-body-color: #e3e9f2; --bs-border-color: var(--line);
        }
        body { background: var(--surface); }

        /* ---------- Sidebar ---------- */
        .sidebar { position: fixed; inset: 0 auto 0 0; width: var(--sb-w); background: var(--card);
                   border-right: 1px solid var(--line); display: flex; flex-direction: column; padding: 18px 14px; z-index: 1040;
                   transition: transform .25s ease; }
        .sb-brand { display: flex; align-items: center; gap: 10px; padding: 4px 8px 18px; text-decoration: none; color: inherit; }
        .sb-logo { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; color: #fff; font-size: 20px;
                   background: linear-gradient(135deg, var(--brand), var(--brand-2)); }
        .sb-brand b { display: block; line-height: 1.1; }
        .sb-brand small { color: var(--muted); font-size: .72rem; }
        .sb-label { font-size: .68rem; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); padding: 14px 10px 6px; }
        .nav-item-lab { display: flex; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 10px; margin-bottom: 2px;
                        color: var(--bs-body-color); text-decoration: none; font-weight: 500; font-size: .93rem; transition: background .15s; }
        .nav-item-lab i { font-size: 1.1rem; color: var(--muted); }
        .nav-item-lab:hover { background: var(--thead); color: var(--bs-body-color); }
        .nav-item-lab.active { background: linear-gradient(135deg, var(--brand), var(--brand-2)); color: #fff; box-shadow: 0 6px 16px rgba(15,76,117,.25); }
        .nav-item-lab.active i { color: #fff; }
        .sb-foot { margin-top: auto; border-top: 1px solid var(--line); padding-top: 14px; }
        .sb-user { display: flex; align-items: center; gap: 10px; padding: 0 6px 12px; }
        .avatar { width: 38px; height: 38px; border-radius: 50%; display: grid; place-items: center; font-weight: 700; color: #fff;
                  background: linear-gradient(135deg, var(--brand-2), var(--brand)); flex-shrink: 0; }
        .sb-user .nm { font-weight: 600; font-size: .88rem; line-height: 1.2; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 150px; }
        .sb-user small { color: var(--muted); }
        .sb-actions { display: flex; gap: 8px; }
        .sb-actions .btn { flex: 1; border-radius: 10px; font-size: .85rem; }

        /* ---------- Konten ---------- */
        .content { margin-left: var(--sb-w); padding: 28px 32px 48px; min-height: 100vh; }
        .topbar-mobile { display: none; }
        .sb-backdrop { display: none; }
        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.terbuka { transform: none; box-shadow: 0 0 40px rgba(0,0,0,.35); }
            .sb-backdrop.terbuka { display: block; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 1035; }
            .content { margin-left: 0; padding: 16px 16px 40px; }
            .topbar-mobile { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; }
        }

        /* ---------- Penyesuaian komponen Bootstrap agar halaman lama ikut modern ---------- */
        .card, .modal-content { border: 1px solid var(--line) !important; border-radius: 14px; background: var(--card); box-shadow: 0 1px 2px rgba(16,24,40,.04) !important; }
        .shadow-sm { box-shadow: 0 1px 2px rgba(16,24,40,.04) !important; }
        .bg-white { background: var(--card) !important; border: 1px solid var(--line); border-radius: 14px !important; }
        .thead-lab { background: var(--thead) !important; color: var(--muted) !important; }
        .thead-lab th { background: transparent !important; color: var(--muted) !important; font-size: .74rem; letter-spacing: .06em; text-transform: uppercase; font-weight: 600; border-bottom: 1px solid var(--line); padding-top: 12px; padding-bottom: 12px; }
        .table { --bs-table-bg: transparent; }
        .table > :not(caption) > * > * { border-color: var(--line); }
        .table-striped > tbody > tr:nth-of-type(odd) > * { --bs-table-bg-type: transparent; }
        .card-header.bg-success, .modal-header.bg-success, .modal-header.bg-warning {
            background: linear-gradient(135deg, var(--brand), var(--brand-2)) !important; color: #fff !important; border: 0; }
        .modal-header.bg-warning .btn-close, .modal-header.bg-success .btn-close { filter: invert(1) grayscale(1) brightness(2); }
        .btn { border-radius: 10px; font-weight: 500; }
        .form-control, .form-select { border-radius: 10px; border-color: var(--line); }
        .form-control:focus, .form-select:focus { border-color: var(--brand-2); box-shadow: 0 0 0 .2rem rgba(14,154,167,.18); }
        .badge { font-weight: 600; }
        .alert { border: 0; border-radius: 12px; }
        .text-primary { color: var(--brand-2) !important; }
        hr { border-color: var(--line); opacity: 1; }

        /* ---------- Kartu statistik dashboard ---------- */
        .stat-tile { display: flex; align-items: center; gap: 14px; padding: 18px; background: var(--card); border: 1px solid var(--line); border-radius: 14px; height: 100%; }
        .stat-ico { width: 46px; height: 46px; border-radius: 12px; display: grid; place-items: center; font-size: 1.3rem; flex-shrink: 0; }
        .stat-tile .lbl { color: var(--muted); font-size: .8rem; }
        .stat-tile .val { font-size: 1.7rem; font-weight: 700; line-height: 1.1; }
        .ico-hijau  { background: rgba(25,135,84,.14);  color: #198754; }
        .ico-cyan   { background: rgba(14,154,167,.15); color: #0e9aa7; }
        .ico-biru   { background: rgba(27,108,168,.15); color: #1b6ca8; }
        .ico-kuning { background: rgba(255,193,7,.20);  color: #c99700; }
        .ico-merah  { background: rgba(220,53,69,.14);  color: #dc3545; }
    </style>
</head>
<body>

<aside class="sidebar" id="sidebar">
    <a class="sb-brand" href="index.php">
        <span class="sb-logo"><i class="bi bi-hdd-network"></i></span>
        <span><b>LabNet Sekolah</b><small>Peminjaman Lab Jaringan</small></span>
    </a>

    <div class="sb-label">Menu</div>
    <?php
    echo $item('beranda', 'index.php', 'bi-grid-1x2', 'Beranda');
    echo $item('peminjaman', 'peminjaman.php', 'bi-arrow-left-right', 'Peminjaman');
    if ($admin_menu) {
        echo '<div class="sb-label">Kelola</div>';
        echo $item('alat', 'data_alat.php', 'bi-router', 'Data Alat');
        echo $item('pengguna', 'data_pengguna.php', 'bi-people', 'Pengguna');
    }
    ?>

    <div class="sb-foot">
        <div class="sb-user">
            <div class="avatar"><?php echo e($inisial); ?></div>
            <div>
                <div class="nm"><?php echo e($_SESSION['nama_lengkap']); ?></div>
                <small><?php echo e(label_role($_SESSION['role'])); ?></small>
            </div>
        </div>
        <div class="sb-actions">
            <button type="button" class="btn btn-outline-secondary" id="btnTema" title="Ganti tema"><i class="bi bi-moon-stars" id="ikonTema"></i></button>
            <a href="logout.php" class="btn btn-outline-danger"><i class="bi bi-box-arrow-right me-1"></i>Keluar</a>
        </div>
    </div>
</aside>
<div class="sb-backdrop" id="sbBackdrop"></div>

<main class="content">
    <div class="topbar-mobile">
        <button type="button" class="btn btn-outline-secondary" id="btnMenu"><i class="bi bi-list fs-5"></i></button>
        <strong><?php echo e($judul ?? 'LabNet Sekolah'); ?></strong>
    </div>
<?php tampil_flash(); ?>
