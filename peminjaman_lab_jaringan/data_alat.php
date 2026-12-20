<?php
require_once 'auth.php';
wajib_admin();

// ---- TAMBAH ----
if (isset($_POST['tambah_alat'])) {
    $kode = strtoupper(trim($_POST['kode_alat']));
    $nama = trim($_POST['nama_alat']);
    $kat  = (int)$_POST['id_kategori'];
    $total = max(0, (int)$_POST['jumlah_total']);
    $ket  = trim($_POST['keterangan']);
    try {
        $st = mysqli_prepare($koneksi, "INSERT INTO alat (kode_alat, nama_alat, id_kategori, jumlah_total, stok, keterangan) VALUES (?,?,?,?,?,?)");
        mysqli_stmt_bind_param($st, "ssiiis", $kode, $nama, $kat, $total, $total, $ket);
        mysqli_stmt_execute($st);
        set_flash('success', "Alat \"$nama\" berhasil ditambahkan.");
    } catch (mysqli_sql_exception $ex) {
        set_flash('danger', "Gagal menyimpan: kode alat \"$kode\" kemungkinan sudah dipakai.");
    }
    header("Location: data_alat.php"); exit;
}

// ---- EDIT ----
if (isset($_POST['edit_alat'])) {
    $id   = (int)$_POST['id_alat'];
    $kode = strtoupper(trim($_POST['kode_alat']));
    $nama = trim($_POST['nama_alat']);
    $kat  = (int)$_POST['id_kategori'];
    $total_baru = max(0, (int)$_POST['jumlah_total']);
    $ket  = trim($_POST['keterangan']);
    try {
        mysqli_begin_transaction($koneksi);
        $st = mysqli_prepare($koneksi, "SELECT jumlah_total, stok FROM alat WHERE id_alat = ? FOR UPDATE");
        mysqli_stmt_bind_param($st, "i", $id);
        mysqli_stmt_execute($st);
        $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
        if (!$lama) { throw new Exception("Alat tidak ditemukan."); }
        $stok_baru = $lama['stok'] + ($total_baru - $lama['jumlah_total']);   // stok ikut menyesuaikan selisih total
        if ($stok_baru < 0) { throw new Exception("Jumlah total tidak boleh lebih kecil dari unit yang sedang dipinjam."); }
        $st = mysqli_prepare($koneksi, "UPDATE alat SET kode_alat=?, nama_alat=?, id_kategori=?, jumlah_total=?, stok=?, keterangan=? WHERE id_alat=?");
        mysqli_stmt_bind_param($st, "ssiiisi", $kode, $nama, $kat, $total_baru, $stok_baru, $ket, $id);
        mysqli_stmt_execute($st);
        mysqli_commit($koneksi);
        set_flash('success', "Data alat berhasil diperbarui.");
    } catch (Throwable $ex) {
        mysqli_rollback($koneksi);
        set_flash('danger', $ex instanceof mysqli_sql_exception ? "Gagal menyimpan: kode alat sudah dipakai." : $ex->getMessage());
    }
    header("Location: data_alat.php"); exit;
}

// ---- HAPUS ----
if (isset($_POST['hapus_alat'])) {
    $id = (int)$_POST['id_alat'];
    try {
        $st = mysqli_prepare($koneksi, "DELETE FROM alat WHERE id_alat = ?");
        mysqli_stmt_bind_param($st, "i", $id);
        mysqli_stmt_execute($st);
        set_flash('success', "Alat berhasil dihapus.");
    } catch (mysqli_sql_exception $ex) {
        set_flash('danger', "Alat tidak dapat dihapus karena sudah memiliki riwayat peminjaman.");
    }
    header("Location: data_alat.php"); exit;
}

