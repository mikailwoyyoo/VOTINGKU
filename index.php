<?php
require_once __DIR__ . '/koneksi.php';
$candidates = $pdo->query('SELECT nomor_urut,nama,kelas,foto FROM candidates ORDER BY nomor_urut')->fetchAll();
$voterCount = (int) $pdo->query('SELECT COUNT(*) FROM voters')->fetchColumn();
$status = election_status($pdo);
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f6f8fc">
  <title>VOTINGKU | Pemilihan Digital Sekolah</title>
  <link rel="icon" type="image/svg+xml" href="assets/img/votingku-icon.svg">
  <script src="assets/js/theme.js"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="landing welcome-page">
  <header class="welcome-nav">
    <a class="brand dark-brand" href="index.php" aria-label="VOTINGKU Beranda">
      <span class="brand-icon"><i class="fa-solid fa-check-to-slot"></i></span>
      <span>VOTINGKU<small>E-Voting Sekolah</small></span>
    </a>
    <nav class="welcome-nav-links" aria-label="Navigasi utama">
      <a href="#kandidat">Kandidat</a>
      <a href="#hasil">Hasil Pemilihan</a>
      <a class="button button-outline welcome-admin-link" href="login_admin.php"><i class="fa-solid fa-lock"></i> Masuk Admin</a>
    </nav>
  </header>

  <main>
    <section class="welcome-hero">
      <div class="welcome-hero-copy">
        <span class="welcome-kicker"><i class="fa-solid fa-shield-halved"></i> PEMILIHAN SEKOLAH YANG AMAN &amp; TRANSPARAN</span>
        <h1>Pilihanmu,<br><span>masa depan</span> sekolahmu.</h1>
        <p>Gunakan hak pilih dengan mudah dan bertanggung jawab. Setiap siswa memiliki satu suara yang tercatat dengan aman.</p>
        <div class="welcome-actions">
          <a class="button button-primary button-large" href="login_pemilih.php">Masuk untuk memilih <i class="fa-solid fa-arrow-right"></i></a>
          <a class="welcome-text-link" href="#cara-memilih">Cara memilih <i class="fa-solid fa-arrow-down"></i></a>
        </div>
        <div class="welcome-assurances">
          <span><i class="fa-solid fa-circle-check"></i> Satu siswa, satu suara</span>
          <span><i class="fa-solid fa-lock"></i> Suara tersimpan aman</span>
        </div>
      </div>

      <div class="welcome-ballot" id="kandidat">
        <div class="welcome-ballot-head">
          <div>
            <p class="eyebrow">PEMILIHAN SEKOLAH</p>
            <h2>Kandidat pilihan</h2>
          </div>
          <span class="welcome-election-status <?= $status === 'dibuka' ? 'is-open' : 'is-closed' ?>">
            <i class="fa-solid <?= $status === 'dibuka' ? 'fa-circle-dot' : 'fa-lock' ?>"></i>
            <?= $status === 'dibuka' ? 'Sedang berlangsung' : 'Ditutup' ?>
          </span>
        </div>
        <?php if ($candidates): ?>
          <div class="welcome-candidate-list">
            <?php foreach (array_slice($candidates, 0, 4) as $candidate): ?>
              <article class="welcome-candidate">
                <?php if (!empty($candidate['foto'])): ?>
                  <img src="<?= e($candidate['foto']) ?>" alt="Foto <?= e($candidate['nama']) ?>" loading="lazy">
                <?php else: ?>
                  <span class="welcome-candidate-placeholder"><i class="fa-regular fa-user"></i></span>
                <?php endif; ?>
                <span class="welcome-candidate-number"><?= sprintf('%02d', (int) $candidate['nomor_urut']) ?></span>
                <span class="welcome-candidate-info"><b><?= e($candidate['nama']) ?></b><small><?= e($candidate['kelas']) ?></small></span>
                <i class="fa-regular fa-circle welcome-candidate-check" aria-hidden="true"></i>
              </article>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="welcome-empty-candidates"><i class="fa-regular fa-folder-open"></i><span>Kandidat belum ditambahkan.</span></div>
        <?php endif; ?>
        <div class="welcome-ballot-foot">
          <span class="welcome-ballot-foot-icon"><i class="fa-solid fa-fingerprint"></i></span>
          <span><b>Hak pilih Anda terlindungi</b><small><?= $voterCount ?> pemilih terdaftar dalam pemilihan ini</small></span>
          <i class="fa-solid fa-shield-check" aria-hidden="true"></i>
        </div>
      </div>
    </section>

    <section class="welcome-quick-facts" aria-label="Informasi pemilihan">
      <div><span class="welcome-fact-icon"><i class="fa-solid fa-users"></i></span><span><b><?= count($candidates) ?></b><small>Kandidat</small></span></div>
      <div><span class="welcome-fact-icon"><i class="fa-solid fa-user-check"></i></span><span><b><?= $voterCount ?></b><small>Pemilih terdaftar</small></span></div>
      <div><span class="welcome-fact-icon"><i class="fa-solid fa-shield-halved"></i></span><span><b>Satu suara</b><small>Untuk setiap siswa</small></span></div>
      <div><span class="welcome-fact-icon"><i class="fa-solid fa-chart-line"></i></span><span><b>Terbuka</b><small>Hasil diumumkan setelah ditutup</small></span></div>
    </section>

    <section class="public-results welcome-results" id="public-results">
      <div class="public-results-head welcome-results-head">
        <div>
          <p class="eyebrow">REKAPITULASI PEMILIHAN</p>
          <h2 id="hasil">Hasil suara kandidat</h2>
          <p>Hasil diperbarui otomatis setiap 5 detik setelah pemilihan ditutup.</p>
        </div>
        <span class="public-results-state" id="results-live-state" aria-live="polite"><i class="fa-solid fa-lock"></i> Memeriksa status</span>
      </div>
      <div class="public-results-lock welcome-results-lock" id="results-locked">
        <span class="welcome-lock-icon"><i class="fa-solid fa-lock"></i></span>
        <span><b>Hasil sementara dirahasiakan</b><small>Jumlah suara akan ditampilkan setelah pemilihan ditutup agar proses pemilihan tetap adil.</small></span>
      </div>
      <div class="public-results-content welcome-results-content" id="results-content" hidden>
        <div class="public-results-list" id="public-results-list"></div>
        <div class="public-results-chart">
          <div class="welcome-chart-heading"><b>Perbandingan suara</b><small>Jumlah suara per kandidat</small></div>
          <div class="chart-wrap"><canvas id="public-results-chart"></canvas></div>
        </div>
      </div>
    </section>

    <section class="welcome-how" id="cara-memilih">
      <div class="welcome-section-heading">
        <p class="eyebrow">MUDAH DAN AMAN</p>
        <h2>Memilih hanya perlu beberapa langkah</h2>
        <p>Proses yang sederhana membantu semua siswa menggunakan hak pilihnya.</p>
      </div>
      <div class="welcome-how-grid">
        <article><span>01</span><i class="fa-solid fa-id-card"></i><h3>Masuk dengan aman</h3><p>Gunakan token pemilih atau kartu RFID yang telah didaftarkan panitia.</p></article>
        <article><span>02</span><i class="fa-solid fa-user-group"></i><h3>Kenali kandidat</h3><p>Lihat foto, visi, dan misi kandidat sebelum menentukan pilihan.</p></article>
        <article><span>03</span><i class="fa-solid fa-check-to-slot"></i><h3>Kirim satu suara</h3><p>Konfirmasi pilihanmu. Suara tercatat satu kali dan tidak dapat diubah.</p></article>
      </div>
    </section>
  </main>

  <footer class="welcome-footer">
    <a class="brand dark-brand" href="index.php"><span class="brand-icon"><i class="fa-solid fa-check-to-slot"></i></span><span>VOTINGKU<small>E-Voting Sekolah</small></span></a>
    <span>© <?= date('Y') ?> VOTINGKU <i class="fa-solid fa-circle"></i> Pemilihan yang jujur dimulai dari suaramu.</span>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
  <script>
    window.eVotingPublicResults = { available: false };
    window.votingkuCandidatePhotos = <?= json_encode(array_column($candidates, 'foto', 'nomor_urut'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
  </script>
  <script src="assets/js/script.js"></script>
</body>
</html>
