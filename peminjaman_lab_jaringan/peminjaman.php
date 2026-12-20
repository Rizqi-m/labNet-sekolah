<?php
require_once 'auth.php';
wajib_login();

$admin = adalah_admin();
$uid   = (int)$_SESSION['id_user'];
$batas_maks_menit = 30 * 1440;   // maksimal 30 hari

// Menyetujui pengajuan: kurangi stok + mulai hitung mundur (satu transaksi, aman dari dua proses bersamaan)
function setujui_pengajuan($koneksi, $id_peminjaman, $id_petugas) {
    mysqli_begin_transaction($koneksi);
    $st = mysqli_prepare($koneksi, "SELECT id_alat, jumlah, durasi_menit FROM peminjaman WHERE id_peminjaman=? AND status='menunggu' FOR UPDATE");
    mysqli_stmt_bind_param($st, "i", $id_peminjaman);
    mysqli_stmt_execute($st);
    $d = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    if (!$d) { mysqli_rollback($koneksi); return [false, "Pengajuan tidak ditemukan atau sudah diproses."]; }

    $st = mysqli_prepare($koneksi, "UPDATE alat SET stok = stok - ? WHERE id_alat = ? AND stok >= ?");
    mysqli_stmt_bind_param($st, "iii", $d['jumlah'], $d['id_alat'], $d['jumlah']);
    mysqli_stmt_execute($st);
    if (mysqli_stmt_affected_rows($st) !== 1) { mysqli_rollback($koneksi); return [false, "Stok tidak cukup untuk menyetujui pengajuan ini."]; }

    $mulai = date('Y-m-d H:i:s');
    $batas = date('Y-m-d H:i:s', time() + $d['durasi_menit'] * 60);
    $st = mysqli_prepare($koneksi, "UPDATE peminjaman SET status='dipinjam', waktu_pinjam=?, batas_kembali=?, id_petugas=? WHERE id_peminjaman=?");
    mysqli_stmt_bind_param($st, "ssii", $mulai, $batas, $id_petugas, $id_peminjaman);
    mysqli_stmt_execute($st);
    mysqli_commit($koneksi);
    return [true, "Peminjaman disetujui. Hitung mundur dimulai."];
}

