<?php
require_once __DIR__ . '/koneksi.php';
if (!empty($_SESSION['voter_id'])) redirect('pemilih/kandidat.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $token = strtoupper(trim((string) ($_POST['token'] ?? '')));
    $statement = $pdo->prepare('SELECT id, nama, status_memilih FROM voters WHERE token = ? LIMIT 1');
    $statement->execute([$token]);
    $voter = $statement->fetch();
    if (!$voter) {
        $error = 'Token tidak ditemukan. Periksa kembali token Anda.';
    } elseif ((int) $voter['status_memilih'] === 1) {
        $error = 'Akun ini sudah digunakan untuk memilih.';
    } else {
        session_regenerate_id(true);
        $_SESSION['voter_id'] = (int) $voter['id'];
        $_SESSION['voter_name'] = $voter['nama'];
        redirect('pemilih/kandidat.php');
    }
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Login Pemilih | VOTINGKU</title><link rel="icon" type="image/svg+xml" href="assets/img/votingku-icon.svg"><script src="assets/js/theme.js"></script><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"></head>
<body class="auth-page voter-login-page"><a class="back-home voter-login-back" href="index.php"><i class="fa-solid fa-arrow-left"></i> Kembali ke beranda</a><div class="voter-login-layout"><main class="auth-card voter-login-card"><a class="brand dark-brand auth-brand" href="index.php"><span class="brand-icon"><i class="fa-solid fa-check-to-slot"></i></span><span>VOTINGKU<small>E-Voting Sekolah</small></span></a><div class="voter-login-heading"><span class="voter-login-icon"><i class="fa-solid fa-user-check"></i></span><p class="eyebrow">AKSES PEMILIH</p><h1>Masuk sebagai Pemilih</h1><p class="muted">Gunakan token yang diberikan panitia untuk masuk ke bilik suara.</p></div>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form class="voter-login-form" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label for="voter-token-input">Token Pemilih</label><div class="input-icon"><i class="fa-solid fa-ticket" aria-hidden="true"></i><input id="voter-token-input" name="token" required autocomplete="off" autocapitalize="characters" placeholder="Contoh: EV001A" autofocus></div><button class="button button-primary full-width voter-login-submit" type="submit"><span>Lanjutkan</span><i class="fa-solid fa-arrow-right"></i></button></form><div class="auth-divider"><span>atau</span></div><a class="button button-outline full-width voter-rfid-link" href="login_rfid.php"><i class="fa-solid fa-id-card"></i> Masuk dengan RFID</a><p class="auth-hint voter-register-link">Belum terdaftar? <a href="daftar_pemilih.php">Ajukan pendaftaran <i class="fa-solid fa-arrow-right"></i></a></p><p class="auth-hint voter-login-hint"><i class="fa-regular fa-circle-question"></i> Butuh bantuan? Hubungi panitia pemilihan.</p></main>
<section class="public-results voter-login-results" id="public-results" aria-labelledby="voter-results-title"><div class="public-results-head"><div><p class="eyebrow">PEMANTAUAN PEMILIHAN</p><h2 id="voter-results-title">Hasil Voting</h2><p>Hasil diperbarui otomatis setiap 10 detik setelah pemilihan ditutup.</p></div><span class="public-results-state" id="results-live-state" aria-live="polite"><i class="fa-solid fa-lock"></i> Memeriksa status</span></div><div class="public-results-lock" id="results-locked"><i class="fa-solid fa-lock"></i> Hasil suara disembunyikan selama pemilihan berlangsung.</div><div class="public-results-content" id="results-content" hidden><div class="public-results-list" id="public-results-list"></div><div class="public-results-chart"><div class="chart-wrap"><canvas id="public-results-chart"></canvas></div></div></div></section></div><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script><script>window.eVotingPublicResults={available:false};</script><script src="assets/js/script.js"></script></body></html>
