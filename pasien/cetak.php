<?php
require_once __DIR__ . '/../includes/functions.php';
require_login('pasien');
$u = user();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    flash('danger', 'ID kunjungan tidak valid.');
    redirect('pasien/riwayat.php');
}

$visit = one(
    "SELECT k.id, k.tanggal_kunjungan, k.keluhan, k.diagnosa, k.resep_obat, k.status,
            p.nama AS pasien_nama, p.no_hp AS pasien_hp, p.alamat AS pasien_alamat,
            d.nama AS dokter_nama, d.spesialisasi AS dokter_spesialisasi,
            j.hari, j.jam_mulai, j.jam_selesai
     FROM kunjungan k
     JOIN users p ON p.id = k.pasien_id
     JOIN users d ON d.id = k.dokter_id
     JOIN jadwal_praktik j ON j.id = k.jadwal_id
     WHERE k.id = ? AND k.pasien_id = ?",
    'ii',
    [(int)$id, (int)$u['id']]
);

if (!$visit) {
    flash('danger', 'Data kunjungan tidak ditemukan.');
    redirect('pasien/riwayat.php');
}

if ($visit['status'] !== 'Selesai') {
    flash('danger', 'Ringkasan dan resep hanya dapat dicetak untuk kunjungan yang berstatus Selesai.');
    redirect('pasien/riwayat.php');
}

$tz = new DateTimeZone('Asia/Jakarta');
$printedAt = (new DateTimeImmutable('now', $tz))->format('d-m-Y H:i') . ' WIB';
$noKunjungan = '#' . str_pad((string)$visit['id'], 5, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ringkasan Kunjungan <?= e($noKunjungan) ?> - MediSync</title>
    <link rel="icon" href="<?= url('assets/images/icon.png') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        @page { size: A4; margin: 14mm; }
        body {
            background: #f8f9fa;
            color: #111827;
            font-size: 0.95rem;
        }
        .print-wrap {
            max-width: 820px;
            margin: 1.5rem auto;
            padding: 0 0.75rem;
        }
        .print-sheet {
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: 0.5rem;
            padding: 2rem;
        }
        .doc-kop {
            border-bottom: 2px solid #0d6efd;
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
        }
        .rx-box {
            border: 1px solid #ced4da;
            border-left: 4px solid #0d6efd;
            border-radius: 0.375rem;
            padding: 1rem 1.25rem;
            background: #f8fbff;
        }
        .section-label {
            font-size: 0.78rem;
            font-weight: 600;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #6c757d;
            margin-bottom: 0.35rem;
        }
        @media print {
            body {
                background: #fff !important;
                color: #000 !important;
            }
            .print-wrap {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .print-sheet,
            .card,
            .rx-box {
                border-color: #adb5bd !important;
                box-shadow: none !important;
                background: #fff !important;
                color: #000 !important;
            }
            .print-sheet {
                border: 0 !important;
                padding: 0 !important;
            }
        }
    </style>
</head>
<body>
<div class="print-wrap">
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3 d-print-none">
        <a href="<?= url('pasien/riwayat.php') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Kembali ke Riwayat
        </a>
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
            <i class="bi bi-printer"></i> Cetak / Simpan PDF
        </button>
    </div>

    <div class="print-sheet">
        <div class="doc-kop d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <h3 class="mb-0 fw-bold text-primary">MediSync</h3>
                <div class="text-muted small">Layanan Kesehatan Rawat Jalan &middot; Jl. Kesehatan No. 10, Surabaya</div>
                <h5 class="mt-3 mb-0 fw-semibold">Ringkasan Kunjungan &amp; Resep Dokter</h5>
            </div>
            <div class="text-sm-end small">
                <div><span class="text-muted">No. Kunjungan:</span> <strong><?= e($noKunjungan) ?></strong></div>
                <div><span class="text-muted">Tanggal Cetak:</span> <?= e($printedAt) ?></div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="section-label">Informasi Pasien</div>
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td class="text-muted ps-0" style="width: 110px;">Nama</td>
                                <td class="fw-semibold"><?= e($visit['pasien_nama']) ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted ps-0">No. HP</td>
                                <td><?= e($visit['pasien_hp'] ?: '-') ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted ps-0 align-top">Alamat</td>
                                <td><?= $visit['pasien_alamat'] ? nl2br(e($visit['pasien_alamat'])) : '-' ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="section-label">Informasi Kunjungan &amp; Dokter</div>
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td class="text-muted ps-0" style="width: 120px;">Tanggal</td>
                                <td class="fw-semibold"><?= e(tgl($visit['tanggal_kunjungan'])) ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted ps-0">Jadwal</td>
                                <td><?= e($visit['hari']) ?>, <?= e(jam($visit['jam_mulai'])) ?> - <?= e(jam($visit['jam_selesai'])) ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted ps-0">Dokter</td>
                                <td class="fw-semibold"><?= e($visit['dokter_nama']) ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted ps-0">Spesialisasi</td>
                                <td><?= e($visit['dokter_spesialisasi'] ?: '-') ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted ps-0">Status</td>
                                <td><span class="badge text-bg-success"><?= e($visit['status']) ?></span></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="mb-3">
            <div class="section-label">Keluhan Pasien</div>
            <div class="border rounded p-3"><?= nl2br(e($visit['keluhan'])) ?></div>
        </div>

        <div class="mb-3">
            <div class="section-label">Diagnosa Dokter</div>
            <div class="border rounded p-3">
                <?= ($visit['diagnosa'] !== null && trim($visit['diagnosa']) !== '') ? nl2br(e($visit['diagnosa'])) : '-' ?>
            </div>
        </div>

        <div class="mb-4">
            <div class="section-label">Resep &amp; Catatan Obat</div>
            <div class="rx-box">
                <?= ($visit['resep_obat'] !== null && trim($visit['resep_obat']) !== '') ? nl2br(e($visit['resep_obat'])) : '-' ?>
            </div>
        </div>

        <div class="d-flex justify-content-end mt-5 pt-2">
            <div class="text-center" style="min-width: 220px;">
                <div class="small text-muted">Surabaya, <?= e(tgl($visit['tanggal_kunjungan'])) ?></div>
                <div class="small text-muted mb-5">Dokter Pemeriksa</div>
                <div class="fw-semibold border-top pt-2"><?= e($visit['dokter_nama']) ?></div>
                <div class="small text-muted"><?= e($visit['dokter_spesialisasi'] ?: '-') ?></div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
