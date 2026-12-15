<?php
require_once __DIR__ . '/../includes/functions.php';
require_login('pasien');
$u = user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $st = q("UPDATE kunjungan SET status = 'Batal' WHERE id = ? AND pasien_id = ? AND status = 'Menunggu'", 'ii', [(int)($_POST['id'] ?? 0), $u['id']]);
    flash($st->affected_rows ? 'success' : 'warning', $st->affected_rows ? 'Kunjungan berhasil dibatalkan.' : 'Kunjungan tidak dapat dibatalkan.');
    redirect('pasien/riwayat.php');
}

$q = trim((string)($_GET['q'] ?? ''));
$allowedStatus = ['Menunggu', 'Selesai', 'Batal'];
$statusRaw = trim((string)($_GET['status'] ?? ''));
$status = in_array($statusRaw, $allowedStatus, true) ? $statusRaw : '';
$isFiltered = ($q !== '' || $status !== '');

$where = ['k.pasien_id = ?'];
$types = 'i';
$params = [$u['id']];

if ($status !== '') {
    $where[] = 'k.status = ?';
    $types .= 's';
    $params[] = $status;
}

if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = "(d.nama LIKE ? OR d.spesialisasi LIKE ? OR k.keluhan LIKE ? OR IFNULL(k.diagnosa, '') LIKE ? OR IFNULL(k.resep_obat, '') LIKE ?)";
    $types .= 'sssss';
    array_push($params, $like, $like, $like, $like, $like);
}

$data = all(
    "SELECT k.*, d.nama dokter, d.spesialisasi, j.hari, j.jam_mulai, j.jam_selesai
     FROM kunjungan k
     JOIN users d ON d.id = k.dokter_id
     JOIN jadwal_praktik j ON j.id = k.jadwal_id
     WHERE " . implode(' AND ', $where) . "
     ORDER BY k.tanggal_kunjungan DESC, k.id DESC",
    $types,
    $params
);

$pageTitle = 'Riwayat Kunjungan';
$active = 'riwayat';
include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3">Riwayat Kunjungan Saya</h4>
<form class="row g-2 mb-3" method="get">
    <div class="col-sm-6 col-md-5">
        <input type="search" name="q" class="form-control" placeholder="Cari dokter, keluhan, atau diagnosa..." value="<?= e($q) ?>">
    </div>
    <div class="col-sm-4 col-md-3">
        <select name="status" class="form-select" data-autosubmit>
            <option value="">Semua Status</option>
            <?php foreach ($allowedStatus as $s): ?>
                <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Cari</button>
    </div>
    <?php if ($isFiltered): ?>
        <div class="col-auto">
            <a href="<?= url('pasien/riwayat.php') ?>" class="btn btn-outline-secondary">Reset</a>
        </div>
    <?php endif; ?>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>#</th><th>Tanggal</th><th>Dokter</th><th>Keluhan</th><th>Diagnosa</th><th>Resep Obat</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($data as $i => $d): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td class="text-nowrap"><?= tgl($d['tanggal_kunjungan']) ?><br><small class="text-muted"><?= e($d['hari']) ?> <?= jam($d['jam_mulai']) ?>-<?= jam($d['jam_selesai']) ?></small></td>
        <td><?= e($d['dokter']) ?><br><small class="text-muted"><?= e($d['spesialisasi']) ?></small></td>
        <td class="text-pre"><?= e($d['keluhan']) ?></td>
        <td class="text-pre"><?= $d['diagnosa'] ? e($d['diagnosa']) : '<span class="text-muted">-</span>' ?></td>
        <td class="text-pre"><?= $d['resep_obat'] ? e($d['resep_obat']) : '<span class="text-muted">-</span>' ?></td>
        <td><?= badge($d['status']) ?></td>
        <td class="text-end">
            <?php if ($d['status'] === 'Menunggu'): ?>
            <form method="post" data-confirm="Batalkan kunjungan ini?">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= $d['id'] ?>">
                <button class="btn btn-sm btn-outline-danger">Batalkan</button>
            </form>
            <?php elseif ($d['status'] === 'Selesai'): ?>
            <a href="<?= url('pasien/cetak.php?id=' . (int)$d['id']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-printer"></i> Cetak</a>
            <?php else: ?><span class="text-muted">-</span><?php endif; ?>
        </td>
    </tr>
    <?php endforeach; if (!$data): ?><tr><td colspan="8" class="text-center text-muted py-4"><?php if ($isFiltered): ?>Data kunjungan tidak ditemukan untuk filter yang dipilih. <a href="<?= url('pasien/riwayat.php') ?>">Reset filter</a><?php else: ?>Belum ada kunjungan. <a href="daftar.php">Daftar sekarang</a><?php endif; ?></td></tr><?php endif; ?>
    </tbody>
</table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
