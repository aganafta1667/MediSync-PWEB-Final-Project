<?php
require_once __DIR__ . '/../includes/functions.php';
require_login('admin');

$aksi = $_GET['aksi'] ?? '';
$id = (int)($_GET['id'] ?? 0);
$err = [];
$row = ['dokter_id' => '', 'hari' => '', 'jam_mulai' => '', 'jam_selesai' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['act'] ?? '') === 'hapus') {
        $delId = (int)($_POST['id'] ?? 0);
        $terkait = one("SELECT COUNT(*) AS total FROM kunjungan WHERE jadwal_id = ?", 'i', [$delId]);
        if ((int)($terkait['total'] ?? 0) > 0) {
            flash('danger', 'Jadwal tidak dapat dihapus karena masih memiliki riwayat kunjungan pasien.');
        } else {
            try {
                q("DELETE FROM jadwal_praktik WHERE id = ?", 'i', [$delId]);
                flash('success', 'Jadwal berhasil dihapus.');
            } catch (mysqli_sql_exception $e) {
                flash('danger', handle_db_exception($e, 'Gagal menghapus jadwal. Silakan coba lagi.'));
            }
        }
        redirect('admin/jadwal.php');
    }
    $pid = (int)($_POST['id'] ?? 0);
    $row = [
        'dokter_id' => (int)($_POST['dokter_id'] ?? 0),
        'hari' => trim((string)($_POST['hari'] ?? '')),
        'jam_mulai' => trim((string)($_POST['jam_mulai'] ?? '')),
        'jam_selesai' => trim((string)($_POST['jam_selesai'] ?? '')),
    ];

    if (!one("SELECT id FROM users WHERE id = ? AND role = 'dokter'", 'i', [$row['dokter_id']])) $err[] = 'Dokter tidak valid.';
    if (!in_array($row['hari'], HARI, true)) $err[] = 'Hari tidak valid.';

    $timeRegex = '/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/';
    $jamMulai = '';
    $jamSelesai = '';
    if ($row['jam_mulai'] === '' || $row['jam_selesai'] === '') {
        $err[] = 'Jam wajib diisi.';
    } elseif (preg_match($timeRegex, $row['jam_mulai']) !== 1 || preg_match($timeRegex, $row['jam_selesai']) !== 1) {
        $err[] = 'Format jam tidak valid. Gunakan format HH:MM (00:00-23:59).';
    } else {
        $jamMulai = strlen($row['jam_mulai']) === 5 ? $row['jam_mulai'] . ':00' : $row['jam_mulai'];
        $jamSelesai = strlen($row['jam_selesai']) === 5 ? $row['jam_selesai'] . ':00' : $row['jam_selesai'];
        $row['jam_mulai'] = $jamMulai;
        $row['jam_selesai'] = $jamSelesai;
        if ($jamMulai >= $jamSelesai) {
            $err[] = 'Jam selesai harus lebih besar dari jam mulai.';
        }
    }

    if (!$err) {
        $blocked = false;
        if ($pid > 0) {
            $lama = one("SELECT dokter_id, hari FROM jadwal_praktik WHERE id = ?", 'i', [$pid]);
            if (!$lama) {
                flash('danger', 'Jadwal tidak ditemukan.');
                redirect('admin/jadwal.php');
            }
            if ((int)$lama['dokter_id'] !== $row['dokter_id']) {
                $jmlKunjungan = one("SELECT COUNT(*) AS total FROM kunjungan WHERE jadwal_id = ?", 'i', [$pid]);
                if ((int)($jmlKunjungan['total'] ?? 0) > 0) {
                    flash('danger', 'Dokter pada jadwal tidak dapat diubah karena sudah memiliki riwayat kunjungan. Buat jadwal baru untuk dokter lain.');
                    $blocked = true;
                }
            }
            if (!$blocked && $lama['hari'] !== $row['hari']) {
                $jmlMenunggu = one("SELECT COUNT(*) AS total FROM kunjungan WHERE jadwal_id = ? AND status = 'Menunggu'", 'i', [$pid]);
                if ((int)($jmlMenunggu['total'] ?? 0) > 0) {
                    flash('danger', 'Hari jadwal tidak dapat diubah karena masih memiliki kunjungan berstatus Menunggu.');
                    $blocked = true;
                }
            }
        }

        if (!$blocked) {
            $overlapSql = "SELECT id, hari, jam_mulai, jam_selesai FROM jadwal_praktik
                           WHERE dokter_id = ? AND hari = ? AND jam_mulai < ? AND jam_selesai > ?";
            $overlapTypes = 'isss';
            $overlapParams = [$row['dokter_id'], $row['hari'], $jamSelesai, $jamMulai];
            if ($pid > 0) {
                $overlapSql .= " AND id <> ?";
                $overlapTypes .= 'i';
                $overlapParams[] = $pid;
            }
            $overlap = one($overlapSql, $overlapTypes, $overlapParams);

            if ($overlap) {
                flash(
                    'danger',
                    'Jadwal bentrok dengan jadwal yang sudah terdaftar pada hari '
                    . $overlap['hari'] . ' (' . jam($overlap['jam_mulai']) . ' - ' . jam($overlap['jam_selesai']) . ').'
                );
            } else {
                try {
                    if ($pid) {
                        q("UPDATE jadwal_praktik SET dokter_id=?, hari=?, jam_mulai=?, jam_selesai=? WHERE id=?",
                          'isssi', [$row['dokter_id'], $row['hari'], $jamMulai, $jamSelesai, $pid]);
                        flash('success', 'Jadwal berhasil diperbarui.');
                    } else {
                        q("INSERT INTO jadwal_praktik (dokter_id, hari, jam_mulai, jam_selesai) VALUES (?,?,?,?)",
                          'isss', [$row['dokter_id'], $row['hari'], $jamMulai, $jamSelesai]);
                        flash('success', 'Jadwal berhasil ditambahkan.');
                    }
                    redirect('admin/jadwal.php');
                } catch (mysqli_sql_exception $e) {
                    flash('danger', handle_db_exception($e, 'Gagal menyimpan jadwal. Silakan coba lagi.'));
                }
            }
        }
    }
    $aksi = $pid ? 'edit' : 'tambah';
    $id = $pid;
} elseif ($aksi === 'edit') {
    $row = one("SELECT * FROM jadwal_praktik WHERE id = ?", 'i', [$id]);
    if (!$row) redirect('admin/jadwal.php');
}