$judul = 'Data Alat';
$menu  = 'alat';
$kategori = mysqli_fetch_all(mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY id_kategori"), MYSQLI_ASSOC);

$cari = trim($_GET['q'] ?? '');
$like = '%' . $cari . '%';
$st = mysqli_prepare($koneksi,
    "SELECT a.*, k.nama_kategori FROM alat a INNER JOIN kategori k ON k.id_kategori = a.id_kategori
     WHERE a.nama_alat LIKE ? OR a.kode_alat LIKE ? OR k.nama_kategori LIKE ?
     ORDER BY a.id_kategori, a.kode_alat");
mysqli_stmt_bind_param($st, "sss", $like, $like, $like);
mysqli_stmt_execute($st);
$daftar = mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC);

function opsi_kategori($kategori, $terpilih = 0) {
    $o = '';
    foreach ($kategori as $k) {
        $o .= "<option value='" . (int)$k['id_kategori'] . "'" . ($k['id_kategori'] == $terpilih ? ' selected' : '') . ">" . e($k['nama_kategori']) . "</option>";
    }
    return $o;
}

include 'partials/atas.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h3 class="mb-0"><i class="bi bi-router text-primary me-2"></i>Data Alat Laboratorium</h3>
        <p class="text-muted mb-0">Kelola perangkat, kabel, peralatan, dan ruang yang dapat dipinjam.</p>
    </div>
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="bi bi-plus-lg me-1"></i>Tambah Alat</button>
</div>

<form method="GET" class="input-group mb-3">
    <input type="text" name="q" class="form-control" placeholder="Cari kode, nama alat, atau kategori..." value="<?php echo e($cari); ?>">
    <button class="btn btn-outline-primary"><i class="bi bi-search"></i> Cari</button>
    <?php if ($cari !== ''): ?><a href="data_alat.php" class="btn btn-outline-secondary">Reset</a><?php endif; ?>
</form>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
    <table class="table table-hover table-striped mb-0 align-middle">
        <thead class="thead-lab"><tr>
            <th>Kode</th><th>Nama Alat</th><th>Kategori</th><th class="text-center">Total</th><th class="text-center">Tersedia</th><th class="text-center">Kelola</th>
        </tr></thead>
        <tbody>
        <?php if (!$daftar): ?>
            <tr><td colspan="6" class="text-center text-muted py-3">Data alat tidak ditemukan.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftar as $a):
            $warna = $a['stok'] <= 0 ? 'bg-danger' : ($a['stok'] <= 2 ? 'bg-warning text-dark' : 'bg-success'); ?>
            <tr>
                <td><code><?php echo e($a['kode_alat']); ?></code></td>
                <td><strong><?php echo e($a['nama_alat']); ?></strong><br><small class="text-muted"><?php echo e($a['keterangan']); ?></small></td>
                <td><?php echo e($a['nama_kategori']); ?></td>
                <td class="text-center"><?php echo (int)$a['jumlah_total']; ?></td>
                <td class="text-center"><span class="badge <?php echo $warna; ?> fs-6 px-3"><?php echo (int)$a['stok']; ?></span></td>
                <td class="text-center text-nowrap">
                    <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalEdit<?php echo $a['id_alat']; ?>"><i class="bi bi-pencil-square"></i> Edit</button>
                    <form method="POST" class="d-inline" onsubmit="return confirm('Hapus alat ini?')">
                        <input type="hidden" name="id_alat" value="<?php echo $a['id_alat']; ?>">
                        <button name="hapus_alat" class="btn btn-danger btn-sm"><i class="bi bi-trash3"></i> Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" data-bs-backdrop="static" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header bg-success text-white"><h5 class="modal-title">Tambah Alat Baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST">
        <div class="modal-body">
            <div class="row g-3">
                <div class="col-5"><label class="form-label fw-bold">Kode Alat</label><input type="text" name="kode_alat" class="form-control" placeholder="NET-006" required maxlength="20"></div>
                <div class="col-7"><label class="form-label fw-bold">Kategori</label><select name="id_kategori" class="form-select" required><?php echo opsi_kategori($kategori); ?></select></div>
                <div class="col-12"><label class="form-label fw-bold">Nama Alat</label><input type="text" name="nama_alat" class="form-control" placeholder="Contoh: Router MikroTik hEX" required maxlength="100"></div>
                <div class="col-12"><label class="form-label fw-bold">Jumlah Unit</label><input type="number" name="jumlah_total" class="form-control" min="0" value="1" required></div>
                <div class="col-12"><label class="form-label fw-bold">Keterangan</label><input type="text" name="keterangan" class="form-control" maxlength="255"></div>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="tambah_alat" class="btn btn-success">Simpan</button></div>
    </form>
</div></div></div>

<!-- Modal Edit (satu per alat) -->
<?php foreach ($daftar as $a): ?>
<div class="modal fade" id="modalEdit<?php echo $a['id_alat']; ?>" data-bs-backdrop="static" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header bg-warning"><h5 class="modal-title">Ubah Data Alat</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST">
        <div class="modal-body">
            <input type="hidden" name="id_alat" value="<?php echo $a['id_alat']; ?>">
            <div class="row g-3">
                <div class="col-5"><label class="form-label fw-bold">Kode Alat</label><input type="text" name="kode_alat" class="form-control" value="<?php echo e($a['kode_alat']); ?>" required maxlength="20"></div>
                <div class="col-7"><label class="form-label fw-bold">Kategori</label><select name="id_kategori" class="form-select"><?php echo opsi_kategori($kategori, $a['id_kategori']); ?></select></div>
                <div class="col-12"><label class="form-label fw-bold">Nama Alat</label><input type="text" name="nama_alat" class="form-control" value="<?php echo e($a['nama_alat']); ?>" required maxlength="100"></div>
                <div class="col-12"><label class="form-label fw-bold">Jumlah Unit (total)</label><input type="number" name="jumlah_total" class="form-control" min="0" value="<?php echo (int)$a['jumlah_total']; ?>" required>
                    <div class="form-text">Unit yang sedang dipinjam tidak ikut berubah; tersedia = total &minus; dipinjam/rusak.</div></div>
                <div class="col-12"><label class="form-label fw-bold">Keterangan</label><input type="text" name="keterangan" class="form-control" value="<?php echo e($a['keterangan']); ?>" maxlength="255"></div>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="edit_alat" class="btn btn-warning">Simpan Perubahan</button></div>
    </form>
</div></div></div>
<?php endforeach; ?>
<?php include 'partials/bawah.php'; ?>
