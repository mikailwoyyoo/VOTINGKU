<?php
require_once __DIR__ . '/../koneksi.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['available' => false, 'message' => 'Metode permintaan tidak diizinkan.']);
    exit;
}

$status = election_status($pdo);
if ($status !== 'ditutup') {
    echo json_encode(['available' => false, 'status' => $status]);
    exit;
}

$results = $pdo->query('SELECT c.nomor_urut,c.nama,c.kelas,COUNT(v.id) AS jumlah_suara FROM candidates c LEFT JOIN votes v ON v.candidate_id=c.id GROUP BY c.id,c.nomor_urut,c.nama,c.kelas ORDER BY jumlah_suara DESC,c.nomor_urut')->fetchAll();
$totalVotes = (int) $pdo->query('SELECT COUNT(*) FROM votes')->fetchColumn();
$currentStatus = election_status($pdo);
if ($currentStatus !== 'ditutup') {
    echo json_encode(['available' => false, 'status' => $currentStatus]);
    exit;
}
foreach ($results as &$candidate) {
    $candidate['nomor_urut'] = (int) $candidate['nomor_urut'];
    $candidate['jumlah_suara'] = (int) $candidate['jumlah_suara'];
    $candidate['persentase'] = $totalVotes ? round($candidate['jumlah_suara'] * 100 / $totalVotes, 1) : 0;
}
unset($candidate);

$topVotes = $results ? $results[0]['jumlah_suara'] : 0;
$leaders = array_values(array_filter($results, static fn($candidate) => $candidate['jumlah_suara'] === $topVotes));

echo json_encode([
    'available' => true,
    'status' => $status,
    'total_votes' => $totalVotes,
    'is_tie' => count($leaders) > 1,
    'leaders' => array_column($leaders, 'nama'),
    'results' => $results,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
