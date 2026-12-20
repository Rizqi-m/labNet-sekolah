<?php
require_once 'auth.php';
wajib_admin();

$role_valid = ['admin', 'guru', 'siswa'];

// ---- EDIT (password opsional) ----
if (isset($_POST['edit_user'])) {
    $id   = (int)$_POST['id_user'];
    $nama = trim($_POST['nama_lengkap']);
    $role = in_array($_POST['role'], $role_valid, true) ? $_POST['role'] : 'siswa';
    if ($id === (int)$_SESSION['id_user']) { $role = 'admin'; }   // cegah admin menurunkan role dirinya sendiri
    $kelas = $role === 'siswa' ? trim($_POST['kelas']) : null;
    $st = mysqli_prepare($koneksi, "UPDATE users SET nama_lengkap=?, role=?, kelas=? WHERE id_user=?");
    mysqli_stmt_bind_param($st, "sssi", $nama, $role, $kelas, $id);
    mysqli_stmt_execute($st);
    if ($_POST['password'] !== '') {
        $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $st = mysqli_prepare($koneksi, "UPDATE users SET password=? WHERE id_user=?");
        mysqli_stmt_bind_param($st, "si", $hash, $id);
        mysqli_stmt_execute($st);
    }
    set_flash('success', "Data pengguna berhasil diperbarui.");
    header("Location: data_pengguna.php"); exit;
}

// ---- HAPUS ----
if (isset($_POST['hapus_user'])) {
    $id = (int)$_POST['id_user'];
    if ($id === (int)$_SESSION['id_user']) {
        set_flash('danger', "Anda tidak dapat menghapus akun yang sedang dipakai.");
    } else {
        try {
            $st = mysqli_prepare($koneksi, "DELETE FROM users WHERE id_user = ?");
            mysqli_stmt_bind_param($st, "i", $id);
            mysqli_stmt_execute($st);
            set_flash('success', "Pengguna berhasil dihapus.");
        } catch (mysqli_sql_exception $ex) {
            set_flash('danger', "Pengguna tidak dapat dihapus karena sudah memiliki riwayat peminjaman.");
        }
    }
    header("Location: data_pengguna.php"); exit;
}

$judul = 'Pengguna';
$menu  = 'pengguna';
$daftar = mysqli_fetch_all(mysqli_query($koneksi, "SELECT * FROM users ORDER BY FIELD(role,'admin','guru','siswa'), nama_lengkap"), MYSQLI_ASSOC);
$warna_role = ['admin' => 'danger', 'guru' => 'primary', 'siswa' => 'success'];

function form_user($u = null) {
    $r = $u['role'] ?? 'siswa';
    ob_start(); ?>
    <div class="row g-3">
        <div class="col-12"><label class="form-label fw-bold">Nama Lengkap</label><input type="text" name="nama_lengkap" class="form-control" value="<?php echo e($u['nama_lengkap'] ?? ''); ?>" required maxlength="100"></div>
        <div class="col-6"><label class="form-label fw-bold">Username</label>
            <input type="text" name="username" class="form-control" value="<?php echo e($u['username'] ?? ''); ?>" <?php echo $u ? 'readonly' : 'required'; ?> maxlength="50"></div>
        <div class="col-6"><label class="form-label fw-bold">Password<?php echo $u ? ' baru' : ''; ?></label>
            <input type="password" name="password" class="form-control" <?php echo $u ? 'placeholder="Kosongkan jika tidak diubah"' : 'required minlength="6"'; ?>></div>
        <div class="col-6"><label class="form-label fw-bold">Peran</label>
            <select name="role" class="form-select">
                <option value="siswa" <?php echo $r==='siswa'?'selected':''; ?>>Siswa</option>
                <option value="guru"  <?php echo $r==='guru'?'selected':''; ?>>Guru</option>
                <option value="admin" <?php echo $r==='admin'?'selected':''; ?>>Laboran (admin)</option>
            </select></div>
        <div class="col-6"><label class="form-label fw-bold">Kelas (siswa)</label><input type="text" name="kelas" class="form-control" placeholder="XI TKJ 1" value="<?php echo e($u['kelas'] ?? ''); ?>" maxlength="30"></div>
    </div>
    <?php return ob_get_clean();
}

include 'partials/atas.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-0 fw-bold">Data Pengguna</h3>
        <p class="text-muted mb-0">Akun Laboran, guru, dan siswa yang dapat menggunakan sistem.</p>
    </div>
    <a href="tambah_pengguna.php" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>Tambah Pengguna</a>
</div>

<div class="card shadow-sm border-0"><div class="table-responsive">
<table class="table table-hover table-striped mb-0 align-middle">
    <thead class="thead-lab"><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Kelas</th><th class="text-center">Kelola</th></tr></thead>
    <tbody>
    <?php foreach ($daftar as $u): ?>
        <tr>
            <td><strong><?php echo e($u['nama_lengkap']); ?></strong></td>
            <td><code><?php echo e($u['username']); ?></code></td>
            <td><span class="badge bg-<?php echo $warna_role[$u['role']]; ?>"><?php echo e(label_role($u['role'])); ?></span></td>
            <td><?php echo e($u['kelas'] ?: '-'); ?></td>
            <td class="text-center text-nowrap">
                <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalEdit<?php echo $u['id_user']; ?>"><i class="bi bi-pencil-square"></i> Edit</button>
                <?php if ($u['id_user'] != $_SESSION['id_user']): ?>
                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus pengguna ini?')">
                    <input type="hidden" name="id_user" value="<?php echo $u['id_user']; ?>">
                    <button name="hapus_user" class="btn btn-danger btn-sm"><i class="bi bi-trash3"></i> Hapus</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>

<?php foreach ($daftar as $u): ?>
<div class="modal fade" id="modalEdit<?php echo $u['id_user']; ?>" data-bs-backdrop="static" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header bg-warning"><h5 class="modal-title">Ubah Pengguna</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST"><input type="hidden" name="id_user" value="<?php echo $u['id_user']; ?>">
    <div class="modal-body"><?php echo form_user($u); ?></div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="edit_user" class="btn btn-warning">Simpan Perubahan</button></div></form>
</div></div></div>
<?php endforeach; ?>
<?php include 'partials/bawah.php'; ?>
