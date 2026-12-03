<?php
require_once __DIR__ . '/../koneksi.php';
require_admin();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $voterId = filter_input(INPUT_POST, 'voter_id', FILTER_VALIDATE_INT);
    $uid = strtoupper(trim((string) ($_POST['rfid_uid'] ?? '')));
    if (!$voterId) $errors[] = 'Pilih siswa yang akan didaftarkan.';
    if (!preg_match('/^[A-Z0-9:-]{3,100}$/', $uid)) $errors[] = 'UID RFID harus berisi 3–100 karakter: huruf, angka, titik dua, atau tanda hubung.';
    if (!$errors) {
        try {
            $stmt = $pdo->prepare('UPDATE voters SET rfid_uid=? WHERE id=?');
            $stmt->execute([$uid, $voterId]);
            if ($stmt->rowCount() === 0) {
                $check = $pdo->prepare('SELECT id FROM voters WHERE id=? AND rfid_uid=?');
                $check->execute([$voterId, $uid]);
                if (!$check->fetchColumn()) throw new RuntimeException('Siswa tidak ditemukan.');
            }
            flash('UID RFID berhasil didaftarkan.');
            redirect('daftar_rfid.php');
        } catch (PDOException $exception) {
            $errors[] = $exception->getCode() === '23000' ? 'UID tersebut sudah terdaftar pada pemilih lain.' : 'UID RFID gagal disimpan.';
        } catch (RuntimeException $exception) {
            $errors[] = $exception->getMessage();
        }
    }
}
$unassigned = $pdo->query('SELECT id,nama,kelas FROM voters WHERE rfid_uid IS NULL OR rfid_uid = "" ORDER BY nama')->fetchAll();
$registered = $pdo->query('SELECT id,nama,kelas FROM voters WHERE rfid_uid IS NOT NULL AND rfid_uid <> "" ORDER BY nama')->fetchAll();
admin_header('Pendaftaran RFID', 'rfid');
?>
<?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
<section class="form-card"><h2>Daftarkan kartu RFID</h2><p class="muted" style="margin-bottom:14px">UID disimpan secara privat dan tidak ditampilkan dalam daftar.</p><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><div class="form-grid"><div class="form-group"><label>Pilih Siswa</label><select class="form-control" name="voter_id" required><option value="">Pilih siswa</option><?php foreach ($unassigned as $voter): ?><option value="<?= (int) $voter['id'] ?>"><?= e($voter['nama']) ?> — <?= e($voter['kelas']) ?></option><?php endforeach; ?></select></div><div class="form-group"><label>UID RFID</label><input class="form-control" id="rfid-input" name="rfid_uid" required autocomplete="off" placeholder="Scan kartu atau masukkan UID"></div></div><div class="form-actions"><button class="button button-primary button-small" type="submit"><i class="fa-solid fa-id-card"></i> Simpan UID RFID</button></div></form></section>
<div class="section-row"><h2>Siswa dengan kartu terdaftar</h2><span class="badge success"><?= count($registered) ?> siswa</span></div><section class="table-card"><div class="table-wrap"><table><thead><tr><th>PEMILIH</th><th>KELAS</th><th>RFID</th></tr></thead><tbody><?php foreach ($registered as $voter): ?><tr><td><div class="person-cell"><span class="table-avatar"><i class="fa-regular fa-user"></i></span><b><?= e($voter['nama']) ?></b></div></td><td><?= e($voter['kelas']) ?></td><td><span class="badge success">Terdaftar</span></td></tr><?php endforeach; ?></tbody></table><?php if (!$registered): ?><div class="empty-state">Belum ada kartu RFID yang didaftarkan.</div><?php endif; ?></div></section>
<?php admin_footer(); ?>
