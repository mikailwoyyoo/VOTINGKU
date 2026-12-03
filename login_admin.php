<?php
require_once __DIR__ . '/koneksi.php';
if (!empty($_SESSION['admin_id'])) {
    redirect('admin/dashboard.php');
}

$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $statement = $pdo->prepare('SELECT id, username, password FROM admins WHERE username = ? LIMIT 1');
    $statement->execute([$username]);
    $admin = $statement->fetch();
    if ($admin && password_verify($password, $admin['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        redirect('admin/dashboard.php');
    }
    $error = 'Username atau password tidak sesuai. Periksa kembali lalu coba lagi.';
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login Administrator | VOTINGKU</title>
  <link rel="icon" type="image/svg+xml" href="assets/img/votingku-icon.svg">
  <script src="assets/js/theme.js"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="admin-login-page">
  <a class="admin-login-back" href="index.php"><i class="fa-solid fa-arrow-left"></i> Kembali ke beranda</a>
  <main class="admin-login-layout">
    <section class="admin-login-aside">
      <a class="brand admin-login-brand" href="index.php">
        <span class="brand-icon"><i class="fa-solid fa-check-to-slot"></i></span>
        <span>VOTINGKU<small>E-Voting Sekolah</small></span>
      </a>
      <div class="admin-login-message">
        <span class="admin-login-kicker"><i class="fa-solid fa-shield-halved"></i> PANEL ADMINISTRATOR</span>
        <h1>Kelola pemilihan<br>secara <span>transparan.</span></h1>
        <p>Pantau partisipasi, kelola kandidat, dan pastikan setiap suara tercatat dengan aman.</p>
        <div class="admin-login-features">
          <div><i class="fa-solid fa-circle-check"></i><span>Data pemilihan tersimpan terpusat</span></div>
          <div><i class="fa-solid fa-circle-check"></i><span>Satu pemilih hanya dapat memberi satu suara</span></div>
          <div><i class="fa-solid fa-circle-check"></i><span>Hasil dapat dipantau setelah pemilihan ditutup</span></div>
        </div>
      </div>
      <div class="admin-login-aside-footer"><i class="fa-solid fa-lock"></i> Akses khusus administrator sekolah</div>
    </section>
    <section class="admin-login-main">
      <div class="admin-login-card">
        <span class="admin-login-mobile-icon"><i class="fa-solid fa-user-shield"></i></span>
        <p class="eyebrow">SELAMAT DATANG KEMBALI</p>
        <h2>Masuk ke akun admin</h2>
        <p class="admin-login-subtitle">Masukkan kredensial administrator untuk melanjutkan.</p>
        <?php if ($error): ?>
          <div class="alert error" role="alert"><i class="fa-solid fa-circle-exclamation"></i> <?= e($error) ?></div>
        <?php endif; ?>
        <form method="post" class="admin-login-form">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <label for="admin-username">Username</label>
          <div class="input-icon">
            <i class="fa-regular fa-user"></i>
            <input id="admin-username" name="username" required autocomplete="username" autofocus value="<?= e($username) ?>" placeholder="Masukkan username">
          </div>
          <label for="admin-password">Password</label>
          <div class="input-icon password-field">
            <i class="fa-solid fa-lock"></i>
            <input id="admin-password" type="password" name="password" required autocomplete="current-password" placeholder="Masukkan password">
            <button type="button" class="password-toggle" data-password-toggle="admin-password" aria-label="Tampilkan password" aria-pressed="false"><i class="fa-regular fa-eye"></i></button>
          </div>
          <button class="button button-primary full-width admin-login-submit" type="submit">
            Masuk ke Dashboard <i class="fa-solid fa-arrow-right"></i>
          </button>
        </form>
        <p class="admin-login-security"><i class="fa-solid fa-shield-halved"></i> Koneksi login dilindungi dan hanya dapat diakses oleh admin.</p>
      </div>
      <footer class="admin-login-footer">© <?= date('Y') ?> VOTINGKU <span>•</span> Sistem Pemilihan Digital</footer>
    </section>
  </main>
  <script src="assets/js/script.js"></script>
</body>
</html>