try {
    // ---- AJUKAN PEMINJAMAN ----
    if (isset($_POST['ajukan'])) {
        $id_alat = (int)$_POST['id_alat'];
        $jumlah  = (int)$_POST['jumlah'];
        $durasi  = (int)$_POST['durasi'];                       // menit
        if ($durasi === 0) {                                    // pilihan "Custom"
            $pengali = ['menit' => 1, 'jam' => 60, 'hari' => 1440];
            $durasi  = (int)$_POST['durasi_custom'] * ($pengali[$_POST['satuan'] ?? 'menit'] ?? 1);
        }
        $keperluan = trim($_POST['keperluan'] ?? '');
        $peminjam  = $uid;
        if ($admin && !empty($_POST['id_peminjam'])) { $peminjam = (int)$_POST['id_peminjam']; }

        $st = mysqli_prepare($koneksi, "SELECT nama_alat, stok FROM alat WHERE id_alat = ?");
        mysqli_stmt_bind_param($st, "i", $id_alat);
        mysqli_stmt_execute($st);
        $alat = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

        if (!$alat || $jumlah < 1 || $durasi < 1 || $keperluan === '') {
            set_flash('danger', "Alat, jumlah, durasi, dan keperluan harus diisi dengan benar.");
        } elseif ($durasi > $batas_maks_menit) {
            set_flash('danger', "Durasi pinjam maksimal 30 hari.");
        } elseif ($jumlah > $alat['stok']) {
            set_flash('danger', "Stok \"" . $alat['nama_alat'] . "\" hanya tersisa " . $alat['stok'] . " unit.");
        } else {
            $tgl = date('Y-m-d');
            $st = mysqli_prepare($koneksi, "INSERT INTO peminjaman (id_alat, id_user, jumlah, keperluan, tgl_pengajuan, durasi_menit, status) VALUES (?,?,?,?,?,?, 'menunggu')");
            mysqli_stmt_bind_param($st, "iiissi", $id_alat, $peminjam, $jumlah, $keperluan, $tgl, $durasi);
            mysqli_stmt_execute($st);
            $id_baru = mysqli_insert_id($koneksi);
            if ($admin) {                                       // laboran mencatat langsung = otomatis disetujui
                [$ok, $pesan] = setujui_pengajuan($koneksi, $id_baru, $uid);
                set_flash($ok ? 'success' : 'danger', $ok ? "Peminjaman dicatat dan langsung dimulai." : $pesan);
            } else {
                set_flash('success', "Pengajuan terkirim. Menunggu persetujuan Laboran.");
            }
        }
        header("Location: peminjaman.php"); exit;
    }

    // ---- BATALKAN PENGAJUAN (milik sendiri, masih menunggu) ----
    if (isset($_POST['batalkan'])) {
        $id = (int)$_POST['id_peminjaman'];
        $st = mysqli_prepare($koneksi, "DELETE FROM peminjaman WHERE id_peminjaman=? AND id_user=? AND status='menunggu'");
        mysqli_stmt_bind_param($st, "ii", $id, $uid);
        mysqli_stmt_execute($st);
        set_flash('success', "Pengajuan dibatalkan.");
        header("Location: peminjaman.php"); exit;
    }

    // ---- AKSI LABORAN ----
    if ($admin && isset($_POST['setujui'])) {
        [$ok, $pesan] = setujui_pengajuan($koneksi, (int)$_POST['id_peminjaman'], $uid);
        set_flash($ok ? 'success' : 'danger', $pesan);
        header("Location: peminjaman.php"); exit;
    }

    if ($admin && isset($_POST['tolak'])) {
        $id = (int)$_POST['id_peminjaman'];
        $catatan = trim($_POST['catatan_petugas'] ?? '');
        $st = mysqli_prepare($koneksi, "UPDATE peminjaman SET status='ditolak', catatan_petugas=?, id_petugas=? WHERE id_peminjaman=? AND status='menunggu'");
        mysqli_stmt_bind_param($st, "sii", $catatan, $uid, $id);
        mysqli_stmt_execute($st);
        set_flash('success', "Pengajuan ditolak.");
        header("Location: peminjaman.php"); exit;
    }

    if ($admin && isset($_POST['kembalikan'])) {
        $id = (int)$_POST['id_peminjaman'];
        $kondisi = in_array($_POST['kondisi'] ?? '', ['baik', 'rusak', 'hilang'], true) ? $_POST['kondisi'] : 'baik';
        $catatan = trim($_POST['catatan_petugas'] ?? '');

        mysqli_begin_transaction($koneksi);
        $st = mysqli_prepare($koneksi, "SELECT id_alat, jumlah FROM peminjaman WHERE id_peminjaman=? AND status='dipinjam' FOR UPDATE");
        mysqli_stmt_bind_param($st, "i", $id);
        mysqli_stmt_execute($st);
        $d = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
        if ($d) {
            $sekarang = date('Y-m-d H:i:s');
            $st = mysqli_prepare($koneksi, "UPDATE peminjaman SET status='dikembalikan', waktu_kembali=?, kondisi_kembali=?, catatan_petugas=?, id_petugas=? WHERE id_peminjaman=?");
            mysqli_stmt_bind_param($st, "sssii", $sekarang, $kondisi, $catatan, $uid, $id);
            mysqli_stmt_execute($st);
            if ($kondisi === 'baik') {                            // hanya alat berkondisi baik yang kembali ke stok
                $st = mysqli_prepare($koneksi, "UPDATE alat SET stok = stok + ? WHERE id_alat = ?");
                mysqli_stmt_bind_param($st, "ii", $d['jumlah'], $d['id_alat']);
                mysqli_stmt_execute($st);
            }
            mysqli_commit($koneksi);
            set_flash('success', $kondisi === 'baik' ? "Alat dikembalikan dan stok bertambah." : "Pengembalian dicatat. Alat tidak dimasukkan kembali ke stok karena kondisi: $kondisi.");
        } else {
            mysqli_rollback($koneksi);
            set_flash('danger', "Transaksi tidak ditemukan atau sudah dikembalikan.");
        }
        header("Location: peminjaman.php"); exit;
    }
} catch (Throwable $ex) {
    try { mysqli_rollback($koneksi); } catch (Throwable $x) {}
    set_flash('danger', "Terjadi kesalahan saat memproses data. Silakan coba lagi.");
    header("Location: peminjaman.php"); exit;
}

