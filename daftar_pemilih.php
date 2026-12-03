<?php
require_once __DIR__ . '/koneksi.php';

$errors = [];
$name = '';
$class = '';
$submitted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['nama'] ?? ''));
    $class = trim((string) ($_POST['kelas'] ?? ''));

    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Nama wajib diisi dan maksimal 100 karakter.';
    }
    if ($class === '' || mb_strlen($class) > 30) {
        $errors[] = 'Kelas wajib diisi dan maksimal 30 karakter.';
    }

    if (!$errors) {
        $existingVoter = $pdo->prepare('SELECT id FROM voters WHERE nama=? AND kelas=? LIMIT 1');
        $existingVoter->execute([$name, $class]);
        $existingRequest = $pdo->prepare("SELECT id FROM voter_registration_requests WHERE nama=? AND kelas=? AND status='menunggu' LIMIT 1");
        $existingRequest->execute([$name, $class]);

        if ($existingVoter->fetchColumn()) {
            $errors[] = 'Data siswa ini sudah terdaftar. Silakan gunakan token dari panitia.';
        } elseif ($existingRequest->fetchColumn()) {
            $errors[] = 'Permohonan dengan nama dan kelas tersebut sudah menunggu persetujuan admin.';
        } else {
            $insert = $pdo->prepare('INSERT INTO voter_registration_requests (nama,kelas) VALUES (?,?)');
            $insert->execute([$name, $class]);
            flash('Permohonan terkirim. Tunggu persetujuan panitia untuk menerima token pemilih.');
            redirect('daftar_pemilih.php');
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Daftar Pemilih | VOTINGKU</title>
  <link rel="icon" type="image/svg+xml" href="assets/img/votingku-icon.svg">
  <script src="assets/js/theme.js"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="auth-page voter-login-page">
  <a class="back-home voter-login-back" href="login_pemilih.php"><i class="fa-solid fa-arrow-left"></i> Kembali ke login</a>
  <main class="auth-card voter-login-card voter-registration-card">
    <a class="brand dark-brand auth-brand" href="index.php"><span class="brand-icon"><i class="fa-solid fa-check-to-slot"></i></span><span>VOTINGKU<small>E-Voting Sekolah</small></span></a>
    <div class="voter-login-heading">
      <span class="voter-login-icon"><i class="fa-solid fa-user-plus"></i></span>
      <p class="eyebrow">PENDAFTARAN PEMILIH</p>
      <h1>Ajukan pendaftaran</h1>
      <p class="muted">Isi nama dan kelas sesuai data sekolah. Panitia akan memeriksa permohonan sebelum akun pemilih diaktifkan.</p>
    </div>
    <?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
    <?php show_flash(); ?>
    <form class="voter-login-form" method="post">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <label for="registration-name">Nama lengkap</label>
      <div class="input-icon"><i class="fa-regular fa-user" aria-hidden="true"></i><input id="registration-name" name="nama" maxlength="100" required autocomplete="name" value="<?= e($name) ?>" placeholder="Nama sesuai data sekolah"></div>
      <label for="registration-class">Kelas</label>
      <div class="input-icon"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i><input id="registration-class" name="kelas" maxlength="30" required value="<?= e($class) ?>" placeholder="Contoh: XI IPA 1"></div>
      <button class="button button-primary full-width voter-login-submit" type="submit"><span>Kirim permohonan</span><i class="fa-solid fa-arrow-right"></i></button>
    </form>
    <p class="auth-hint voter-login-hint"><i class="fa-solid fa-shield-halved"></i> Pendaftaran belum memberikan hak pilih sampai disetujui admin. Token akan dibuat setelah persetujuan.</p>
  </main>
  <script src="assets/js/script.js"></script>
</body>
</html>
