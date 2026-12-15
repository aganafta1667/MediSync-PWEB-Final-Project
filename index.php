<?php
require_once __DIR__ . '/includes/functions.php';

$nDokter = one("SELECT COUNT(*) n FROM users WHERE role = 'dokter'")['n'];
$nJadwal = one("SELECT COUNT(*) n FROM jadwal_praktik")['n'];

$rows = all("SELECT d.id, d.nama, d.spesialisasi, j.hari, j.jam_mulai, j.jam_selesai
             FROM users d LEFT JOIN jadwal_praktik j ON j.dokter_id = d.id
             WHERE d.role = 'dokter'
             ORDER BY d.nama, FIELD(j.hari," . HARI_SQL . "), j.jam_mulai");
$dokter = [];
foreach ($rows as $r) {
    $dokter[$r['id']]['nama'] = $r['nama'];
    $dokter[$r['id']]['spes'] = $r['spesialisasi'];
    if ($r['hari']) $dokter[$r['id']]['jadwal'][] = $r;
}

$pageTitle = 'Beranda';
$fullWidth = true;
$publicNav = true;
include __DIR__ . '/includes/header.php';
?>

<!-- Beranda -->
<section class="hero" id="beranda">
    <div class="container">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-7">
                <p class="eyebrow">MediSync &middot; Layanan Rawat Jalan</p>
                <h1>Pelayanan klinik yang tertata, dari pendaftaran hingga hasil pemeriksaan.</h1>
                <p class="lead">Daftarkan kunjungan secara daring, lihat jadwal praktik dokter, dan akses kembali diagnosa serta resep Anda kapan saja melalui satu sistem terpadu.</p>
                <div class="d-grid d-sm-flex flex-wrap gap-2">
                    <?php if (user()): ?>
                        <a href="<?= url('dashboard.php') ?>" class="btn btn-on-dark btn-lg">Buka Dashboard</a>
                    <?php else: ?>
                        <a href="<?= url('register.php') ?>" class="btn btn-on-dark btn-lg">Daftar sebagai Pasien</a>
                        <a href="<?= url('login.php') ?>" class="btn btn-ghost btn-lg">Masuk</a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="info-panel">
                    <h5>Informasi Layanan</h5>
                    <div class="info-row"><i class="bi bi-clock"></i><div><small>Jam Operasional</small>Senin &ndash; Sabtu, 08.00 &ndash; 17.00 WIB</div></div>
                    <div class="info-row"><i class="bi bi-geo-alt"></i><div><small>Alamat</small>Jl. Kesehatan No. 10, Surabaya</div></div>
                    <div class="info-row"><i class="bi bi-telephone"></i><div><small>Telepon</small>(031) 555-0123</div></div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="stat-strip">
    <div class="container"><div class="row g-0">
        <div class="col-12 col-sm-4 stat-col"><div class="item"><div class="num"><?= (int)$nDokter ?></div><div class="lbl">Dokter</div></div></div>
        <div class="col-12 col-sm-4 stat-col"><div class="item"><div class="num"><?= (int)$nJadwal ?></div><div class="lbl">Sesi Praktik / Minggu</div></div></div>
        <div class="col-12 col-sm-4 stat-col"><div class="item"><div class="num">6</div><div class="lbl">Hari Layanan</div></div></div>
    </div></div>
</section>

<!-- Tentang -->
<section class="section" id="tentang">
    <div class="container"><div class="row g-4 g-lg-5 align-items-start">
        <div class="col-lg-6">
            <p class="eyebrow">Tentang Kami</p>
            <h2 class="mb-3">Sistem informasi untuk pelayanan yang lebih teratur.</h2>
            <p class="text-muted">MediSync adalah aplikasi web manajemen klinik yang menghubungkan pasien, dokter, dan administrator dalam satu alur kerja. Pasien tidak perlu antre hanya untuk mendaftar, dokter memperoleh daftar kunjungan yang rapi, dan seluruh catatan pemeriksaan tersimpan dalam satu basis data.</p>
        </div>
        <div class="col-lg-6">
            <ul class="check-list">
                <li><i class="bi bi-check2"></i>Pendaftaran kunjungan daring dengan pilihan dokter dan jadwal</li>
                <li><i class="bi bi-check2"></i>Jadwal praktik dokter yang transparan dan dapat dicari</li>
                <li><i class="bi bi-check2"></i>Diagnosa dan resep obat dapat dilihat kembali pada riwayat kunjungan</li>
                <li><i class="bi bi-check2"></i>Kata sandi terenkripsi dan akses data sesuai peran pengguna</li>
            </ul>
        </div>
    </div></div>
</section>

<!-- Layanan -->
<section class="section section-alt" id="layanan">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Layanan Sistem</p>
            <h2>Dirancang untuk setiap peran di klinik.</h2>
            <p>Setiap pengguna memperoleh tampilan dan hak akses yang sesuai dengan tugasnya.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4"><div class="role-card">
                <h3>Pasien</h3>
                <ul><li>Registrasi akun secara mandiri</li><li>Melihat jadwal dan spesialisasi dokter</li><li>Mendaftar dan membatalkan kunjungan</li><li>Membaca diagnosa dan resep obat</li></ul>
            </div></div>
            <div class="col-md-4"><div class="role-card">
                <h3>Dokter</h3>
                <ul><li>Ringkasan jadwal praktik pribadi</li><li>Daftar pasien yang mendaftar</li><li>Pencarian data kunjungan</li><li>Pengisian diagnosa dan resep obat</li></ul>
            </div></div>
            <div class="col-md-4"><div class="role-card">
                <h3>Administrator</h3>
                <ul><li>Pengelolaan data dokter dan pasien</li><li>Pengaturan jadwal praktik</li><li>Pemantauan seluruh kunjungan</li><li>Ringkasan statistik klinik</li></ul>
            </div></div>
        </div>
    </div>
</section>

<!-- Alur -->
<section class="section" id="alur">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Alur Pendaftaran</p>
            <h2>Empat langkah menuju pemeriksaan.</h2>
        </div>
        <div class="row g-4">
            <div class="col-sm-6 col-lg-3"><div class="step"><div class="no">01</div><h4>Buat Akun</h4><p>Daftar sebagai pasien dengan data diri yang singkat, lalu masuk ke sistem.</p></div></div>
            <div class="col-sm-6 col-lg-3"><div class="step"><div class="no">02</div><h4>Pilih Dokter</h4><p>Tentukan dokter, jadwal praktik, dan tanggal kunjungan yang sesuai.</p></div></div>
            <div class="col-sm-6 col-lg-3"><div class="step"><div class="no">03</div><h4>Datang &amp; Diperiksa</h4><p>Hadir pada tanggal yang dipilih dan jalani pemeriksaan oleh dokter.</p></div></div>
            <div class="col-sm-6 col-lg-3"><div class="step"><div class="no">04</div><h4>Lihat Hasil</h4><p>Diagnosa dan resep obat tersedia pada halaman riwayat kunjungan Anda.</p></div></div>
        </div>
    </div>
</section>

<!-- Dokter -->
<section class="section section-alt" id="dokter">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div class="section-head mb-0">
                <p class="eyebrow">Tim Dokter</p>
                <h2 class="mb-0">Jadwal praktik dokter.</h2>
            </div>
            <a href="<?= url(user() ? 'pasien/daftar.php' : 'login.php') ?>" class="btn btn-outline-primary"><?= user() ? 'Daftar Kunjungan' : 'Masuk untuk Mendaftar' ?></a>
        </div>
        <div class="row g-3 g-md-4">
            <?php foreach ($dokter as $d): ?>
            <div class="col-12 col-md-6 col-lg-4"><div class="doc-card">
                <h3><?= e($d['nama']) ?></h3>
                <div class="spes"><?= e($d['spes']) ?></div>
                <?php if (!empty($d['jadwal'])): foreach ($d['jadwal'] as $j): ?>
                    <div class="slot"><span><?= e($j['hari']) ?></span><span><?= e(jam($j['jam_mulai'])) ?> &ndash; <?= e(jam($j['jam_selesai'])) ?></span></div>
                <?php endforeach; else: ?><div class="slot"><span class="text-muted">Jadwal belum tersedia</span></div><?php endif; ?>
            </div></div>
            <?php endforeach; if (!$dokter): ?><div class="col-12"><div class="alert alert-secondary mb-0">Data dokter belum tersedia.</div></div><?php endif; ?>
        </div>
    </div>
</section>

<!-- Kontak -->
<section class="section" id="kontak">
    <div class="container"><div class="row g-4 g-lg-5">
        <div class="col-lg-5">
            <p class="eyebrow">Kontak</p>
            <h2 class="mb-3">Hubungi kami.</h2>
            <p class="text-muted mb-0">Untuk kondisi gawat darurat, segera hubungi layanan darurat di nomor <strong>119</strong> atau <strong>112</strong>.</p>
        </div>
        <div class="col-lg-7">
            <ul class="check-list">
                <li><i class="bi bi-geo-alt"></i><span>Jl. Kesehatan No. 10, Surabaya</span></li>
                <li><i class="bi bi-telephone"></i><span>(031) 555-0123</span></li>
                <li><i class="bi bi-envelope"></i><span>info@kliniksehat.id</span></li>
                <li><i class="bi bi-clock"></i><span>Senin &ndash; Sabtu, 08.00 &ndash; 17.00 WIB</span></li>
            </ul>
        </div>
    </div></div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