// ---- DATA TAMPILAN ----
$judul = 'Peminjaman';
$menu  = 'peminjaman';
$alat_tersedia = mysqli_fetch_all(mysqli_query($koneksi,
    "SELECT a.id_alat, a.kode_alat, a.nama_alat, a.stok, k.nama_kategori
     FROM alat a INNER JOIN kategori k ON k.id_kategori = a.id_kategori
     WHERE a.stok > 0 ORDER BY k.id_kategori, a.nama_alat"), MYSQLI_ASSOC);
$daftar_peminjam = $admin ? mysqli_fetch_all(mysqli_query($koneksi, "SELECT id_user, nama_lengkap, role, kelas FROM users WHERE role <> 'admin' ORDER BY nama_lengkap"), MYSQLI_ASSOC) : [];

$sql = "SELECT p.*, a.kode_alat, a.nama_alat, u.nama_lengkap, u.role, u.kelas
        FROM peminjaman p
        INNER JOIN alat a  ON a.id_alat = p.id_alat
        INNER JOIN users u ON u.id_user = p.id_user " .
       ($admin ? "" : "WHERE p.id_user = $uid ") .
       "ORDER BY FIELD(p.status,'menunggu','dipinjam','dikembalikan','ditolak'), p.batas_kembali ASC, p.id_peminjaman DESC";
$daftar = mysqli_fetch_all(mysqli_query($koneksi, $sql), MYSQLI_ASSOC);

function teks_durasi($menit) {
    if ($menit % 1440 === 0) return ($menit / 1440) . ' hari';
    if ($menit % 60 === 0)   return ($menit / 60) . ' jam';
    return $menit . ' menit';
}

include 'partials/atas.php';
?>
<h3><i class="bi bi-arrow-left-right text-primary me-2"></i>Peminjaman Alat & Ruang Lab</h3>
<p class="text-muted"><?php echo $admin
    ? 'Setujui pengajuan, pantau hitung mundur, dan catat pengembalian alat.'
    : 'Ajukan peminjaman. Hitung mundur dimulai setelah Laboran menyetujui.'; ?></p>
<hr>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-success text-white"><?php echo $admin ? 'Catat Peminjaman Langsung' : 'Ajukan Peminjaman'; ?></div>
    <div class="card-body">
        <form method="POST" class="row g-3">
            <?php if ($admin): ?>
            <div class="col-md-4">
                <label class="form-label fw-bold">Peminjam</label>
                <select name="id_peminjam" class="form-select" required>
                    <option value="">-- pilih siswa / guru --</option>
                    <?php foreach ($daftar_peminjam as $p): ?>
                        <option value="<?php echo $p['id_user']; ?>"><?php echo e($p['nama_lengkap'] . ' (' . label_role($p['role']) . ($p['kelas'] ? ', ' . $p['kelas'] : '') . ')'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-md-<?php echo $admin ? '4' : '5'; ?>">
                <label class="form-label fw-bold">Alat / Ruang</label>
                <select name="id_alat" class="form-select" required>
                    <option value="">-- pilih alat --</option>
                    <?php foreach ($alat_tersedia as $a): ?>
                        <option value="<?php echo $a['id_alat']; ?>"><?php echo e($a['kode_alat'] . ' - ' . $a['nama_alat'] . ' (tersedia: ' . $a['stok'] . ')'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-<?php echo $admin ? '2' : '2'; ?>">
                <label class="form-label fw-bold">Jumlah</label>
                <input type="number" name="jumlah" class="form-control" min="1" value="1" required>
            </div>
            <div class="col-md-<?php echo $admin ? '2' : '3'; ?>">
                <label class="form-label fw-bold">Lama Pinjam</label>
                <select name="durasi" id="durasi" class="form-select">
                    <option value="30">30 menit</option>
                    <option value="60">1 jam</option>
                    <option value="120" selected>2 jam</option>
                    <option value="180">3 jam</option>
                    <option value="1440">1 hari</option>
                    <option value="0">Custom...</option>
                </select>
                <div class="input-group mt-2 d-none" id="custom_wrap">
                    <input type="number" name="durasi_custom" id="durasi_custom" class="form-control" min="1" placeholder="Angka">
                    <select name="satuan" class="form-select" style="max-width:100px;">
                        <option value="menit">menit</option><option value="jam">jam</option><option value="hari" selected>hari</option>
                    </select>
                </div>
            </div>
            <div class="col-md-<?php echo $admin ? '9' : '9'; ?>">
                <label class="form-label fw-bold">Keperluan</label>
                <input type="text" name="keperluan" class="form-control" maxlength="255" placeholder="Contoh: Praktik konfigurasi VLAN kelas XI TKJ 1" required>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" name="ajukan" class="btn btn-success w-100"><?php echo $admin ? 'Catat & Mulai' : 'Kirim Pengajuan'; ?></button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
    <table class="table table-striped table-hover mb-0 align-middle">
        <thead class="thead-lab"><tr>
            <th>ID</th><th>Alat</th><th>Peminjam</th><th>Jml</th><th>Keperluan</th><th>Batas Kembali</th><th>Status / Sisa Waktu</th><th>Aksi</th>
        </tr></thead>
        <tbody>
        <?php if (!$daftar): ?>
            <tr><td colspan="8" class="text-center text-muted py-3">Belum ada riwayat peminjaman.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftar as $r): ?>
            <tr>
                <td class="text-nowrap"><strong>#PJM-<?php echo (int)$r["id_peminjaman"]; ?></strong></td>
                <td><?php echo e($r['nama_alat']); ?><br><small class="text-muted"><?php echo e($r['kode_alat']); ?></small></td>
                <td><?php echo e($r['nama_lengkap']); ?><br><small class="text-muted"><?php echo e(label_role($r['role']) . ($r['kelas'] ? ' - ' . $r['kelas'] : '')); ?></small></td>
                <td><?php echo (int)$r['jumlah']; ?></td>
                <td><small><?php echo e($r['keperluan']); ?></small><br><small class="text-muted">Durasi: <?php echo e(teks_durasi((int)$r['durasi_menit'])); ?></small></td>
                <td><?php echo $r['batas_kembali'] ? date('d M Y H:i', strtotime($r['batas_kembali'])) : '-'; ?></td>
                <td>
                <?php if ($r['status'] === 'dipinjam'): ?>
                    <span class="timer badge bg-primary fs-6" data-deadline="<?php echo strtotime($r['batas_kembali']) * 1000; ?>">--:--:--</span>
                <?php elseif ($r['status'] === 'menunggu'): ?>
                    <span class="badge bg-warning text-dark">Menunggu persetujuan</span>
                <?php elseif ($r['status'] === 'ditolak'): ?>
                    <span class="badge bg-secondary">Ditolak</span>
                    <?php if ($r['catatan_petugas']): ?><br><small class="text-muted"><?php echo e($r['catatan_petugas']); ?></small><?php endif; ?>
                <?php else: ?>
                    <span class="badge bg-success">Dikembalikan</span>
                    <small class="text-muted d-block">Kondisi: <?php echo e($r['kondisi_kembali']); ?></small>
                <?php endif; ?>
                </td>
                <td class="text-nowrap">
                <?php if ($r['status'] === 'menunggu'): ?>
                    <?php if ($admin): ?>
                        <form method="POST" class="d-inline"><input type="hidden" name="id_peminjaman" value="<?php echo $r['id_peminjaman']; ?>">
                            <button name="setujui" class="btn btn-sm btn-success">Setujui</button></form>
                        <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalTolak" data-id="<?php echo $r['id_peminjaman']; ?>">Tolak</button>
                    <?php elseif ($r['id_user'] == $uid): ?>
                        <form method="POST" class="d-inline" onsubmit="return confirm('Batalkan pengajuan ini?')"><input type="hidden" name="id_peminjaman" value="<?php echo $r['id_peminjaman']; ?>">
                            <button name="batalkan" class="btn btn-sm btn-outline-secondary">Batalkan</button></form>
                    <?php endif; ?>
                <?php elseif ($r['status'] === 'dipinjam' && $admin): ?>
                    <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#modalKembali" data-id="<?php echo $r['id_peminjaman']; ?>">Kembalikan</button>
                <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<?php if ($admin): ?>
<!-- Modal Pengembalian -->
<div class="modal fade" id="modalKembali" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header bg-success text-white"><h5 class="modal-title">Catat Pengembalian</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST">
        <div class="modal-body">
            <input type="hidden" name="id_peminjaman" id="id_kembali">
            <div class="mb-3"><label class="form-label fw-bold">Kondisi alat saat dikembalikan</label>
                <select name="kondisi" class="form-select">
                    <option value="baik">Baik (stok bertambah kembali)</option>
                    <option value="rusak">Rusak (tidak masuk stok)</option>
                    <option value="hilang">Hilang (tidak masuk stok)</option>
                </select></div>
            <div class="mb-0"><label class="form-label fw-bold">Catatan (opsional)</label><input type="text" name="catatan_petugas" class="form-control" maxlength="255"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="kembalikan" class="btn btn-success">Simpan Pengembalian</button></div>
    </form>
</div></div></div>

<!-- Modal Tolak -->
<div class="modal fade" id="modalTolak" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header bg-danger text-white"><h5 class="modal-title">Tolak Pengajuan</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
    <form method="POST">
        <div class="modal-body">
            <input type="hidden" name="id_peminjaman" id="id_tolak">
            <label class="form-label fw-bold">Alasan penolakan</label>
            <input type="text" name="catatan_petugas" class="form-control" maxlength="255" placeholder="Contoh: Alat sedang dipakai ujian" required>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="tolak" class="btn btn-danger">Tolak Pengajuan</button></div>
    </form>
</div></div></div>
<?php endif; ?>

<?php
$skrip_tambahan = '<script>
// Selisih jam server vs browser agar timer akurat walau jam perangkat salah
const offset = ' . (time() * 1000) . ' - Date.now();
const pad = n => String(n).padStart(2, "0");
function format(ms) {
    let s = Math.floor(ms / 1000);
    const d = Math.floor(s / 86400); s %= 86400;
    const h = Math.floor(s / 3600);  s %= 3600;
    const m = Math.floor(s / 60);    s %= 60;
    return (d > 0 ? d + " hari " : "") + pad(h) + ":" + pad(m) + ":" + pad(s);
}
function tick() {
    const sekarang = Date.now() + offset;
    document.querySelectorAll(".timer").forEach(el => {
        const sisa = Number(el.dataset.deadline) - sekarang;
        if (sisa <= 0) { el.textContent = "WAKTU HABIS"; el.className = "timer badge bg-danger fs-6"; }
        else { el.textContent = format(sisa); el.className = "timer badge fs-6 " + (sisa <= 5 * 60000 ? "bg-warning text-dark" : "bg-primary"); }
    });
}
tick(); setInterval(tick, 1000);

document.getElementById("durasi").addEventListener("change", function () {
    document.getElementById("custom_wrap").classList.toggle("d-none", this.value !== "0");
    document.getElementById("durasi_custom").required = (this.value === "0");
});
// isi id transaksi ke modal pengembalian / penolakan
[["modalKembali", "id_kembali"], ["modalTolak", "id_tolak"]].forEach(([modal, input]) => {
    const el = document.getElementById(modal);
    if (el) el.addEventListener("show.bs.modal", ev => { document.getElementById(input).value = ev.relatedTarget.dataset.id; });
});
</script>';
include 'partials/bawah.php';
