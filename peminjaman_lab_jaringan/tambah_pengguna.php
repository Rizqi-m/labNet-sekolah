<?php
require_once 'auth.php';
wajib_admin();

$role_valid = ['admin', 'guru', 'siswa'];
$error = [];
$in = ['nama_lengkap' => '', 'username' => '', 'role' => 'siswa', 'kelas' => ''];

if (isset($_POST['simpan']) || isset($_POST['simpan_lagi'])) {
    $in['nama_lengkap'] = trim($_POST['nama_lengkap'] ?? '');
    $in['username']     = trim($_POST['username'] ?? '');
    $in['role']         = in_array($_POST['role'] ?? '', $role_valid, true) ? $_POST['role'] : 'siswa';
    $in['kelas']        = trim($_POST['kelas'] ?? '');
    $password           = $_POST['password'] ?? '';
    $ulang              = $_POST['password2'] ?? '';

    if (!csrf_valid())                                              { $error[] = "Sesi formulir tidak valid, muat ulang halaman lalu coba lagi."; }
    if ($in['nama_lengkap'] === '' || mb_strlen($in['nama_lengkap']) > 100) { $error['nama_lengkap'] = "Nama wajib diisi (maks. 100 karakter)."; }
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $in['username']))   { $error['username'] = "Username 3-50 karakter: huruf, angka, titik, garis bawah, atau strip."; }
    if ($in['role'] === 'siswa' && $in['kelas'] === '')             { $error['kelas'] = "Kelas wajib diisi untuk siswa."; }
    if (mb_strlen($in['kelas']) > 30)                               { $error['kelas'] = "Kelas maksimal 30 karakter."; }
    if (strlen($password) < 6)                                      { $error['password'] = "Password minimal 6 karakter."; }
    elseif ($password !== $ulang)                                   { $error['password2'] = "Konfirmasi password tidak sama."; }

    if (!$error) {
        $kelas = $in['role'] === 'siswa' ? $in['kelas'] : null;
        $hash  = password_hash($password, PASSWORD_DEFAULT);
        try {
            $st = mysqli_prepare($koneksi, "INSERT INTO users (nama_lengkap, username, password, role, kelas) VALUES (?,?,?,?,?)");
            mysqli_stmt_bind_param($st, "sssss", $in['nama_lengkap'], $in['username'], $hash, $in['role'], $kelas);
            mysqli_stmt_execute($st);
            set_flash('success', "Pengguna \"" . $in['username'] . "\" berhasil ditambahkan.");
            header("Location: " . (isset($_POST['simpan_lagi']) ? "tambah_pengguna.php" : "data_pengguna.php"));
            exit;
        } catch (mysqli_sql_exception $ex) {
            $error['username'] = "Username \"" . $in['username'] . "\" sudah dipakai, gunakan yang lain.";
        }
    }
}

$judul = 'Tambah Pengguna';
$menu  = 'pengguna';
$err = function ($k) use ($error) { return isset($error[$k]) ? "<div class='invalid-feedback d-block'>" . e($error[$k]) . "</div>" : ''; };
$inv = function ($k) use ($error) { return isset($error[$k]) ? ' is-invalid' : ''; };

include 'partials/atas.php';
?>
<div class="mb-4">
    <a href="data_pengguna.php" class="text-decoration-none small text-muted"><i class="bi bi-arrow-left me-1"></i>Kembali ke Data Pengguna</a>
    <h3 class="fw-bold mt-1 mb-1">Tambah Pengguna</h3>
    <p class="text-muted mb-0">Buat akun baru untuk Laboran, guru, atau siswa.</p>
</div>

<?php foreach ($error as $k => $m): if (is_int($k)): ?>
    <div class="alert alert-danger"><?php echo e($m); ?></div>
<?php endif; endforeach; ?>

