<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$sessionUser = user();
$uid = (int)($sessionUser['id'] ?? 0);

$account = one(
    "SELECT id, nama, username, role, spesialisasi, no_hp, alamat FROM users WHERE id = ?",
    'i',
    [$uid]
);
if (!$account) {
    $_SESSION = [];
    flash('danger', 'Akun tidak ditemukan. Silakan masuk kembali.');
    redirect('login.php');
}

$isDokter = ($account['role'] === 'dokter');
$profileErr = [];
$passwordErr = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $nama = trim((string)($_POST['nama'] ?? ''));
        $noHp = trim((string)($_POST['no_hp'] ?? ''));
        $alamat = trim((string)($_POST['alamat'] ?? ''));
        $spesialisasi = $isDokter ? trim((string)($_POST['spesialisasi'] ?? '')) : $account['spesialisasi'];

        if ($nama === '') {
            $profileErr[] = 'Nama lengkap wajib diisi.';
        } elseif (exceeds_max($nama, 100)) {
            $profileErr[] = 'Nama lengkap maksimal 100 karakter.';
        }

        if ($isDokter) {
            if ($spesialisasi === '') {
                $profileErr[] = 'Spesialisasi wajib diisi.';
            } elseif (exceeds_max($spesialisasi, 100)) {
                $profileErr[] = 'Spesialisasi maksimal 100 karakter.';
            }
        }

        if ($noHp !== '' && (exceeds_max($noHp, 20) || preg_match('/^[0-9+]{8,15}$/', $noHp) !== 1)) {
            $profileErr[] = 'No. HP tidak valid (gunakan 8-15 digit angka).';
        }

        if ($alamat !== '' && exceeds_max($alamat, 255)) {
            $profileErr[] = 'Alamat maksimal 255 karakter.';
        }

        $account['nama'] = $nama;
        $account['no_hp'] = $noHp;
        $account['alamat'] = $alamat;
        if ($isDokter) {
            $account['spesialisasi'] = $spesialisasi;
        }

        if (!$profileErr) {
            try {
                if ($isDokter) {
                    q(
                        "UPDATE users SET nama = ?, spesialisasi = ?, no_hp = ?, alamat = ? WHERE id = ?",
                        'ssssi',
                        [$nama, $spesialisasi, $noHp, $alamat, $uid]
                    );
                } else {
                    q(
                        "UPDATE users SET nama = ?, no_hp = ?, alamat = ? WHERE id = ?",
                        'sssi',
                        [$nama, $noHp, $alamat, $uid]
                    );
                }
                $_SESSION['user']['nama'] = $nama;
                flash('success', 'Profil berhasil diperbarui.');
                redirect('profil.php');
            } catch (mysqli_sql_exception $e) {
                $profileErr[] = handle_db_exception($e, 'Gagal memperbarui profil. Silakan coba lagi.');
            }
        }
    } elseif ($action === 'change_password') {
        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $passwordErr[] = 'Semua kolom password wajib diisi.';
        }
        if ($newPassword !== '' && strlen($newPassword) < 6) {
            $passwordErr[] = 'Password baru minimal 6 karakter.';
        }
        if ($newPassword !== '' && exceeds_max($newPassword, 72)) {
            $passwordErr[] = 'Password baru maksimal 72 karakter.';
        }
        if ($newPassword !== '' && $newPassword !== $confirmPassword) {
            $passwordErr[] = 'Konfirmasi password baru tidak cocok.';
        }

        if (!$passwordErr) {
            try {
                $pwRow = one("SELECT password FROM users WHERE id = ?", 'i', [$uid]);
                if (!$pwRow || !password_verify($currentPassword, $pwRow['password'])) {
                    flash('danger', 'Password saat ini salah.');
                    redirect('profil.php');
                }
                if (password_verify($newPassword, $pwRow['password'])) {
                    $passwordErr[] = 'Password baru tidak boleh sama dengan password saat ini.';
                } else {
                    q(
                        "UPDATE users SET password = ? WHERE id = ?",
                        'si',
                        [password_hash($newPassword, PASSWORD_DEFAULT), $uid]
                    );
                    session_regenerate_id(true);
                    flash('success', 'Password berhasil diperbarui.');
                    redirect('profil.php');
                }
            } catch (mysqli_sql_exception $e) {
                $passwordErr[] = handle_db_exception($e, 'Gagal memperbarui password. Silakan coba lagi.');
            }
        }
    }
}

$pageTitle = 'Profil Saya';
$active = 'profil';
include __DIR__ . '/includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="mb-1">Profil Saya</h4>
        <div class="text-muted small">
            <strong><?= e($account['nama']) ?></strong> &middot; @<?= e($account['username']) ?>
            <span class="badge text-bg-primary text-uppercase ms-1"><?= e($account['role']) ?></span>
        </div>
    </div>
    <a href="<?= url('dashboard.php') ?>" class="btn btn-outline-secondary btn-sm">Kembali ke Dashboard</a>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="card-title mb-3"><i class="bi bi-person-lines-fill text-primary me-1"></i> Data Diri</h5>
                <?php if ($profileErr): ?>
                    <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($profileErr as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <form method="post" class="needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_profile">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" value="<?= e($account['username']) ?>" disabled readonly>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Peran</label>
                            <input type="text" class="form-control text-capitalize" value="<?= e($account['role']) ?>" disabled readonly>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" required maxlength="100" value="<?= e($account['nama']) ?>">
                        <div class="invalid-feedback">Nama lengkap wajib diisi.</div>
                    </div>
                    <?php if ($isDokter): ?>
                    <div class="mb-3">
                        <label class="form-label">Spesialisasi</label>
                        <input type="text" name="spesialisasi" class="form-control" required maxlength="100" value="<?= e($account['spesialisasi']) ?>">
                        <div class="invalid-feedback">Spesialisasi wajib diisi.</div>
                    </div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label">No. HP</label>
                        <input type="text" name="no_hp" class="form-control" maxlength="20" pattern="[0-9+]{8,15}" value="<?= e($account['no_hp']) ?>">
                        <div class="invalid-feedback">Gunakan 8-15 digit angka.</div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" class="form-control" rows="2" maxlength="255"><?= e($account['alamat']) ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Profil</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="card-title mb-3"><i class="bi bi-shield-lock text-primary me-1"></i> Ganti Password</h5>
                <?php if ($passwordErr): ?>
                    <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($passwordErr as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <form method="post" class="needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="change_password">
                    <div class="mb-3">
                        <label class="form-label">Password Saat Ini</label>
                        <input type="password" name="current_password" class="form-control" required maxlength="72">
                        <div class="invalid-feedback">Password saat ini wajib diisi.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password Baru</label>
                        <input type="password" name="new_password" class="form-control" required minlength="6" maxlength="72">
                        <div class="invalid-feedback">Minimal 6 karakter (maksimal 72 karakter).</div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Konfirmasi Password Baru</label>
                        <input type="password" name="confirm_password" class="form-control" required minlength="6" maxlength="72">
                        <div class="invalid-feedback">Konfirmasi password baru wajib diisi.</div>
                    </div>
                    <button type="submit" class="btn btn-outline-primary"><i class="bi bi-key"></i> Ubah Password</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
