<?php
require_once __DIR__ . '/../includes/functions.php';
require_login('pasien');

$q = trim((string)($_GET['q'] ?? ($_GET['cari'] ?? '')));
$hariRaw = trim((string)($_GET['hari'] ?? ''));
$hari = in_array($hariRaw, HARI, true) ? $hariRaw : '';
$isFiltered = ($q !== '' || $hari !== '');

$where = ["d.role = 'dokter'"];
$types = '';
$params = [];

if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = "(d.nama LIKE ? OR IFNULL(d.spesialisasi, '') LIKE ?)";
    $types .= 'ss';
    array_push($params, $like, $like);
}
if ($hari !== '') {
    $where[] = 'j.hari = ?';
    $types .= 's';
    $params[] = $hari;
}

$rows = all(
    "SELECT d.id, d.nama, d.spesialisasi, j.id jid, j.hari, j.jam_mulai, j.jam_selesai
     FROM users d LEFT JOIN jadwal_praktik j ON j.dokter_id = d.id
     WHERE " . implode(' AND ', $where) . "
     ORDER BY d.nama, FIELD(j.hari," . HARI_SQL . "), j.jam_mulai",
    $types,
    $params
);
$dokter = [];
foreach ($rows as $r) {
    $dokter[$r['id']]['nama'] = $r['nama'];
    $dokter[$r['id']]['spes'] = $r['spesialisasi'];
    if ($r['jid']) $dokter[$r['id']]['jadwal'][] = $r;
}

$pageTitle = 'Jadwal Dokter';
$active = 'jadwal';
include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3">Jadwal Dokter</h4>
<form class="row g-2 mb-3" method="get">
    <div class="col-sm-6 col-md-5">
        <input type="search" name="q" class="form-control" placeholder="Cari nama dokter atau spesialisasi..." value="<?= e($q) ?>">
    </div>
    <div class="col-sm-4 col-md-3">
        <select name="hari" class="form-select" data-autosubmit>
            <option value="">Semua Hari</option>
            <?php foreach (HARI as $h): ?>
                <option value="<?= e($h) ?>" <?= $hari === $h ? 'selected' : '' ?>><?= e($h) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Cari</button>
    </div>
    <?php if ($isFiltered): ?>
        <div class="col-auto">
            <a href="<?= url('pasien/jadwal.php') ?>" class="btn btn-outline-secondary">Reset</a>
        </div>
    <?php endif; ?>
</form>

<div class="row g-3">
<?php foreach ($dokter as $d): ?>
    <div class="col-md-6"><div class="card h-100"><div class="card-body">
        <h5 class="mb-0"><i class="bi bi-person-badge text-primary"></i> <?= e($d['nama']) ?></h5>
        <p class="text-muted"><?= e($d['spes']) ?></p>
        <?php if (!empty($d['jadwal'])): ?>
        <ul class="list-group list-group-flush">
            <?php foreach ($d['jadwal'] as $j): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                <span><strong><?= e($j['hari']) ?></strong>, <?= jam($j['jam_mulai']) ?> - <?= jam($j['jam_selesai']) ?></span>
                <a href="daftar.php?jadwal=<?= $j['jid'] ?>" class="btn btn-sm btn-outline-primary">Daftar</a>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php else: ?><p class="text-muted mb-0">Belum ada jadwal praktik.</p><?php endif; ?>
    </div></div></div>
<?php endforeach; if (!$dokter): ?>
    <div class="col-12"><div class="alert alert-secondary"><?php if ($isFiltered): ?>Jadwal dokter tidak ditemukan untuk filter yang dipilih. <a href="<?= url('pasien/jadwal.php') ?>">Reset filter</a><?php else: ?>Dokter tidak ditemukan.<?php endif; ?></div></div>
<?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
