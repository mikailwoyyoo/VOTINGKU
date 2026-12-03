<?php
require_once __DIR__ . '/../koneksi.php';
require_voter();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode permintaan tidak diizinkan.');
}
verify_csrf();
$candidateId = filter_input(INPUT_POST, 'candidate_id', FILTER_VALIDATE_INT);
if (!$candidateId) {
    $_SESSION['vote_error'] = 'Kandidat tidak valid. Silakan pilih kembali.';
    redirect('kandidat.php');
}

$voterId = (int) $_SESSION['voter_id'];
try {
    $pdo->beginTransaction();
    $election = $pdo->query("SELECT status_pemilihan FROM settings ORDER BY id LIMIT 1 FOR UPDATE")->fetchColumn();
    if ($election !== 'dibuka') {
        throw new DomainException('Pemilihan sudah ditutup. Suara tidak dapat disimpan.');
    }

    $voterStatement = $pdo->prepare('SELECT status_memilih FROM voters WHERE id=? FOR UPDATE');
    $voterStatement->execute([$voterId]);
    $voter = $voterStatement->fetch();
    if (!$voter || (int) $voter['status_memilih'] === 1) {
        throw new DomainException('Akun ini sudah memilih atau tidak lagi terdaftar sebagai pemilih.');
    }

    $candidateStatement = $pdo->prepare('SELECT id FROM candidates WHERE id=?');
    $candidateStatement->execute([$candidateId]);
    if (!$candidateStatement->fetchColumn()) {
        throw new DomainException('Kandidat yang dipilih tidak ditemukan.');
    }

    $insert = $pdo->prepare('INSERT INTO votes (voter_id,candidate_id) VALUES (?,?)');
    $insert->execute([$voterId, $candidateId]);
    $update = $pdo->prepare('UPDATE voters SET status_memilih=1 WHERE id=? AND status_memilih=0');
    $update->execute([$voterId]);
    if ($update->rowCount() !== 1) {
        throw new DomainException('Suara tidak tersimpan karena akun sudah digunakan.');
    }
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($exception instanceof DomainException) {
        $_SESSION['vote_error'] = $exception->getMessage();
    } elseif ($exception instanceof PDOException && $exception->getCode() === '23000') {
        $_SESSION['vote_error'] = 'Suara sudah pernah tercatat untuk akun ini.';
    } else {
        error_log('Vote submission failed: ' . $exception->getMessage());
        $_SESSION['vote_error'] = 'Terjadi kesalahan saat menyimpan suara. Silakan coba kembali.';
    }
    redirect('kandidat.php');
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Suara Tersimpan | VOTINGKU</title><link rel="icon" type="image/svg+xml" href="../assets/img/votingku-icon.svg"><script src="../assets/js/theme.js"></script><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"></head><body class="auth-page"><main class="auth-card" style="text-align:center"><span class="modal-icon" style="width:64px;height:64px;color:#209963;background:#e9f8f0"><i class="fa-solid fa-check"></i></span><h1>Suara berhasil disimpan</h1><p class="muted">Terima kasih telah menggunakan hak pilih Anda. Sesi pemilih telah diakhiri.</p><a class="button button-primary full-width" href="../index.php">Kembali ke Beranda</a></main><script src="../assets/js/script.js"></script></body></html>
