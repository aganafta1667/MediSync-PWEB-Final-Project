<?php
require_once __DIR__ . '/../includes/functions.php';
require_login('dokter');
$u = user();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    flash('danger', 'ID kunjungan tidak valid.');
    redirect('dokter/kunjungan.php');
}

$k = one(
    "SELECT k.*, p.nama AS pasien, p.no_hp, p.alamat, j.hari, j.jam_mulai, j.jam_selesai
     FROM kunjungan k
     JOIN users p ON p.id = k.pasien_id
     JOIN jadwal_praktik j ON j.id = k.jadwal_id
     WHERE k.id = ? AND k.dokter_id = ?",
    'ii',
    [(int)$id, (int)$u['id']]
);
if (!$k) {
    flash('danger', 'Data kunjungan tidak ditemukan.');
    redirect('dokter/kunjungan.php');
}
if ($k['status'] === 'Batal') {
    flash('danger', 'Kunjungan yang telah dibatalkan tidak dapat diperiksa.');
    redirect('dokter/kunjungan.php');
}

$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $diagnosa = trim((string)($_POST['diagnosa'] ?? ''));
    $resepObat = trim((string)($_POST['resep_obat'] ?? ''));
    $k['diagnosa'] = $diagnosa;
    $k['resep_obat'] = $resepObat;

    if ($diagnosa === '') {
        $err[] = 'Diagnosa wajib diisi.';
    } elseif (exceeds_max($diagnosa, 2000)) {
        $err[] = 'Diagnosa maksimal 2000 karakter.';
    }

    if ($resepObat === '') {
        $err[] = 'Resep obat wajib diisi (isi "-" jika tidak ada).';
    } elseif (exceeds_max($resepObat, 2000)) {
        $err[] = 'Resep obat maksimal 2000 karakter.';
    }

    if (!$err) {
        try {
            $latest = one("SELECT status FROM kunjungan WHERE id = ? AND dokter_id = ?", 'ii', [(int)$id, (int)$u['id']]);
            if (!$latest) {
                flash('danger', 'Data kunjungan tidak ditemukan.');
                redirect('dokter/kunjungan.php');
            }
            if ($latest['status'] === 'Batal') {
                flash('danger', 'Kunjungan yang telah dibatalkan tidak dapat diperiksa.');
                redirect('dokter/kunjungan.php');
            }
            q(
                "UPDATE kunjungan SET diagnosa = ?, resep_obat = ?, status = 'Selesai'
                 WHERE id = ? AND dokter_id = ? AND status <> 'Batal'",
                'ssii',
                [$diagnosa, $resepObat, (int)$id, (int)$u['id']]
            );
            flash('success', 'Pemeriksaan disimpan. Status kunjungan: Selesai.');
            redirect('dokter/kunjungan.php');
        } catch (mysqli_sql_exception $e) {
            $err[] = handle_db_exception($e, 'Gagal menyimpan hasil pemeriksaan. Silakan coba lagi.');
        }
    }
}

$pageTitle = 'Pemeriksaan';
$active = 'kunjungan';
include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3">Pemeriksaan Pasien</h4>
<div class="row g-3">
    <div class="col-lg-4"><div class="card h-100"><div class="card-body">
        <h5><i class="bi bi-person"></i> Data Pasien</h5>
        <p class="mb-1"><strong><?= e($k['pasien']) ?></strong></p>
        <p class="mb-1">No. HP: <?= e($k['no_hp'] ?: '-') ?></p>
        <p class="mb-1">Alamat: <?= $k['alamat'] ? nl2br(e($k['alamat'])) : '-' ?></p>
        <p class="mb-1">Tanggal: <?= e(tgl($k['tanggal_kunjungan'])) ?></p>
        <p class="mb-1">Jadwal: <?= e($k['hari']) ?>, <?= e(jam($k['jam_mulai'])) ?> - <?= e(jam($k['jam_selesai'])) ?></p>
        <p class="mb-1">Status: <?= badge($k['status']) ?></p>
        <hr><p class="mb-1 fw-semibold">Keluhan</p><p class="mb-0"><?= nl2br(e($k['keluhan'])) ?></p>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="card-body">
        <h5><i class="bi bi-clipboard2-pulse"></i> Hasil Pemeriksaan</h5>
        <?php if ($err): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($err as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label">Diagnosa</label>
                <textarea name="diagnosa" rows="4" class="form-control" required maxlength="2000"><?= e($k['diagnosa']) ?></textarea><div class="invalid-feedback">Diagnosa wajib diisi (maksimal 2000 karakter).</div></div>
            <div class="mb-3"><label class="form-label">Resep Obat</label>
                <textarea name="resep_obat" rows="4" class="form-control" required maxlength="2000"><?= e($k['resep_obat']) ?></textarea><div class="invalid-feedback">Resep obat wajib diisi (maksimal 2000 karakter).</div></div>
            <button class="btn btn-success"><i class="bi bi-check2-circle"></i> Simpan &amp; Tandai Selesai</button>
            <a href="<?= url('dokter/kunjungan.php') ?>" class="btn btn-secondary">Kembali</a>
        </form>
    </div></div></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
