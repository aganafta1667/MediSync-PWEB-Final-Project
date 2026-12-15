<?php
require_once __DIR__ . '/../includes/functions.php';
require_login('admin');

$role = ($_GET['role'] ?? '') === 'pasien' ? 'pasien' : 'dokter';
$aksi = $_GET['aksi'] ?? '';
$id = (int)($_GET['id'] ?? 0);
$err = [];
$row = ['nama' => '', 'username' => '', 'spesialisasi' => '', 'no_hp' => '', 'alamat' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['act'] ?? '') === 'hapus') {
        $delId = (int)($_POST['id'] ?? 0);
        $currentUser = user();
        if ($delId <= 0 || ($currentUser && $delId === (int)$currentUser['id'])) {
            flash('danger', 'Akun sendiri tidak dapat dihapus.');
            redirect("admin/users.php?role=$role");
        }
        $target = one("SELECT id, role FROM users WHERE id = ? AND role = ?", 'is', [$delId, $role]);
        if (!$target) {
            flash('danger', 'Data ' . $role . ' tidak ditemukan.');
            redirect("admin/users.php?role=$role");
        }
        if ($target['role'] === 'admin') {
            flash('danger', 'Akun admin tidak dapat dihapus.');
            redirect("admin/users.php?role=$role");
        }

        $kunjunganTerkait = one(
            "SELECT COUNT(*) AS total FROM kunjungan WHERE pasien_id = ? OR dokter_id = ?",
            'ii',
            [$delId, $delId]
        );
        $totalKunjungan = (int)($kunjunganTerkait['total'] ?? 0);

        $totalJadwal = 0;
        if ($role === 'dokter') {
            $jadwalTerkait = one("SELECT COUNT(*) AS total FROM jadwal_praktik WHERE dokter_id = ?", 'i', [$delId]);
            $totalJadwal = (int)($jadwalTerkait['total'] ?? 0);
        }

        if ($totalKunjungan > 0 || $totalJadwal > 0) {
            $alasan = [];
            if ($totalJadwal > 0) {
                $alasan[] = 'jadwal praktik';
            }
            if ($totalKunjungan > 0) {
                $alasan[] = 'riwayat kunjungan';
            }
            flash(
                'danger',
                'Data ' . $role . ' tidak dapat dihapus karena masih memiliki ' . implode(' dan ', $alasan) . '.'
            );
            redirect("admin/users.php?role=$role");
        }

        try {
            q("DELETE FROM users WHERE id = ? AND role = ?", 'is', [$delId, $role]);
            flash('success', 'Data ' . $role . ' berhasil dihapus.');
        } catch (mysqli_sql_exception $e) {
            flash('danger', handle_db_exception($e, 'Gagal menghapus data. Silakan coba lagi.'));
        }
        redirect("admin/users.php?role=$role");
    }
    $pid = (int)($_POST['id'] ?? 0);
    foreach ($row as $k => $_) $row[$k] = trim($_POST[$k] ?? '');
    if ($role !== 'dokter') $row['spesialisasi'] = null;
    $pass = $_POST['password'] ?? '';

    if ($row['nama'] === '' || $row['username'] === '') $err[] = 'Nama dan username wajib diisi.';
    if ($row['nama'] !== '' && exceeds_max($row['nama'], 100)) $err[] = 'Nama maksimal 100 karakter.';
    if ($row['username'] !== '' && !valid_username($row['username'])) $err[] = 'Username 4-30 karakter (huruf, angka, titik, underscore).';
    if ($role === 'dokter' && $row['spesialisasi'] === '') $err[] = 'Spesialisasi wajib diisi.';
    if ($role === 'dokter' && $row['spesialisasi'] !== '' && exceeds_max($row['spesialisasi'], 100)) $err[] = 'Spesialisasi maksimal 100 karakter.';
    if (!$pid && strlen($pass) < 6) $err[] = 'Password minimal 6 karakter.';
    if ($pid && $pass !== '' && strlen($pass) < 6) $err[] = 'Password baru minimal 6 karakter.';
    if ($pass !== '' && exceeds_max($pass, 72)) $err[] = 'Password maksimal 72 karakter.';
    if ($row['no_hp'] !== '' && (exceeds_max($row['no_hp'], 20) || !preg_match('/^[0-9+]{8,15}$/', $row['no_hp']))) $err[] = 'No. HP tidak valid.';
    if ($row['alamat'] !== '' && exceeds_max($row['alamat'], 255)) $err[] = 'Alamat maksimal 255 karakter.';
    if (!$err && one("SELECT id FROM users WHERE username = ? AND id <> ?", 'si', [$row['username'], $pid])) $err[] = 'Username sudah dipakai.';

    if (!$err) {
        try {
            if ($pid) {
                if ($pass !== '') {
                    q("UPDATE users SET nama=?, username=?, password=?, spesialisasi=?, no_hp=?, alamat=? WHERE id=? AND role=?",
                      'ssssssis', [$row['nama'], $row['username'], password_hash($pass, PASSWORD_DEFAULT), $row['spesialisasi'], $row['no_hp'], $row['alamat'], $pid, $role]);
                } else {
                    q("UPDATE users SET nama=?, username=?, spesialisasi=?, no_hp=?, alamat=? WHERE id=? AND role=?",
                      'sssssis', [$row['nama'], $row['username'], $row['spesialisasi'], $row['no_hp'], $row['alamat'], $pid, $role]);
                }
                flash('success', 'Data berhasil diperbarui.');
            } else {
                q("INSERT INTO users (nama, username, password, role, spesialisasi, no_hp, alamat) VALUES (?,?,?,?,?,?,?)",
                  'sssssss', [$row['nama'], $row['username'], password_hash($pass, PASSWORD_DEFAULT), $role, $row['spesialisasi'], $row['no_hp'], $row['alamat']]);
                flash('success', 'Data berhasil ditambahkan.');
            }
            redirect("admin/users.php?role=$role");
        } catch (mysqli_sql_exception $e) {
            if ((int)$e->getCode() === 1062) {
                handle_db_exception($e);
                $err[] = 'Username sudah dipakai.';
            } else {
                flash('danger', handle_db_exception($e, 'Gagal menyimpan data. Silakan coba lagi.'));
                redirect("admin/users.php?role=$role");
            }
        }
    }
    $aksi = $pid ? 'edit' : 'tambah';
    $id = $pid;
} elseif ($aksi === 'edit') {
    $row = one("SELECT * FROM users WHERE id = ? AND role = ?", 'is', [$id, $role]);
    if (!$row) redirect("admin/users.php?role=$role");
}

