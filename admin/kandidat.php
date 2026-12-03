<?php
require_once __DIR__ . '/../koneksi.php';
require_admin();

$errors = [];
$editing = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM candidates WHERE id = ?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            if ((int) $pdo->query('SELECT COUNT(*) FROM candidates')->fetchColumn() <= 3) {
                flash('Minimal tiga kandidat harus tetap tersedia.', 'error');
            } else {
                try {
                    $stmt = $pdo->prepare('DELETE FROM candidates WHERE id = ?');
                    $stmt->execute([$id]);
                    flash('Kandidat berhasil dihapus.');
                } catch (PDOException $exception) {
                    flash('Kandidat tidak dapat dihapus karena sudah memiliki suara.', 'error');
                }
            }
        }
        redirect('kandidat.php');
    }

    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
    $nomor = filter_input(INPUT_POST, 'nomor_urut', FILTER_VALIDATE_INT);
    $nama = trim((string) ($_POST['nama'] ?? ''));
    $kelas = trim((string) ($_POST['kelas'] ?? ''));
    $visi = trim((string) ($_POST['visi'] ?? ''));
    $misi = trim((string) ($_POST['misi'] ?? ''));
    if (!$nomor || $nomor < 1) $errors[] = 'Nomor urut harus berupa angka lebih dari 0.';
    if ($nama === '' || mb_strlen($nama) > 100) $errors[] = 'Nama kandidat wajib diisi (maksimal 100 karakter).';
    if ($kelas === '' || mb_strlen($kelas) > 30) $errors[] = 'Kelas wajib diisi (maksimal 30 karakter).';
    if ($visi === '' || $misi === '') $errors[] = 'Visi dan misi wajib diisi.';

    $photoPath = (string) ($_POST['old_foto'] ?? '');
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK || $_FILES['foto']['size'] > 3 * 1024 * 1024) {
            $errors[] = 'Foto gagal diunggah atau ukurannya melebihi 3 MB.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['foto']['tmp_name']);
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($extensions[$mime]) || getimagesize($_FILES['foto']['tmp_name']) === false) {
                $errors[] = 'Foto harus berupa gambar JPG, PNG, atau WEBP yang valid.';
            } else {
                $folder = __DIR__ . '/../uploads/kandidat';
                if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
                    $errors[] = 'Folder unggahan tidak dapat dibuat.';
                } else {
                    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
                    if (move_uploaded_file($_FILES['foto']['tmp_name'], $folder . '/' . $filename)) {
                        $photoPath = 'uploads/kandidat/' . $filename;
                    } else {
                        $errors[] = 'Foto tidak berhasil disimpan.';
                    }
                }
            }
        }
    }

    if (!$errors) {
        try {
            if ($id) {
                $stmt = $pdo->prepare('UPDATE candidates SET nomor_urut=?, nama=?, kelas=?, foto=?, visi=?, misi=? WHERE id=?');
                $stmt->execute([$nomor, $nama, $kelas, $photoPath, $visi, $misi, $id]);
                flash('Data kandidat berhasil diperbarui.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO candidates (nomor_urut, nama, kelas, foto, visi, misi) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$nomor, $nama, $kelas, $photoPath, $visi, $misi]);
                flash('Kandidat berhasil ditambahkan.');
            }
            redirect('kandidat.php');
        } catch (PDOException $exception) {
            $errors[] = $exception->getCode() === '23000' ? 'Nomor urut tersebut sudah digunakan.' : 'Kandidat gagal disimpan. Periksa kembali data.';
        }
    }
}

$candidates = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM votes v WHERE v.candidate_id=c.id) AS jumlah_suara FROM candidates c ORDER BY c.nomor_urut')->fetchAll();
admin_header('Manajemen Kandidat', 'kandidat');
?>
<?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
<section class="form-card"><h2><?= $editing ? 'Edit Kandidat' : 'Tambah Kandidat' ?></h2>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= e((string) ($editing['id'] ?? '')) ?>"><input type="hidden" name="old_foto" value="<?= e((string) ($editing['foto'] ?? '')) ?>">
<div class="form-grid"><div class="form-group"><label>Nomor Urut</label><input class="form-control" type="number" min="1" name="nomor_urut" required value="<?= e((string) ($_POST['nomor_urut'] ?? $editing['nomor_urut'] ?? '')) ?>"></div><div class="form-group"><label>Nama Kandidat</label><input class="form-control" name="nama" maxlength="100" required value="<?= e((string) ($_POST['nama'] ?? $editing['nama'] ?? '')) ?>"></div><div class="form-group"><label>Kelas</label><input class="form-control" name="kelas" maxlength="30" required value="<?= e((string) ($_POST['kelas'] ?? $editing['kelas'] ?? '')) ?>"></div><div class="form-group"><label>Foto (JPG, PNG, WEBP · maks. 3 MB)</label><input class="form-control" style="padding:9px" type="file" name="foto" accept="image/jpeg,image/png,image/webp"></div><div class="form-group"><label>Visi</label><textarea class="form-control textarea" name="visi" required><?= e((string) ($_POST['visi'] ?? $editing['visi'] ?? '')) ?></textarea></div><div class="form-group"><label>Misi</label><textarea class="form-control textarea" name="misi" required><?= e((string) ($_POST['misi'] ?? $editing['misi'] ?? '')) ?></textarea></div></div>
<div class="form-actions"><button class="button button-primary button-small" type="submit"><i class="fa-solid fa-floppy-disk"></i> <?= $editing ? 'Simpan Perubahan' : 'Tambah Kandidat' ?></button><?php if ($editing): ?><a href="kandidat.php" class="button button-outline button-small">Batal</a><?php endif; ?></div></form></section>
<div class="table-tools"><input class="search-input" data-table-search="#candidates-table" placeholder="Cari kandidat..."><span class="muted" style="margin:0">Total <?= count($candidates) ?> kandidat</span></div>
<section class="table-card"><div class="table-wrap"><table id="candidates-table"><thead><tr><th>NO.</th><th>KANDIDAT</th><th>KELAS</th><th>JUMLAH SUARA</th><th>AKSI</th></tr></thead><tbody><?php foreach ($candidates as $candidate): ?><tr><td><span class="badge"><?= (int) $candidate['nomor_urut'] ?></span></td><td><div class="person-cell"><?php if ($candidate['foto']): ?><img class="table-avatar" src="../<?= e($candidate['foto']) ?>" alt=""><?php else: ?><span class="table-avatar"><?= (int) $candidate['nomor_urut'] ?></span><?php endif; ?><span><b><?= e($candidate['nama']) ?></b><small><?= e(mb_strimwidth($candidate['visi'], 0, 60, '…')) ?></small></span></div></td><td><?= e($candidate['kelas']) ?></td><td><?= (int) $candidate['jumlah_suara'] ?></td><td><div class="actions"><a class="icon-btn" title="Edit" href="kandidat.php?edit=<?= (int) $candidate['id'] ?>"><i class="fa-solid fa-pen"></i></a><form method="post" onsubmit="return confirm('Hapus kandidat ini?')" style="display:inline"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $candidate['id'] ?>"><button class="icon-btn danger" title="Hapus" type="submit"><i class="fa-solid fa-trash"></i></button></form></div></td></tr><?php endforeach; ?></tbody></table><?php if (!$candidates): ?><div class="empty-state">Belum ada data kandidat.</div><?php endif; ?></div></section>
<?php admin_footer(); ?>
