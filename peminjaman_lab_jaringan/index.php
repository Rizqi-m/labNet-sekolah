<?php
require_once 'auth.php';
wajib_login();

$judul = 'Beranda';
$menu  = 'beranda';
$admin = adalah_admin();
$uid   = (int)$_SESSION['id_user'];
$lingkup = $admin ? '' : " AND id_user = $uid";   // siswa/guru hanya melihat transaksi miliknya

$total_alat   = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS n FROM alat"))['n'];
$unit_tersedia = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COALESCE(SUM(stok),0) AS n FROM alat"))['n'];
$sedang_pinjam = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS n FROM peminjaman WHERE status='dipinjam' $lingkup"))['n'];
$menunggu      = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS n FROM peminjaman WHERE status='menunggu' $lingkup"))['n'];
$terlambat     = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS n FROM peminjaman WHERE status='dipinjam' AND batas_kembali < NOW() $lingkup"))['n'];

// Data grafik: unit tersedia vs sedang dipinjam per kategori
$grafik = mysqli_query($koneksi,
    "SELECT k.nama_kategori,
            COALESCE(SUM(a.stok),0) AS tersedia,
            COALESCE(SUM(dp.jml),0) AS dipinjam
     FROM kategori k
     LEFT JOIN alat a ON a.id_kategori = k.id_kategori
     LEFT JOIN (SELECT id_alat, SUM(jumlah) AS jml FROM peminjaman WHERE status='dipinjam' GROUP BY id_alat) dp
            ON dp.id_alat = a.id_alat
     GROUP BY k.id_kategori, k.nama_kategori
     ORDER BY k.id_kategori");
$label = $tersedia = $dipinjam = [];
while ($g = mysqli_fetch_assoc($grafik)) {
    $label[] = $g['nama_kategori'];
    $tersedia[] = (int)$g['tersedia'];
    $dipinjam[] = (int)$g['dipinjam'];
}

$terbaru = mysqli_query($koneksi,
    "SELECT p.id_peminjaman, a.nama_alat, u.nama_lengkap, p.jumlah, p.status
     FROM peminjaman p
     INNER JOIN alat a ON a.id_alat = p.id_alat
     INNER JOIN users u ON u.id_user = p.id_user
     WHERE 1=1 " . ($admin ? '' : " AND p.id_user = $uid") . "
     ORDER BY p.id_peminjaman DESC LIMIT 5");

$warna_status = ['menunggu' => 'warning text-dark', 'dipinjam' => 'primary', 'dikembalikan' => 'success', 'ditolak' => 'secondary'];

include 'partials/atas.php';
?>
<div class="mb-4">
    <h3 class="mb-1 fw-bold">Halo, <?php echo e($_SESSION['nama_lengkap']); ?> 👋</h3>
    <p class="text-muted mb-0">Ringkasan peminjaman peralatan dan ruang Laboratorium Jaringan.</p>
</div>

<?php
$kartu = [
    ['Jenis Alat', $total_alat, 'bi-hdd-rack', 'ico-hijau'],
    ['Unit Tersedia', $unit_tersedia, 'bi-box-seam', 'ico-cyan'],
    [$admin ? 'Sedang Dipinjam' : 'Pinjaman Saya', $sedang_pinjam, 'bi-arrow-left-right', 'ico-biru'],
    [$admin ? 'Menunggu Persetujuan' : 'Pengajuan Saya', $menunggu, 'bi-hourglass-split', 'ico-kuning'],
    ['Terlambat', $terlambat, 'bi-exclamation-triangle', 'ico-merah'],
];
?>
<div class="row g-3 mb-4">
    <?php foreach ($kartu as [$lbl, $val, $ikon, $kls]): ?>
    <div class="col-6 col-xl">
        <div class="stat-tile">
            <div class="stat-ico <?php echo $kls; ?>"><i class="bi <?php echo $ikon; ?>"></i></div>
            <div><div class="lbl"><?php echo e($lbl); ?></div><div class="val"><?php echo (int)$val; ?></div></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="bg-white p-4 h-100">
            <h5 class="mb-3">Ketersediaan Alat per Kategori</h5>
            <canvas id="canvasChart"></canvas>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="bg-white p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0"><?php echo $admin ? 'Transaksi Terbaru' : 'Transaksi Saya'; ?></h5>
                <a href="peminjaman.php" class="btn btn-sm btn-outline-primary">Lihat semua</a>
            </div>
            <?php if (mysqli_num_rows($terbaru) === 0): ?>
                <p class="text-muted mb-0">Belum ada transaksi.</p>
            <?php else: ?>
            <ul class="list-group list-group-flush">
                <?php while ($t = mysqli_fetch_assoc($terbaru)): ?>
                <li class="list-group-item px-0 d-flex justify-content-between align-items-start">
                    <div>
                        <div class="fw-bold"><?php echo e($t['nama_alat']); ?> <span class="text-muted fw-normal">&times;<?php echo (int)$t['jumlah']; ?></span></div>
                        <small class="text-muted">#PJM-<?php echo (int)$t['id_peminjaman']; ?> &middot; <?php echo e($t['nama_lengkap']); ?></small>
                    </div>
                    <span class="badge bg-<?php echo $warna_status[$t['status']]; ?>"><?php echo e(ucfirst($t['status'])); ?></span>
                </li>
                <?php endwhile; ?>
            </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
$skrip_tambahan = '<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
var gelap = document.documentElement.getAttribute("data-bs-theme") === "dark";
Chart.defaults.color = gelap ? "#92a0b5" : "#6b7a90";
Chart.defaults.borderColor = gelap ? "#243042" : "#e6eaf2";
new Chart(document.getElementById("canvasChart"), {
    type: "bar",
    data: {
        labels: ' . json_encode($label) . ',
        datasets: [
            { label: "Tersedia", data: ' . json_encode($tersedia) . ', backgroundColor: "rgba(14,154,167,.75)", borderRadius: 6 },
            { label: "Sedang dipinjam", data: ' . json_encode($dipinjam) . ', backgroundColor: "rgba(27,108,168,.75)", borderRadius: 6 }
        ]
    },
    options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>';
include 'partials/bawah.php';
