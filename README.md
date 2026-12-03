# VOTINGKU

Aplikasi pemilihan organisasi sekolah berbasis PHP Native, MySQL, dan PDO.

## Instalasi XAMPP

1. Pastikan folder project berada di document root XAMPP, misalnya `C:\xamppppp\htdocs\votingku` pada workspace ini.
2. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, pilih **Import**, lalu import file `database.sql`.
4. Jika kredensial MySQL berbeda dari konfigurasi XAMPP standar, sesuaikan `$dbHost`, `$dbName`, `$dbUser`, dan `$dbPass` di `koneksi.php`.
5. Buka `http://localhost/votingku/`.

## Akun dan data uji

- Admin awal: username `admin`, password `admin123`.
- Token pemilih: `EV001A` sampai `EV005E`.
- RFID uji: `04A1B2C3` dan `04D4E5F6`.
- Tiga kandidat dan lima pemilih dummy sudah disediakan. Pemilihan awalnya **ditutup**.

Ganti password admin setelah login pertama dengan mengganti password hash di database. Hash dapat dibuat menggunakan `password_hash('password-baru', PASSWORD_DEFAULT)` di PHP.

## Alur operasional

1. Admin meninjau kandidat dan data pemilih; token baru dapat dibuat dari **Generator Token** atau saat menambah pemilih. Permohonan pemilih publik ditinjau melalui **Permohonan Pemilih**; token dibuat dan ditampilkan kepada admin hanya setelah persetujuan.
2. Daftarkan UID RFID dari menu **Pendaftaran RFID** bila diperlukan. UID hanya ditampilkan sebagai status, bukan nilai kartu.
3. Buka pemilihan dari **Pengaturan**. Pemilih masuk dengan token atau RFID, lalu memilih satu kandidat.
4. Setelah ditutup, hasil suara kandidat muncul di halaman welcome dan login pemilih, lalu diperbarui otomatis setiap 10 detik. Admin juga dapat melihat **Hasil Pemilihan** dan grafik quick count.

Suara disimpan dalam transaksi InnoDB. Baris pemilih dikunci dengan `SELECT ... FOR UPDATE`, dan batas unik `votes.voter_id` mencegah suara kedua pada tingkat database.

Perolehan suara kandidat tidak dikirim ke halaman publik maupun endpoint hasil selama pemilihan masih dibuka. Untuk database lama, impor ulang `database.sql` melalui phpMyAdmin; perintah `CREATE TABLE IF NOT EXISTS` akan menambahkan tabel permohonan tanpa menghapus data pemilih atau suara yang sudah ada.

## Tampilan

Gunakan tombol **Mode gelap/Mode terang** di kanan bawah untuk mengganti tema. Pilihan tema disimpan di browser yang digunakan.
