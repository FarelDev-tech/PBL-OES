<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/LeaderboardModel.php';

// Rekap untuk LPJ / kelayakan sertifikat: hanya Admin & Super Admin.
requireRole(['admin', 'super_admin']);

$model = new LeaderboardModel($pdo);

$idProker = isset($_GET['proker_id']) && ctype_digit((string) $_GET['proker_id']) && (int) $_GET['proker_id'] > 0
    ? (int) $_GET['proker_id'] : null;
$proker = $idProker ? $model->findProker($idProker) : null;
if ($idProker && !$proker) {
    $idProker = null;
}

$rows = $model->getPeringkat($idProker);

$slug = $proker ? preg_replace('/[^a-z0-9]+/', '-', strtolower($proker['nama_proker'])) : 'semua-proker';
$slug = trim($slug, '-') ?: 'proker';
$namaFile = 'rekap-leaderboard-' . $slug . '-' . date('Ymd-His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $namaFile . '"');
header('Cache-Control: no-store');

// Cegah formula injection di Excel (nama/NIM diisi pengguna).
$aman = function ($v) {
    $v = (string) $v;
    return ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v;
};

echo "\xEF\xBB\xBF";          // BOM agar Excel membaca UTF-8
echo "sep=;\r\n";             // paksa pemisah ';' di semua locale Excel
$out = fopen('php://output', 'w');
fputcsv($out, ['Rekap Leaderboard Keaktifan OES'], ';');
fputcsv($out, ['Cakupan', $proker ? $proker['nama_proker'] : 'Semua Proker'], ';');
fputcsv($out, ['Tanggal Ekspor', date('d-m-Y H:i') . ' WIB'], ';');
fputcsv($out, [], ';');
fputcsv($out, ['Peringkat', 'NIM', 'Nama', 'Jumlah Presensi Disetujui', 'Poin Presensi', 'Jumlah Jobdesk Disetujui', 'Poin Jobdesk', 'Poin Lainnya', 'Total Poin'], ';');
foreach ($rows as $r) {
    fputcsv($out, [
        $r['peringkat'],
        $aman($r['nim']),
        $aman($r['nama']),
        $r['kali_presensi'],
        $r['poin_presensi'],
        $r['kali_jobdesk'],
        $r['poin_jobdesk'],
        $r['poin_lainnya'],
        $r['total_poin'],
    ], ';');
}
fclose($out);
exit;
