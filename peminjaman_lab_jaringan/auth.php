<?php
// Fungsi bantu: session, hak akses, escape output, flash message
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include_once __DIR__ . '/koneksi.php';

function e($teks) { return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8'); }

function wajib_login() {
    if (!isset($_SESSION['id_user'])) { header("Location: login.php"); exit; }
}
function adalah_admin() { return ($_SESSION['role'] ?? '') === 'admin'; }
function wajib_admin() {
    wajib_login();
    if (!adalah_admin()) {
        http_response_code(403);
        die("Akses ditolak. Halaman ini khusus Laboran (admin).");
    }
}
function label_role($role) {
    return ['admin' => 'Laboran', 'guru' => 'Guru', 'siswa' => 'Siswa'][$role] ?? $role;
}
function set_flash($tipe, $pesan) { $_SESSION['flash'] = [$tipe, $pesan]; }
function tampil_flash() {
    if (!empty($_SESSION['flash'])) {
        [$tipe, $pesan] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo "<div class='alert alert-" . e($tipe) . " alert-dismissible fade show'>" . e($pesan) .
             "<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}

// ---- CSRF sederhana (dipakai form baru; form lama tetap berjalan) ----
function csrf_token() {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_valid() {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}
