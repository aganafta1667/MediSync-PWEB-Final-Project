<?php
require_once __DIR__ . '/includes/functions.php';
if (user()) redirect('dashboard.php');

$err = [];
$v = ['nama' => '', 'username' => '', 'no_hp' => '', 'alamat' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $pw = $_POST['password'] ?? '';
    if ($v['nama'] === '' || $v['username'] === '') $err[] = 'Nama dan username wajib diisi.';
    if ($v['nama'] !== '' && exceeds_max($v['nama'], 100)) $err[] = 'Nama maksimal 100 karakter.';
    if (!valid_username($v['username'])) $err[] = 'Username 4-30 karakter (huruf, angka, titik, underscore).';
    if (strlen($pw) < 6) $err[] = 'Password minimal 6 karakter.';
    if (exceeds_max($pw, 72)) $err[] = 'Password maksimal 72 karakter.';
    if ($pw !== ($_POST['konfirmasi'] ?? '')) $err[] = 'Konfirmasi password tidak cocok.';
    if ($v['no_hp'] !== '' && (exceeds_max($v['no_hp'], 20) || !preg_match('/^[0-9+]{8,15}$/', $v['no_hp']))) $err[] = 'No. HP tidak valid.';
    if ($v['alamat'] !== '' && exceeds_max($v['alamat'], 255)) $err[] = 'Alamat maksimal 255 karakter.';
    if (!$err && one("SELECT id FROM users WHERE username = ?", 's', [$v['username']])) $err[] = 'Username sudah dipakai.';
    if (!$err) {
        try {
            q("INSERT INTO users (nama, username, password, role, no_hp, alamat) VALUES (?, ?, ?, 'pasien', ?, ?)",
              'sssss', [$v['nama'], $v['username'], password_hash($pw, PASSWORD_DEFAULT), $v['no_hp'], $v['alamat']]);
            flash('success', 'Registrasi berhasil. Silakan masuk.');
            redirect('login.php');
        } catch (mysqli_sql_exception $e) {
            $msg = handle_db_exception($e, 'Registrasi gagal karena kesalahan database. Silakan coba lagi.');
            $err[] = ((int)$e->getCode() === 1062) ? 'Username sudah dipakai.' : $msg;
        }
    }
}
$pageTitle = 'Registrasi Pasien';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-split">
    <div class="auth-aside">
        <p class="eyebrow">MediSync</p>
        <h2>Bergabung sebagai pasien.</h2>
        <p class="mb-0">Buat akun untuk mendaftar kunjungan dan memantau hasil pemeriksaan Anda.</p>
        <ul>
            <li><i class="bi bi-check2"></i>Tanpa biaya registrasi akun</li>
            <li><i class="bi bi-check2"></i>Pilih dokter dan jadwal sendiri</li>
            <li><i class="bi bi-check2"></i>Batalkan kunjungan kapan saja</li>
        </ul>
    </div>
    <div class="auth-form">
        <h3>Registrasi Pasien</h3>
        <p class="text-muted mb-4">Lengkapi data berikut untuk membuat akun.</p>
        <?php if ($err): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($err as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label">Nama Lengkap</label>
                <input type="text" name="nama" class="form-control" required maxlength="100" value="<?= e($v['nama']) ?>"><div class="invalid-feedback">Nama wajib diisi.</div></div>
            <div class="mb-3"><label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required maxlength="30" pattern="[A-Za-z0-9_.]{4,30}" value="<?= e($v['username']) ?>"><div class="invalid-feedback">4-30 karakter: huruf, angka, titik, underscore.</div></div>
            <div class="row">
                <div class="col-md-6 mb-3"><label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required minlength="6" maxlength="72"><div class="invalid-feedback">Minimal 6 karakter.</div></div>
                <div class="col-md-6 mb-3"><label class="form-label">Konfirmasi Password</label>
                    <input type="password" name="konfirmasi" class="form-control" required maxlength="72"><div class="invalid-feedback">Harus sama dengan password.</div></div>
            </div>
            <div class="mb-3"><label class="form-label">No. HP</label>
                <input type="text" name="no_hp" class="form-control" maxlength="20" pattern="[0-9+]{8,15}" value="<?= e($v['no_hp']) ?>"><div class="invalid-feedback">Gunakan 8-15 digit angka.</div></div>
            <div class="mb-4"><label class="form-label">Alamat</label>
                <textarea name="alamat" class="form-control" rows="2" maxlength="255"><?= e($v['alamat']) ?></textarea></div>
            <button class="btn btn-primary w-100">Buat Akun</button>
        </form>
        <p class="text-center text-muted mt-4 mb-0">Sudah punya akun? <a href="<?= url('login.php') ?>">Masuk</a></p>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