$dokter = all("SELECT id, nama, spesialisasi FROM users WHERE role = 'dokter' ORDER BY nama");
$cari = trim($_GET['cari'] ?? '');
$like = "%$cari%";
$data = all("SELECT j.*, u.nama, u.spesialisasi FROM jadwal_praktik j JOIN users u ON u.id = j.dokter_id
             WHERE u.nama LIKE ? OR u.spesialisasi LIKE ? OR j.hari LIKE ?
             ORDER BY u.nama, FIELD(j.hari," . HARI_SQL . "), j.jam_mulai", 'sss', [$like, $like, $like]);

$pageTitle = 'Jadwal Praktik';
$active = 'jadwal';
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Jadwal Praktik Dokter</h4>
    <?php if (!$aksi): ?><a href="?aksi=tambah" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Jadwal</a><?php endif; ?>
</div>

<?php if ($aksi === 'tambah' || $aksi === 'edit'): ?>
<div class="card mb-4"><div class="card-body">
    <h5><?= $aksi === 'edit' ? 'Edit' : 'Tambah' ?> Jadwal</h5>
    <?php if ($err): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($err as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $aksi === 'edit' ? $id : 0 ?>">
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Dokter</label>
                <select name="dokter_id" class="form-select" required>
                    <option value="">-- Pilih Dokter --</option>
                    <?php foreach ($dokter as $d): ?><option value="<?= $d['id'] ?>" <?= (int)$row['dokter_id'] === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['nama']) ?> (<?= e($d['spesialisasi']) ?>)</option><?php endforeach; ?>
                </select><div class="invalid-feedback">Pilih dokter.</div></div>
            <div class="col-md-6 mb-3"><label class="form-label">Hari</label>
                <select name="hari" class="form-select" required>
                    <option value="">-- Pilih Hari --</option>
                    <?php foreach (HARI as $h): ?><option <?= $row['hari'] === $h ? 'selected' : '' ?>><?= $h ?></option><?php endforeach; ?>
                </select><div class="invalid-feedback">Pilih hari.</div></div>
            <div class="col-md-6 mb-3"><label class="form-label">Jam Mulai</label>
                <input type="time" name="jam_mulai" class="form-control" required value="<?= e(jam($row['jam_mulai'])) ?>"><div class="invalid-feedback">Wajib diisi.</div></div>
            <div class="col-md-6 mb-3"><label class="form-label">Jam Selesai</label>
                <input type="time" name="jam_selesai" class="form-control" required value="<?= e(jam($row['jam_selesai'])) ?>"><div class="invalid-feedback">Jam selesai harus lebih besar dari jam mulai.</div></div>
        </div>
        <button class="btn btn-success"><i class="bi bi-save"></i> Simpan</button>
        <a href="?" class="btn btn-secondary">Batal</a>
    </form>
</div></div>
<?php endif; ?>

<form class="row g-2 mb-3" method="get">
    <div class="col-sm-8 col-md-5"><input type="search" name="cari" class="form-control" placeholder="Cari dokter, spesialisasi, hari..." value="<?= e($cari) ?>"></div>
    <div class="col-auto"><button class="btn btn-outline-primary"><i class="bi bi-search"></i> Cari</button></div>
    <?php if ($cari): ?><div class="col-auto"><a href="?" class="btn btn-outline-secondary">Reset</a></div><?php endif; ?>
</form>

<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>#</th><th>Dokter</th><th>Spesialisasi</th><th>Hari</th><th>Jam</th><th class="text-end">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($data as $i => $d): ?>
    <tr>
        <td><?= $i + 1 ?></td><td><?= e($d['nama']) ?></td><td><?= e($d['spesialisasi']) ?></td><td><?= e($d['hari']) ?></td>
        <td><?= jam($d['jam_mulai']) ?> - <?= jam($d['jam_selesai']) ?></td>
        <td class="text-end text-nowrap">
            <a href="?aksi=edit&id=<?= $d['id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
            <form method="post" class="d-inline" data-confirm="Hapus jadwal ini? Kunjungan terkait ikut terhapus.">
                <?= csrf_field() ?><input type="hidden" name="act" value="hapus"><input type="hidden" name="id" value="<?= $d['id'] ?>">
                <button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
            </form>
        </td>
    </tr>
    <?php endforeach; if (!$data): ?><tr><td colspan="6" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr><?php endif; ?>
    </tbody>
</table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
