<?php
require_once __DIR__ . '/koneksi.php';
if (!empty($_SESSION['voter_id'])) redirect('pemilih/kandidat.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $uid = strtoupper(trim((string) ($_POST['rfid_uid'] ?? '')));
    $statement = $pdo->prepare('SELECT id, nama, status_memilih FROM voters WHERE rfid_uid = ? LIMIT 1');
    $statement->execute([$uid]);
    $voter = $statement->fetch();
    if (!$voter) {
        $error = 'UID RFID tidak terdaftar. Hubungi panitia untuk mendaftarkan kartu Anda.';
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
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Login RFID | VOTINGKU</title><link rel="icon" type="image/svg+xml" href="assets/img/votingku-icon.svg"><script src="assets/js/theme.js"></script><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"></head>
<body class="auth-page"><a class="back-home" href="login_pemilih.php"><i class="fa-solid fa-arrow-left"></i> Pilih metode lain</a><main class="auth-card"><a class="brand dark-brand auth-brand" href="index.php"><span class="brand-icon"><i class="fa-solid fa-check-to-slot"></i></span><span>VOTINGKU<small>E-Voting Sekolah</small></span></a><h1>Masuk dengan RFID</h1><p class="muted">Tempelkan kartu pada reader atau masukkan UID secara manual.</p><?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>UID RFID</label><div class="input-icon"><i class="fa-solid fa-wifi"></i><input id="rfid-input" name="rfid_uid" required autocomplete="off" placeholder="Scan atau ketik UID"></div><button class="button button-primary full-width" type="submit">Verifikasi Kartu <i class="fa-solid fa-arrow-right"></i></button></form><p class="auth-hint"><i class="fa-solid fa-circle-info"></i> Reader keyboard-wedge akan mengisi kolom ini otomatis.</p></main><script src="assets/js/script.js"></script></body></html>
