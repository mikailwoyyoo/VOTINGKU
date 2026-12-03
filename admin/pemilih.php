<?php
require_once __DIR__ . '/../koneksi.php';
require_admin();
$errors = [];
$editing = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM voters WHERE id=?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch() ?: null;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'registration') {
        $requestId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $decision = (string) ($_POST['decision'] ?? '');
        if (!$requestId || !in_array($decision, ['approve', 'reject'], true)) {
            flash('Permintaan pendaftaran tidak valid.', 'error');
            redirect('pemilih.php?registrasi=1#registrasi');
        }

        try {
            $pdo->beginTransaction();
            $requestStatement = $pdo->prepare('SELECT id,nama,kelas,status FROM voter_registration_requests WHERE id=? FOR UPDATE');
            $requestStatement->execute([$requestId]);
            $request = $requestStatement->fetch();
            if (!$request || $request['status'] !== 'menunggu') {
                throw new DomainException('Permintaan ini sudah diproses atau tidak ditemukan.');
            }

            if ($decision === 'reject') {
                $update = $pdo->prepare("UPDATE voter_registration_requests SET status='ditolak',handled_at=NOW() WHERE id=?");
                $update->execute([$requestId]);
                $pdo->commit();
                flash('Permintaan pendaftaran ditolak.');
                redirect('pemilih.php?registrasi=1#registrasi');
            }

            $duplicate = $pdo->prepare('SELECT id FROM voters WHERE nama=? AND kelas=? LIMIT 1');
            $duplicate->execute([$request['nama'], $request['kelas']]);
            if ($duplicate->fetchColumn()) {
                throw new DomainException('Siswa dengan nama dan kelas tersebut sudah terdaftar sebagai pemilih.');
            }

            $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
            $token = '';
            for ($attempt = 0; $attempt < 100; $attempt++) {
                $candidateToken = sprintf('EV%03d%s', random_int(0, 999), $alphabet[random_int(0, strlen($alphabet) - 1)]);
                $tokenCheck = $pdo->prepare('SELECT id FROM voters WHERE token=? LIMIT 1');
                $tokenCheck->execute([$candidateToken]);
                if (!$tokenCheck->fetchColumn()) {
                    $token = $candidateToken;
                    break;
                }
            }
            if ($token === '') {
                throw new RuntimeException('Tidak dapat membuat token unik setelah beberapa percobaan.');
            }

            $insert = $pdo->prepare('INSERT INTO voters (nama,kelas,token) VALUES (?,?,?)');
            $insert->execute([$request['nama'], $request['kelas'], $token]);
            $voterId = (int) $pdo->lastInsertId();
            $update = $pdo->prepare("UPDATE voter_registration_requests SET status='disetujui',voter_id=?,handled_at=NOW() WHERE id=?");
            $update->execute([$voterId, $requestId]);
            $pdo->commit();
            flash('Pendaftaran disetujui. Token pemilih: ' . $token);
            redirect('pemilih.php?registrasi=1#registrasi');
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash($exception->getMessage(), 'error');
            redirect('pemilih.php?registrasi=1#registrasi');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Voter registration approval failed: ' . $exception->getMessage());
            flash('Permintaan pendaftaran gagal diproses. Silakan coba kembali.', 'error');
            redirect('pemilih.php?registrasi=1#registrasi');
        }
    }
    if ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            try {
                $stmt = $pdo->prepare('DELETE FROM voters WHERE id=?');
                $stmt->execute([$id]);
                flash('Data pemilih berhasil dihapus.');
            } catch (PDOException $exception) {
                flash('Pemilih yang sudah memberikan suara tidak dapat dihapus.', 'error');
            }
        }
        redirect('pemilih.php');
    }
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
    $nama = trim((string) ($_POST['nama'] ?? ''));
    $kelas = trim((string) ($_POST['kelas'] ?? ''));
    $token = strtoupper(trim((string) ($_POST['token'] ?? '')));
    $uid = strtoupper(trim((string) ($_POST['rfid_uid'] ?? '')));
    if ($nama === '' || mb_strlen($nama) > 100) $errors[] = 'Nama wajib diisi (maksimal 100 karakter).';
    if ($kelas === '' || mb_strlen($kelas) > 30) $errors[] = 'Kelas wajib diisi (maksimal 30 karakter).';
    if (!preg_match('/^[A-Z0-9-]{4,50}$/', $token)) $errors[] = 'Token hanya boleh berisi huruf, angka, dan tanda hubung (4–50 karakter).';
    if ($uid !== '' && !preg_match('/^[A-Z0-9:-]{3,100}$/', $uid)) $errors[] = 'Format UID RFID tidak valid.';
    if (!$errors) {
        try {
            if ($id) {
                $stmt = $pdo->prepare('UPDATE voters SET nama=?, kelas=?, token=?, rfid_uid=? WHERE id=?');
                $stmt->execute([$nama, $kelas, $token, $uid === '' ? null : $uid, $id]);
                flash('Data pemilih berhasil diperbarui.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO voters (nama, kelas, token, rfid_uid) VALUES (?, ?, ?, ?)');
                $stmt->execute([$nama, $kelas, $token, $uid === '' ? null : $uid]);
                flash('Pemilih berhasil ditambahkan.');
            }
            redirect('pemilih.php');
        } catch (PDOException $exception) {
            $errors[] = $exception->getCode() === '23000' ? 'Token atau UID RFID sudah digunakan.' : 'Data pemilih gagal disimpan.';
        }
    }
}
$voters = $pdo->query('SELECT id,nama,kelas,token,rfid_uid,status_memilih FROM voters ORDER BY nama')->fetchAll();
$registrationRequests = $pdo->query("SELECT id,nama,kelas,created_at FROM voter_registration_requests WHERE status='menunggu' ORDER BY created_at ASC")->fetchAll();
$registrationView = isset($_GET['registrasi']);
admin_header('Manajemen Pemilih', $registrationView ? 'permohonan' : 'pemilih');
?>
<?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
<section class="form-card registration-requests" id="registrasi"><div class="registration-requests-head"><div><h2>Permohonan Pendaftaran</h2><p class="muted">Setujui permohonan siswa yang sah. Token hanya diberikan setelah disetujui admin.</p></div><span class="badge <?= $registrationRequests ? 'warning' : 'success' ?>"><?= count($registrationRequests) ?> menunggu</span></div>
<?php if ($registrationRequests): ?><div class="table-wrap"><table class="registration-table"><thead><tr><th>NAMA SISWA</th><th>KELAS</th><th>WAKTU DAFTAR</th><th>AKSI</th></tr></thead><tbody><?php foreach ($registrationRequests as $request): ?><tr><td><b><?= e($request['nama']) ?></b></td><td><?= e($request['kelas']) ?></td><td><?= e(date('d/m/Y H:i', strtotime($request['created_at']))) ?></td><td><div class="actions"><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="registration"><input type="hidden" name="decision" value="approve"><input type="hidden" name="id" value="<?= (int) $request['id'] ?>"><button class="button button-primary button-small" type="submit" data-confirm-message="Setujui pendaftaran <?= e($request['nama']) ?>? Token akan dibuat."><i class="fa-solid fa-check"></i> Setujui</button></form><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="registration"><input type="hidden" name="decision" value="reject"><input type="hidden" name="id" value="<?= (int) $request['id'] ?>"><button class="icon-btn danger" type="submit" title="Tolak permohonan" aria-label="Tolak permohonan" data-confirm-message="Tolak permohonan pendaftaran ini?"><i class="fa-solid fa-xmark"></i></button></form></div></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="empty-state">Tidak ada permohonan yang menunggu persetujuan.</div><?php endif; ?></section>
<section class="form-card"><h2><?= $editing ? 'Edit Data Pemilih' : 'Tambah Pemilih' ?></h2><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= e((string) ($editing['id'] ?? '')) ?>">
<div class="form-grid"><div class="form-group"><label>Nama Siswa</label><input class="form-control" name="nama" maxlength="100" required value="<?= e((string) ($_POST['nama'] ?? $editing['nama'] ?? '')) ?>"></div><div class="form-group"><label>Kelas</label><input class="form-control" name="kelas" maxlength="30" required value="<?= e((string) ($_POST['kelas'] ?? $editing['kelas'] ?? '')) ?>"></div><div class="form-group"><label>Token Unik</label><div style="display:flex;gap:8px"><input class="form-control" id="voter-token" name="token" required value="<?= e((string) ($_POST['token'] ?? $editing['token'] ?? '')) ?>"><button class="button button-outline button-small" type="button" id="generate-voter-token" title="Buat token otomatis"><i class="fa-solid fa-wand-magic-sparkles"></i></button></div><small class="help-text">Token harus unik. Generator memakai format EV + nomor + huruf.</small></div><div class="form-group"><label>UID RFID (opsional)</label><input class="form-control" name="rfid_uid" maxlength="100" value="<?= e((string) ($_POST['rfid_uid'] ?? $editing['rfid_uid'] ?? '')) ?>"><small class="help-text">Dapat dikosongkan jika memakai token.</small></div></div>
<div class="form-actions"><button class="button button-primary button-small" type="submit"><i class="fa-solid fa-floppy-disk"></i> <?= $editing ? 'Simpan Perubahan' : 'Tambah Pemilih' ?></button><?php if ($editing): ?><a href="pemilih.php" class="button button-outline button-small">Batal</a><?php endif; ?><a class="button button-outline button-small" href="buat_token.php"><i class="fa-solid fa-ticket"></i> Generator Token Massal</a></div></form></section>
<div class="table-tools"><input class="search-input" data-table-search="#voters-table" placeholder="Cari nama, kelas, token..."><span class="muted" style="margin:0">Total <?= count($voters) ?> pemilih</span></div><section class="table-card"><div class="table-wrap"><table id="voters-table"><thead><tr><th>PEMILIH</th><th>KELAS</th><th>TOKEN</th><th>RFID</th><th>STATUS</th><th>AKSI</th></tr></thead><tbody><?php foreach ($voters as $voter): ?><tr><td><div class="person-cell"><span class="table-avatar"><?= e(mb_strtoupper(mb_substr($voter['nama'], 0, 1))) ?></span><b><?= e($voter['nama']) ?></b></div></td><td><?= e($voter['kelas']) ?></td><td><span class="badge"><?= e($voter['token']) ?></span></td><td><?= $voter['rfid_uid'] ? 'Terdaftar' : '<span class="help-text">Belum terdaftar</span>' ?></td><td><span class="badge <?= $voter['status_memilih'] ? 'success' : 'warning' ?>"><?= $voter['status_memilih'] ? 'Sudah Memilih' : 'Belum Memilih' ?></span></td><td><div class="actions"><a class="icon-btn" title="Edit" href="pemilih.php?edit=<?= (int) $voter['id'] ?>"><i class="fa-solid fa-pen"></i></a><form method="post" onsubmit="return confirm('Hapus data pemilih ini?')" style="display:inline"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $voter['id'] ?>"><button class="icon-btn danger" type="submit" title="Hapus"><i class="fa-solid fa-trash"></i></button></form></div></td></tr><?php endforeach; ?></tbody></table><?php if (!$voters): ?><div class="empty-state">Belum ada pemilih terdaftar.</div><?php endif; ?></div></section>
<?php admin_footer(); ?>
