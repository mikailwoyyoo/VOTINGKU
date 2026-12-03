<?php
require_once __DIR__ . '/../koneksi.php';
require_admin();
$errors = [];
$created = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $names = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($_POST['nama_list'] ?? '')) ?: []), static fn($name) => $name !== ''));
    $kelas = trim((string) ($_POST['kelas'] ?? ''));
    if (!$names || count($names) > 100) $errors[] = 'Masukkan 1 sampai 100 nama siswa, satu nama per baris.';
    foreach ($names as $name) {
        if (mb_strlen($name) > 100) $errors[] = 'Nama siswa tidak boleh lebih dari 100 karakter.';
    }
    if ($kelas === '' || mb_strlen($kelas) > 30) $errors[] = 'Kelas wajib diisi (maksimal 30 karakter).';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $exists = $pdo->prepare('SELECT 1 FROM voters WHERE token=?');
            $insert = $pdo->prepare('INSERT INTO voters (nama,kelas,token) VALUES (?,?,?)');
            $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
            $sequence = (int) $pdo->query('SELECT COALESCE(MAX(id),0)+1 FROM voters')->fetchColumn();
            foreach ($names as $name) {
                do {
                    $token = 'EV' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT) . $alphabet[($sequence - 1) % strlen($alphabet)];
                    $exists->execute([$token]);
                    $sequence++;
                } while ($exists->fetchColumn());
                $insert->execute([$name, $kelas, $token]);
                $created[] = ['nama' => $name, 'token' => $token];
            }
            $pdo->commit();
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Token gagal dibuat. Pastikan data belum terdaftar lalu coba kembali.';
        }
    }
}
admin_header('Generator Token', 'pemilih');
?>
<?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
<?php if ($created): ?><div class="alert success"><?= count($created) ?> token berhasil dibuat dan disimpan.</div><?php endif; ?>
<section class="form-card"><h2>Buat akun pemilih dengan token otomatis</h2><p class="muted" style="margin-bottom:16px">Masukkan satu nama siswa per baris. Token unik dibuat otomatis dan akun pemilih langsung disimpan.</p><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><div class="form-grid"><div class="form-group"><label>Nama Siswa (satu per baris)</label><textarea class="form-control textarea" name="nama_list" rows="8" placeholder="Andi Saputra&#10;Bunga Lestari" required></textarea><small class="help-text">Maksimal 100 siswa per proses.</small></div><div class="form-group"><label>Kelas</label><input class="form-control" name="kelas" maxlength="30" placeholder="Contoh: X IPA 1" required><div class="voter-notice" style="margin-top:14px"><i class="fa-solid fa-circle-info"></i> Token dibuat seperti EV001A, EV002B, dan seterusnya. UID RFID dapat ditambahkan kemudian dari menu Pendaftaran RFID.</div></div></div><button class="button button-primary button-small" type="submit"><i class="fa-solid fa-wand-magic-sparkles"></i> Buat Token &amp; Pemilih</button></form></section>
<?php if ($created): ?><section class="table-card"><div class="table-wrap"><table><thead><tr><th>NAMA SISWA</th><th>TOKEN PEMILIH</th><th>KELAS</th></tr></thead><tbody><?php foreach ($created as $row): ?><tr><td><?= e($row['nama']) ?></td><td><span class="badge"><?= e($row['token']) ?></span></td><td><?= e($kelas) ?></td></tr><?php endforeach; ?></tbody></table></div></section><?php endif; ?>
<?php admin_footer(); ?>
