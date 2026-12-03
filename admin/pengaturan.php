<?php
require_once __DIR__ . '/../koneksi.php';
require_admin();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $status = (string) ($_POST['status_pemilihan'] ?? '');
    if (!in_array($status, ['dibuka', 'ditutup'], true)) {
        $errors[] = 'Status pemilihan tidak valid.';
    } elseif ($status === 'dibuka' && (int) $pdo->query('SELECT COUNT(*) FROM candidates')->fetchColumn() < 3) {
        $errors[] = 'Tambahkan minimal tiga kandidat sebelum membuka pemilihan.';
    } else {
        $stmt = $pdo->prepare('UPDATE settings SET status_pemilihan=? WHERE id=(SELECT id FROM (SELECT id FROM settings ORDER BY id LIMIT 1) AS first_setting)');
        $stmt->execute([$status]);
        flash($status === 'dibuka' ? 'Pemilihan berhasil dibuka.' : 'Pemilihan ditutup. Hasil pemilihan kini dapat dilihat.');
        redirect('pengaturan.php');
    }
}
$status = election_status($pdo);
$totalVotes = (int) $pdo->query('SELECT COUNT(*) FROM votes')->fetchColumn();
admin_header('Pengaturan Pemilihan', 'pengaturan');
?>
<?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
<section class="panel"><div class="panel-head"><h2>Status pemilihan saat ini</h2><span class="status-pill <?= e($status) ?>"><?= $status === 'dibuka' ? 'Dibuka' : 'Ditutup' ?></span></div><p class="muted"><?= $status === 'dibuka' ? 'Pemilih dapat masuk dan memberikan suara. Menutup pemilihan akan mengaktifkan halaman hasil.' : 'Pemilih belum dapat memberikan suara. Hasil akan dapat dilihat setelah pemilihan ditutup.' ?></p><div class="stats-grid" style="grid-template-columns:repeat(2,1fr);max-width:500px;margin-bottom:0"><article class="stat-card"><strong><?= $totalVotes ?></strong><span>Suara telah masuk</span></article><article class="stat-card"><strong><?= (int) $pdo->query('SELECT COUNT(*) FROM candidates')->fetchColumn() ?></strong><span>Kandidat terdaftar</span></article></div></section>
<section class="form-card" style="margin-top:18px"><h2>Ubah status</h2><p class="muted">Perubahan status langsung berlaku pada sisi backend. Pemilihan yang ditutup akan menolak setiap percobaan penyimpanan suara.</p><div class="form-actions"><?php if ($status === 'ditutup'): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="status_pemilihan" value="dibuka"><button class="button button-primary button-small" type="submit" data-confirm-message="Buka pemilihan sekarang?"><i class="fa-solid fa-lock-open"></i> Buka Pemilihan</button></form><?php else: ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="status_pemilihan" value="ditutup"><button class="button button-primary button-small" type="submit" data-confirm-message="Tutup pemilihan? Pemilih tidak akan bisa mengirim suara lagi."><i class="fa-solid fa-lock"></i> Tutup Pemilihan</button></form><?php endif; ?></div></section>
<?php admin_footer(); ?>