$cari = trim($_GET['cari'] ?? '');
$like = "%$cari%";
$data = all("SELECT * FROM users WHERE role = ? AND (nama LIKE ? OR username LIKE ? OR no_hp LIKE ? OR IFNULL(spesialisasi,'') LIKE ?) ORDER BY nama",
            'sssss', [$role, $like, $like, $like, $like]);

$pageTitle = 'Data ' . ucfirst($role);
$active = $role;
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Data <?= ucfirst($role) ?></h4>
    <?php if (!$aksi): ?><a href="?role=<?= $role ?>&aksi=tambah" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah <?= ucfirst($role) ?></a><?php endif; ?>
</div>

<?php if ($aksi === 'tambah' || $aksi === 'edit'): ?>
<div class="card mb-4"><div class="card-body">
    <h5><?= $aksi === 'edit' ? 'Edit' : 'Tambah' ?> <?= ucfirst($role) ?></h5>
    <?php if ($err): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($err as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $aksi === 'edit' ? $id : 0 ?>">
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Nama</label>
                <input type="text" name="nama" class="form-control" required maxlength="100" value="<?= e($row['nama']) ?>"><div class="invalid-feedback">Wajib diisi.</div></div>
            <div class="col-md-6 mb-3"><label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required maxlength="30" pattern="[A-Za-z0-9_.]{4,30}" value="<?= e($row['username']) ?>"><div class="invalid-feedback">4-30 karakter: huruf, angka, titik, underscore.</div></div>
            <div class="col-md-6 mb-3"><label class="form-label">Password <?= $aksi === 'edit' ? '<small class="text-muted">(kosongkan jika tidak diubah)</small>' : '' ?></label>
                <input type="password" name="password" class="form-control" minlength="6" maxlength="72" <?= $aksi === 'edit' ? '' : 'required' ?>><div class="invalid-feedback">Minimal 6 karakter.</div></div>
            <?php if ($role === 'dokter'): ?>
            <div class="col-md-6 mb-3"><label class="form-label">Spesialisasi</label>
                <input type="text" name="spesialisasi" class="form-control" required maxlength="100" value="<?= e($row['spesialisasi']) ?>"><div class="invalid-feedback">Wajib diisi.</div></div>
            <?php endif; ?>
            <div class="col-md-6 mb-3"><label class="form-label">No. HP</label>
                <input type="text" name="no_hp" class="form-control" maxlength="20" pattern="[0-9+]{8,15}" value="<?= e($row['no_hp']) ?>"><div class="invalid-feedback">8-15 digit angka.</div></div>
            <div class="col-md-6 mb-3"><label class="form-label">Alamat</label>
                <input type="text" name="alamat" class="form-control" maxlength="255" value="<?= e($row['alamat']) ?>"></div>
        </div>
        <button class="btn btn-success"><i class="bi bi-save"></i> Simpan</button>
        <a href="?role=<?= $role ?>" class="btn btn-secondary">Batal</a>
    </form>
</div></div>
<?php endif; ?>

<form class="row g-2 mb-3" method="get">
    <input type="hidden" name="role" value="<?= $role ?>">
    <div class="col-sm-8 col-md-5"><input type="search" name="cari" class="form-control" placeholder="Cari nama, username, no. HP<?= $role === 'dokter' ? ', spesialisasi' : '' ?>..." value="<?= e($cari) ?>"></div>
    <div class="col-auto"><button class="btn btn-outline-primary"><i class="bi bi-search"></i> Cari</button></div>
    <?php if ($cari): ?><div class="col-auto"><a href="?role=<?= $role ?>" class="btn btn-outline-secondary">Reset</a></div><?php endif; ?>
</form>

<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>#</th><th>Nama</th><th>Username</th><?php if ($role === 'dokter'): ?><th>Spesialisasi</th><?php endif; ?><th>No. HP</th><th>Alamat</th><th class="text-end">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($data as $i => $d): ?>
    <tr>
        <td><?= $i + 1 ?></td><td><?= e($d['nama']) ?></td><td><?= e($d['username']) ?></td>
        <?php if ($role === 'dokter'): ?><td><?= e($d['spesialisasi']) ?></td><?php endif; ?>
        <td><?= e($d['no_hp']) ?></td><td><?= e($d['alamat']) ?></td>
        <td class="text-end text-nowrap">
            <a href="?role=<?= $role ?>&aksi=edit&id=<?= $d['id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
            <form method="post" class="d-inline" data-confirm="Hapus data ini? Jadwal dan kunjungan terkait ikut terhapus.">
                <?= csrf_field() ?><input type="hidden" name="act" value="hapus"><input type="hidden" name="id" value="<?= $d['id'] ?>">
                <button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
            </form>
        </td>
    </tr>
    <?php endforeach; if (!$data): ?><tr><td colspan="7" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr><?php endif; ?>
    </tbody>
</table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
