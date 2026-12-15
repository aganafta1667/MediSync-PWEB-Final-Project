<?php
require_once __DIR__ . '/../includes/functions.php';
require_login('dokter');
$u = user();

$q = trim((string)($_GET['q'] ?? ($_GET['cari'] ?? '')));
$allowedStatus = ['Menunggu', 'Selesai', 'Batal'];
$statusRaw = trim((string)($_GET['status'] ?? ''));
$status = in_array($statusRaw, $allowedStatus, true) ? $statusRaw : '';
$tanggalRaw = trim((string)($_GET['tanggal'] ?? ''));
$tanggal = '';
if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggalRaw, $m) === 1
    && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
    $tanggal = $tanggalRaw;
}
$isFiltered = ($q !== '' || $status !== '' || $tanggal !== '');

$where = ['k.dokter_id = ?'];
$types = 'i';
$params = [$u['id']];

if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(p.nama LIKE ? OR k.keluhan LIKE ? OR k.status LIKE ?)';
    $types .= 'sss';
    array_push($params, $like, $like, $like);
}
if ($status !== '') {
    $where[] = 'k.status = ?';
    $types .= 's';
    $params[] = $status;
}
if ($tanggal !== '') {
    $where[] = 'k.tanggal_kunjungan = ?';
    $types .= 's';
    $params[] = $tanggal;
}

$data = all(
    "SELECT k.*, p.nama pasien, p.no_hp, j.hari, j.jam_mulai, j.jam_selesai
     FROM kunjungan k
     JOIN users p ON p.id = k.pasien_id
     JOIN jadwal_praktik j ON j.id = k.jadwal_id
     WHERE " . implode(' AND ', $where) . "
     ORDER BY FIELD(k.status,'Menunggu','Selesai','Batal'), k.tanggal_kunjungan, k.id",
    $types,
    $params
);

$pageTitle = 'Kunjungan Pasien';
$active = 'kunjungan';
include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3">Daftar Kunjungan Pasien</h4>
<form class="row g-2 mb-3" method="get">
    <div class="col-sm-6 col-md-4">
        <input type="search" name="q" class="form-control" placeholder="Cari nama pasien atau keluhan..." value="<?= e($q) ?>">
    </div>
    <div class="col-sm-6 col-md-3">
        <select name="status" class="form-select" data-autosubmit>
            <option value="">Semua Status</option>
            <?php foreach ($allowedStatus as $s): ?>
                <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-sm-6 col-md-3">
        <input type="date" name="tanggal" class="form-control" value="<?= e($tanggal) ?>">
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Cari</button>
    </div>
    <?php if ($isFiltered): ?>
        <div class="col-auto">
            <a href="<?= url('dokter/kunjungan.php') ?>" class="btn btn-outline-secondary">Reset</a>
        </div>
    <?php endif; ?>
</form>

<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>#</th><th>Tanggal</th><th>Pasien</th><th>Jadwal</th><th>Keluhan</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($data as $i => $d): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td class="text-nowrap"><?= tgl($d['tanggal_kunjungan']) ?></td>
        <td><?= e($d['pasien']) ?><br><small class="text-muted"><?= e($d['no_hp']) ?></small></td>
        <td class="text-nowrap"><?= e($d['hari']) ?> <small><?= jam($d['jam_mulai']) ?>-<?= jam($d['jam_selesai']) ?></small></td>
        <td class="text-pre"><?= e($d['keluhan']) ?></td>
        <td><?= badge($d['status']) ?></td>
        <td class="text-end">
            <?php if ($d['status'] !== 'Batal'): ?>
            <a href="periksa.php?id=<?= $d['id'] ?>" class="btn btn-sm btn-primary"><i class="bi bi-stethoscope"></i> <?= $d['status'] === 'Selesai' ? 'Edit' : 'Periksa' ?></a>
            <?php else: ?><span class="text-muted">-</span><?php endif; ?>
        </td>
    </tr>
    <?php endforeach; if (!$data): ?><tr><td colspan="7" class="text-center text-muted py-4"><?= $isFiltered ? 'Data kunjungan tidak ditemukan untuk filter yang dipilih.' : 'Belum ada kunjungan pasien.' ?></td></tr><?php endif; ?>
    </tbody>
</table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
