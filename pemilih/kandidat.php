<?php
require_once __DIR__ . '/../koneksi.php';
require_voter();
$stmt = $pdo->prepare('SELECT nama,kelas,status_memilih FROM voters WHERE id=?');
$stmt->execute([(int) $_SESSION['voter_id']]);
$voter = $stmt->fetch();
if (!$voter || (int) $voter['status_memilih'] === 1) {
    $_SESSION = [];
    session_destroy();
    redirect('../login_pemilih.php');
}
$candidates = $pdo->query('SELECT id,nomor_urut,nama,kelas,foto,visi,misi FROM candidates ORDER BY nomor_urut')->fetchAll();
$status = election_status($pdo);
$error = $_SESSION['vote_error'] ?? '';
unset($_SESSION['vote_error']);
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Bilik Suara | VOTINGKU</title><link rel="icon" type="image/svg+xml" href="../assets/img/votingku-icon.svg"><script src="../assets/js/theme.js"></script><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"></head>
<body class="voter-page"><header class="voter-topbar"><a class="brand dark-brand" href="../index.php"><span class="brand-icon"><i class="fa-solid fa-check-to-slot"></i></span><span>VOTINGKU<small>E-Voting Sekolah</small></span></a><div class="voter-identity"><span class="avatar"><?= e(mb_strtoupper(mb_substr($voter['nama'], 0, 1))) ?></span><span class="voter-identity-copy"><b><?= e($voter['nama']) ?></b><small><?= e($voter['kelas']) ?></small></span></div><a class="button button-outline button-small voter-logout" href="../logout.php"><i class="fa-solid fa-arrow-right-from-bracket"></i><span>Keluar</span></a></header>
<main class="voter-main"><div class="voter-heading"><p class="eyebrow"><i class="fa-solid fa-check-to-slot"></i> BILIK SUARA DIGITAL</p><h1>Pilih kandidat pilihanmu</h1><p>Halo, <?= e($voter['nama']) ?>. Suaramu menentukan masa depan organisasi sekolah.</p></div>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<?php if ($status !== 'dibuka'): ?><div class="alert error voter-closed"><i class="fa-solid fa-lock"></i> Pemilihan saat ini ditutup. Suara tidak dapat dikirim.</div><?php else: ?><div class="voter-notice"><span class="voter-notice-icon"><i class="fa-solid fa-shield-halved"></i></span><span><b>Pilih dengan bijak</b><small>Pilih satu kandidat dengan cermat. Suara yang sudah diberikan tidak dapat diubah.</small></span></div><?php endif; ?>
<?php if (!$candidates): ?><div class="empty-state">Kandidat belum tersedia. Silakan hubungi panitia.</div><?php else: ?><div class="candidate-cards"><?php foreach ($candidates as $candidate): ?><article class="candidate-card">
<?php if ($candidate['foto']): ?><img class="candidate-photo" src="../<?= e($candidate['foto']) ?>" alt="Foto <?= e($candidate['nama']) ?>" loading="lazy"><?php else: ?><div class="candidate-photo candidate-photo-empty"><i class="fa-regular fa-user"></i></div><?php endif; ?>
<div class="candidate-content"><span class="candidate-number"><i class="fa-solid fa-hashtag"></i> NOMOR URUT <?= (int) $candidate['nomor_urut'] ?></span><h2 class="candidate-name"><?= e($candidate['nama']) ?></h2><span class="candidate-class"><i class="fa-solid fa-graduation-cap"></i> <?= e($candidate['kelas']) ?></span><div class="candidate-profile"><h3><i class="fa-regular fa-lightbulb"></i> VISI</h3><p><?= e($candidate['visi']) ?></p></div><div class="candidate-profile"><h3><i class="fa-solid fa-list-check"></i> MISI</h3><p><?= e($candidate['misi']) ?></p></div><?php if ($status === 'dibuka'): ?><button class="button button-primary" type="button" data-vote-candidate="<?= (int) $candidate['id'] ?>" data-candidate-name="<?= e($candidate['nama']) ?>">Pilih Kandidat <i class="fa-solid fa-arrow-right"></i></button><?php endif; ?></div>
</article><?php endforeach; ?></div><?php endif; ?></main>
<div class="modal-backdrop" id="vote-modal"><section class="modal" role="dialog" aria-modal="true" aria-labelledby="vote-confirm-title"><span class="modal-icon"><i class="fa-solid fa-check-to-slot"></i></span><h2 id="vote-confirm-title">Konfirmasi pilihan</h2><p>Apakah Anda yakin ingin memilih <b data-candidate-name></b>? Suara yang sudah diberikan tidak dapat diubah.</p><form action="simpan_suara.php" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="candidate_id" value=""><div class="modal-actions"><button type="button" class="button button-outline" data-modal-close>Batalkan</button><button type="submit" class="button button-primary">Ya, Saya Yakin</button></div></form></section></div><script src="../assets/js/script.js"></script></body></html>