<form method="POST" autocomplete="off" novalidate>
<input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card"><div class="card-body p-4">

            <h6 class="fw-bold mb-3">1. Peran</h6>
            <div class="row g-2 mb-4" id="pilihPeran">
                <?php
                $peran = [
                    'siswa' => ['Siswa', 'bi-mortarboard', 'Mengajukan peminjaman'],
                    'guru'  => ['Guru', 'bi-person-workspace', 'Mengajukan peminjaman'],
                    'admin' => ['Laboran', 'bi-shield-check', 'Akses penuh kelola sistem'],
                ];
                foreach ($peran as $v => [$t, $ik, $ket]): ?>
                <div class="col-4">
                    <input type="radio" class="btn-check" name="role" id="r_<?php echo $v; ?>" value="<?php echo $v; ?>" <?php echo $in['role'] === $v ? 'checked' : ''; ?>>
                    <label class="btn btn-outline-secondary w-100 py-3 text-center" for="r_<?php echo $v; ?>">
                        <i class="bi <?php echo $ik; ?> fs-4 d-block mb-1"></i><strong><?php echo $t; ?></strong>
                        <small class="d-none d-sm-block opacity-75"><?php echo $ket; ?></small>
                    </label>
                </div>
                <?php endforeach; ?>
            </div>

            <h6 class="fw-bold mb-3">2. Data diri</h6>
            <div class="row g-3 mb-4">
                <div class="col-12">
                    <label class="form-label" for="nama_lengkap">Nama lengkap</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control<?php echo $inv('nama_lengkap'); ?>" maxlength="100" value="<?php echo e($in['nama_lengkap']); ?>" placeholder="Max 30 huruf" autofocus>
                    <?php echo $err('nama_lengkap'); ?>
                </div>
                <div class="col-md-6" id="boxKelas">
                    <label class="form-label" for="kelas">Kelas</label>
                    <input type="text" id="kelas" name="kelas" class="form-control<?php echo $inv('kelas'); ?>" maxlength="30" value="<?php echo e($in['kelas']); ?>" placeholder=".....">
                    <?php echo $err('kelas'); ?>
                </div>
            </div>

            <h6 class="fw-bold mb-3">3. Akun masuk</h6>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control<?php echo $inv('username'); ?>" maxlength="50" value="<?php echo e($in['username']); ?>" placeholder="A-Z
                    " autocapitalize="none">
                    <?php echo $err('username'); ?>
                    <div class="form-text">Tidak bisa diubah setelah disimpan.</div>
                </div>
                <div class="col-md-6"></div>
                <div class="col-md-6">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group">
                        <input type="password" id="password" name="password" class="form-control<?php echo $inv('password'); ?>" minlength="6" placeholder="Minimal 6 karakter">
                        <button type="button" class="btn btn-outline-secondary" id="btnLihat" title="Tampilkan / sembunyikan"><i class="bi bi-eye"></i></button>
                    </div>
                    <?php echo $err('password'); ?>
                    <button type="button" class="btn btn-link btn-sm px-0 mt-1" id="btnAcak"><i class="bi bi-magic me-1"></i>Buat password acak</button>
                    <button type="button" class="btn btn-link btn-sm px-0 mt-1 ms-2 d-none" id="btnSalin"><i class="bi bi-clipboard me-1"></i><span>Salin</span></button>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password2">Ulangi password</label>
                    <input type="password" id="password2" name="password2" class="form-control<?php echo $inv('password2'); ?>" placeholder="Ketik ulang password">
                    <?php echo $err('password2'); ?>
                </div>
            </div>
        </div>
        <div class="card-footer bg-transparent d-flex flex-wrap gap-2 justify-content-end p-3">
            <a href="data_pengguna.php" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" name="simpan_lagi" class="btn btn-outline-primary"><i class="bi bi-plus-lg me-1"></i>Simpan &amp; tambah lagi</button>
            <button type="submit" name="simpan" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Simpan</button>
        </div></div>
    </div>

    <div class="col-lg-4">
        <div class="card"><div class="card-body">
            <h6 class="fw-bold"><i class="bi bi-info-circle text-primary me-1"></i>Catatan</h6>
            <ul class="small text-muted ps-3 mb-0">
                <li class="mb-2">Kolom <strong>Kelas</strong> hanya dipakai untuk siswa.</li>
                <li class="mb-2">Password disimpan terenkripsi, jadi tidak bisa dilihat lagi. Catat atau salin sebelum menyimpan.</li>
                <li class="mb-2">Gunakan <em>Simpan &amp; tambah lagi</em> untuk memasukkan beberapa akun berturut-turut.</li>
                <li>Pengguna bisa diubah atau di-reset passwordnya dari halaman Data Pengguna.</li>
            </ul>
        </div></div>
    </div>
</div>
</form>

<?php
$skrip_tambahan = <<<'JS'
<script>
(function () {
    var boxKelas = document.getElementById('boxKelas');
    function aturKelas() {
        var siswa = document.getElementById('r_siswa').checked;
        boxKelas.style.display = siswa ? '' : 'none';
    }
    document.querySelectorAll('input[name=role]').forEach(function (r) { r.addEventListener('change', aturKelas); });
    aturKelas();

    var pw = document.getElementById('password'), pw2 = document.getElementById('password2');
    var btnSalin = document.getElementById('btnSalin');
    document.getElementById('btnLihat').addEventListener('click', function () {
        var tampil = pw.type === 'password';
        pw.type = pw2.type = tampil ? 'text' : 'password';
        this.querySelector('i').className = 'bi ' + (tampil ? 'bi-eye-slash' : 'bi-eye');
    });
    document.getElementById('btnAcak').addEventListener('click', function () {
        var huruf = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789', out = '';
        var acak = new Uint32Array(10); crypto.getRandomValues(acak);
        acak.forEach(function (n) { out += huruf[n % huruf.length]; });
        pw.value = pw2.value = out;
        pw.type = pw2.type = 'text';
        document.getElementById('btnLihat').querySelector('i').className = 'bi bi-eye-slash';
        btnSalin.classList.remove('d-none');
    });
    btnSalin.addEventListener('click', function () {
        var label = this.querySelector('span');
        (navigator.clipboard ? navigator.clipboard.writeText(pw.value) : Promise.reject()).then(function () {
            label.textContent = 'Tersalin';
        }).catch(function () { pw.select(); document.execCommand('copy'); label.textContent = 'Tersalin'; });
        setTimeout(function () { label.textContent = 'Salin'; }, 1800);
    });
})();
</script>
JS;
include 'partials/bawah.php';
