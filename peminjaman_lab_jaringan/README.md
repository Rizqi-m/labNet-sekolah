# LabNet Sekolah - Sistem Peminjaman Laboratorium Jaringan

Pengembangan dari aplikasi Inventaris Barang menjadi sistem peminjaman
alat dan ruang Laboratorium Jaringan sekolah (PHP native + MySQL/MariaDB + Bootstrap).

## Cara menjalankan (XAMPP)
1. Salin folder `peminjaman_lab_jaringan` ke `C:\xampp\htdocs\`.
2. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka phpMyAdmin -> tab **Import** -> pilih `db_lab_jaringan.sql` -> Go.
   (File ini otomatis membuat database `db_lab_jaringan`.)
4. Buka `http://localhost/peminjaman_lab_jaringan/`.

Pengaturan database ada di `koneksi.php` (default: root, tanpa password).
Bootstrap, ikon, dan Chart.js dimuat dari CDN, jadi komputer perlu terhubung internet.

## Akun contoh
| Peran | Username | Password |
|-------|----------|----------|
| Laboran (admin) | admin | admin123 |
| Guru | guru1 | guru123 |
| Siswa | siswa1 | siswa123 |

## Alur peminjaman
1. **Siswa/Guru** mengajukan peminjaman (alat/ruang, jumlah, lama pinjam, keperluan) -> status *Menunggu*.
2. **Laboran** menyetujui -> stok berkurang otomatis dan **hitung mundur** batas kembali dimulai
   (atau menolak dengan alasan). Laboran juga bisa mencatat peminjaman langsung atas nama siswa/guru.
3. Saat alat kembali, **Laboran** mencatat pengembalian beserta kondisi (baik / rusak / hilang).
   Stok bertambah hanya jika kondisi *baik*.

## Fitur per peran
- **Laboran**: dashboard, kelola data alat & kategori stok, kelola pengguna, setujui/tolak/kembalikan.
- **Guru & Siswa**: dashboard pribadi, ajukan & batalkan pengajuan, pantau status dan sisa waktu.

## Struktur file
- `index.php` dashboard | `peminjaman.php` transaksi | `data_alat.php` master alat | `data_pengguna.php` daftar/ubah/hapus akun
- `tambah_pengguna.php` form tambah pengguna (halaman tersendiri; validasi, password acak, simpan & tambah lagi)
- `login.php`, `logout.php`, `auth.php` (session & hak akses), `koneksi.php`, `partials/` (sidebar & layout)
- `db_lab_jaringan.sql` skema + data contoh

## Tampilan
Layout memakai sidebar kiri (menjadi menu geser di HP) dan tombol tema terang/gelap di bagian bawah sidebar; pilihan tema disimpan di browser.
