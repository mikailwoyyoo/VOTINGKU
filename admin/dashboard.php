<?php
require_once __DIR__ . '/../koneksi.php';
require_admin();

$totalVoters = (int) $pdo->query('SELECT COUNT(*) FROM voters')->fetchColumn();
$voted = (int) $pdo->query('SELECT COUNT(*) FROM voters WHERE status_memilih = 1')->fetchColumn();
$candidateCount = (int) $pdo->query('SELECT COUNT(*) FROM candidates')->fetchColumn();
$totalVotes = (int) $pdo->query('SELECT COUNT(*) FROM votes')->fetchColumn();
$participation = $totalVoters ? round($voted * 100 / $totalVoters, 1) : 0;
$latest = $pdo->query('SELECT v.created_at, s.nama AS voter_name, c.nama AS candidate_name FROM votes v JOIN voters s ON s.id = v.voter_id JOIN candidates c ON c.id = v.candidate_id ORDER BY v.created_at DESC LIMIT 6')->fetchAll();
$chartLabels = ['Sudah memilih', 'Belum memilih'];
$chartData = [$voted, max(0, $totalVoters - $voted)];
admin_header('Dashboard', 'dashboard');
?>
<div class="stats-grid">
  <article class="stat-card"><div class="stat-top"><span class="stat-icon"><i class="fa-solid fa-users"></i></span><i class="fa-solid fa-ellipsis"></i></div><strong><?= $totalVoters ?></strong><span>Total Pemilih Terdaftar</span></article>
  <article class="stat-card"><div class="stat-top"><span class="stat-icon"><i class="fa-solid fa-user-check"></i></span><i class="fa-solid fa-ellipsis"></i></div><strong><?= $voted ?></strong><span>Sudah Memilih</span></article>
  <article class="stat-card"><div class="stat-top"><span class="stat-icon"><i class="fa-solid fa-hourglass-half"></i></span><i class="fa-solid fa-ellipsis"></i></div><strong><?= max(0, $totalVoters - $voted) ?></strong><span>Belum Memilih</span></article>
  <article class="stat-card"><div class="stat-top"><span class="stat-icon"><i class="fa-solid fa-chart-simple"></i></span><i class="fa-solid fa-ellipsis"></i></div><strong><?= $participation ?>%</strong><span>Partisipasi · <?= $candidateCount ?> kandidat · <?= $totalVotes ?> suara</span></article>
</div>
<div class="dashboard-grid">
  <section class="panel"><div class="panel-head"><h2>Partisipasi Pemilih</h2><small>Rekap terkini</small></div><div class="chart-wrap"><canvas id="participation-chart"></canvas></div></section>
  <section class="panel"><div class="panel-head"><h2>Aktivitas Terbaru</h2><small>Suara masuk</small></div><div class="activity-list">
    <?php if (!$latest): ?><div class="empty-state">Belum ada aktivitas pemilihan.</div><?php else: foreach ($latest as $activity): ?>
      <div class="activity-item"><span class="activity-icon"><i class="fa-solid fa-check"></i></span><span><b><?= e($activity['voter_name']) ?> memberikan suara</b><small>Kandidat: <?= e($activity['candidate_name']) ?></small></span><time><?= e(date('d/m H:i', strtotime($activity['created_at']))) ?></time></div>
    <?php endforeach; endif; ?>
  </div></section>
</div>
<div class="section-row"><h2>Ringkasan Pemilihan</h2><a class="button button-outline button-small" href="pengaturan.php"><i class="fa-solid fa-sliders"></i> Pengaturan</a></div>
<section class="panel"><div class="panel-head"><h2>Status pemilihan</h2><span class="status-pill <?= election_status($pdo) ?>"><?= election_status($pdo) === 'dibuka' ? 'Dibuka' : 'Ditutup' ?></span></div><p class="muted" style="margin:0">Pemilihan <?= election_status($pdo) === 'dibuka' ? 'sedang berlangsung. Pemilih dapat masuk dan memberikan suara.' : 'sedang ditutup. Hasil dapat dilihat pada menu Hasil Pemilihan.' ?></p></section>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script><script>
new Chart(document.getElementById('participation-chart'),{type:'doughnut',data:{labels:<?= json_encode($chartLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,datasets:[{data:<?= json_encode($chartData) ?>,backgroundColor:['#3563e9','#e9edf5'],borderWidth:0,hoverOffset:4}]},options:{responsive:true,maintainAspectRatio:false,cutout:'72%',plugins:{legend:{position:'bottom',labels:{usePointStyle:true,boxWidth:7,padding:18,font:{family:'Inter',size:11}}}}}});
</script>
<?php admin_footer(); ?>
