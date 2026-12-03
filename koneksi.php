<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

$dbHost = 'localhost';
$dbName = 'evoting_db';
$dbUser = 'root';
$dbPass = '';

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan MySQL aktif dan database evoting_db sudah diimpor.');
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba kembali.');
    }
}

function require_admin(): void
{
    if (empty($_SESSION['admin_id'])) {
        redirect('../login_admin.php');
    }
}

function require_voter(): void
{
    if (empty($_SESSION['voter_id'])) {
        redirect('../login_pemilih.php');
    }
}

function election_status(PDO $pdo): string
{
    $status = $pdo->query('SELECT status_pemilihan FROM settings ORDER BY id LIMIT 1')->fetchColumn();
    return $status === 'dibuka' ? 'dibuka' : 'ditutup';
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function show_flash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    echo '<div class="toast ' . e($flash['type']) . '">' . e($flash['message']) . '</div>';
}

function admin_header(string $title, string $active): void
{
    $items = [
        'dashboard' => ['Dashboard', 'dashboard.php', 'fa-chart-pie'],
        'kandidat' => ['Kandidat', 'kandidat.php', 'fa-user-group'],
        'pemilih' => ['Data Pemilih', 'pemilih.php', 'fa-address-card'],
        'rfid' => ['Pendaftaran RFID', 'daftar_rfid.php', 'fa-id-card'],
        'permohonan' => ['Permohonan Pemilih', 'pemilih.php?registrasi=1#registrasi', 'fa-user-clock'],
        'pengaturan' => ['Pengaturan', 'pengaturan.php', 'fa-sliders'],
        'hasil' => ['Hasil Pemilihan', 'hasil.php', 'fa-chart-column'],
    ];
    ?>
    <!doctype html>
    <html lang="id">
    <head>
      <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
      <title><?= e($title) ?> | VOTINGKU</title>
      <link rel="icon" type="image/svg+xml" href="../assets/img/votingku-icon.svg">
      <script src="../assets/js/theme.js"></script>
      <link rel="preconnect" href="https://fonts.googleapis.com">
      <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
      <link rel="stylesheet" href="../assets/css/style.css">
      <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    </head>
    <body class="admin-body">
      <aside class="sidebar">
        <a class="brand" href="dashboard.php"><span class="brand-icon"><i class="fa-solid fa-check-to-slot"></i></span><span>VOTINGKU<small>E-Voting Sekolah</small></span></a>
        <div class="side-label">MENU UTAMA</div>
        <nav><?php foreach ($items as $key => [$label, $url, $icon]): ?>
          <a class="<?= $active === $key ? 'active' : '' ?>" href="<?= e($url) ?>"><i class="fa-solid <?= e($icon) ?>"></i><?= e($label) ?></a>
        <?php endforeach; ?></nav>
        <div class="sidebar-bottom"><a href="../logout.php"><i class="fa-solid fa-arrow-right-from-bracket"></i>Keluar</a></div>
      </aside>
      <main class="admin-main">
        <header class="topbar"><div><button class="menu-toggle" type="button" aria-label="Buka menu"><i class="fa-solid fa-bars"></i></button><span class="crumb">Administrasi / <?= e($title) ?></span></div><div class="topbar-actions"><div class="admin-user"><span class="avatar">A</span><span>Administrator<small>Admin Sekolah</small></span></div></div></header>
        <section class="page-content"><div class="page-heading"><div><p class="eyebrow">PANEL ADMINISTRATOR</p><h1><?= e($title) ?></h1></div><span class="status-pill <?= election_status($GLOBALS['pdo']) ?>"><?= election_status($GLOBALS['pdo']) === 'dibuka' ? 'Pemilihan dibuka' : 'Pemilihan ditutup' ?></span></div>
        <?php show_flash(); ?>
    <?php
}

function admin_footer(): void
{
    ?>
        </section><footer class="footer">VOTINGKU <span>•</span> Sistem Pemilihan Digital</footer>
      </main><script src="../assets/js/script.js"></script>
    </body></html>
    <?php
}
