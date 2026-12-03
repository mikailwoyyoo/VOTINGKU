<?php
require_once __DIR__ . '/../koneksi.php';
require_admin();
if (election_status($pdo) !== 'ditutup') {
    admin_header('Hasil Pemilihan', 'hasil');
    echo '<div class="alert error">Hasil belum tersedia. Tutup pemilihan terlebih dahulu untuk melihat rekapitulasi.</div>';
    admin_footer();
    exit;
}
$results = $pdo->query('SELECT c.id,c.nomor_urut,c.nama,c.kelas,c.foto,COUNT(v.id) AS jumlah_suara FROM candidates c LEFT JOIN votes v ON v.candidate_id=c.id GROUP BY c.id,c.nomor_urut,c.nama,c.kelas,c.foto ORDER BY jumlah_suara DESC,c.nomor_urut')->fetchAll();
$totalVotes = (int) $pdo->query('SELECT COUNT(*) FROM votes')->fetchColumn();
$maxVotes = $results ? (int) $results[0]['jumlah_suara'] : 0;
$leaders = array_values(array_filter($results, static fn($candidate) => (int) $candidate['jumlah_suara'] === $maxVotes));
$isTie = count($leaders) > 1;
$labels = array_map(static fn($candidate) => $candidate['nomor_urut'] . '. ' . $candidate['nama'], $results);
$data = array_map(static fn($candidate) => (int) $candidate['jumlah_suara'], $results);
admin_header('Hasil Pemilihan', 'hasil');
?>
<div class="result-summary"><article class="stat-card"><strong><?= $totalVotes ?></strong><span>Total suara masuk</span></article><article class="stat-card"><strong><?= $results ? count($results) : 0 ?></strong><span>Kandidat</span></article><article class="stat-card"><strong><?= $isTie ? 'Hasil seri' : e($leaders[0]['nama'] ?? 'Belum ada suara') ?></strong><span><?= $isTie ? 'Suara terbanyak sama' : 'Peraih suara terbanyak' ?></span></article></div>
<?php if ($isTie): ?><div class="alert success">Hasil seri dengan <?= $maxVotes ?> suara: <?= e(implode(', ', array_column($leaders, 'nama'))) ?>.</div><?php endif; ?>
<div class="candidate-results"><?php foreach ($results as $candidate): $percentage = $totalVotes > 0 ? round((int) $candidate['jumlah_suara'] * 100 / $totalVotes, 1) : 0; ?><article class="result-card"><?php if ($candidate['foto']): ?><img src="../<?= e($candidate['foto']) ?>" alt="Foto <?= e($candidate['nama']) ?>"><?php else: ?><div class="table-avatar"><?= (int) $candidate['nomor_urut'] ?></div><?php endif; ?><h3><?= e($candidate['nama']) ?></h3><small>Nomor urut <?= (int) $candidate['nomor_urut'] ?> · <?= e($candidate['kelas']) ?></small><div class="result-number"><?= (int) $candidate['jumlah_suara'] ?> <small>suara</small></div><div class="progress"><span style="width:<?= $percentage ?>%"></span></div><small><?= $percentage ?>% dari total suara</small></article><?php endforeach; ?></div>
<section class="panel"><div class="panel-head"><h2>Grafik Hasil Pemilihan</h2><small><?= $totalVotes ?> total suara</small></div><div class="chart-wrap"><canvas id="results-chart"></canvas></div></section>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script><script>
new Chart(document.getElementById('results-chart'),{type:'bar',data:{labels:<?= json_encode($labels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,datasets:[{label:'Jumlah suara',data:<?= json_encode($data) ?>,backgroundColor:'#3563e9',borderRadius:7,maxBarThickness:55}]},options:{responsive:true,maintainAspectRatio:false,scales:{y:{beginAtZero:true,ticks:{precision:0},grid:{color:'#edf0f5'}},x:{grid:{display:false}}},plugins:{legend:{display:false}}}});
</script>
<?php admin_footer(); ?>
