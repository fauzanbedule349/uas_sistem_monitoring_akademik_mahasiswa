
<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

// FILTER SEMESTER
$semester = $_GET['semester'] ?? '';

if ($semester !== '' && (!ctype_digit($semester) || (int)$semester < 1 || (int)$semester > 14)) {
    $semester = '';
}

// DAFTAR SEMESTER YANG TERSEDIA
$dataSemester = mysqli_query($conn, "
    SELECT DISTINCT semester
    FROM nilai
    ORDER BY semester ASC
");

// QUERY DETAIL LAPORAN
$sql = "
    SELECT n.*, m.nim, m.nama,
           p.nama_prodi,
           mk.kode_matkul, mk.nama_matkul
    FROM nilai n
    JOIN mahasiswa m ON n.id_mahasiswa = m.id_mahasiswa
    LEFT JOIN program_studi p ON m.id_prodi = p.id_prodi
    JOIN mata_kuliah mk ON n.id_matkul = mk.id_matkul
";

if ($semester !== '') {
    $sql .= " WHERE n.semester = ?";
}

$sql .= " ORDER BY m.nama ASC, mk.nama_matkul ASC";

if ($semester !== '') {
    $stmt = mysqli_prepare($conn, $sql);
    $semesterInt = (int) $semester;
    mysqli_stmt_bind_param($stmt, "i", $semesterInt);
    mysqli_stmt_execute($stmt);
    $laporan = mysqli_stmt_get_result($stmt);
} else {
    $laporan = mysqli_query($conn, $sql);
}

// STATISTIK LAPORAN
$sqlStatistik = "
    SELECT
        COUNT(*) AS total_nilai,
        AVG(nilai_angka) AS rata_rata,
        COUNT(DISTINCT id_mahasiswa) AS total_mahasiswa
    FROM nilai
";

if ($semester !== '') {
    $stmtStat = mysqli_prepare($conn, $sqlStatistik . " WHERE semester = ?");
    mysqli_stmt_bind_param($stmtStat, "i", $semesterInt);
    mysqli_stmt_execute($stmtStat);
    $statistik = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtStat));
} else {
    $resultStat = mysqli_query($conn, $sqlStatistik);
    $statistik = mysqli_fetch_assoc($resultStat);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Akademik</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body {
            background: #f5f7fb;
        }

        .card {
            border: none;
            border-radius: 12px;
        }

        .stat-card {
            padding: 22px;
            height: 100%;
            box-shadow: 0 2px 10px rgba(0,0,0,.04);
        }

        @media print {
            body {
                background: white !important;
            }

            .no-print {
                display: none !important;
            }

            .card {
                box-shadow: none !important;
            }

            .container {
                max-width: 100% !important;
            }

            table {
                font-size: 11px;
            }

            h3 {
                font-size: 20px;
            }
        }
    </style>
</head>

<body>

<div class="container py-4">

    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <div>
            <h3 class="fw-bold">Laporan Akademik</h3>
            <p class="text-secondary mb-0">
                Rekapitulasi hasil akademik mahasiswa.
            </p>
        </div>

        <a href="../dashboard.php" class="btn btn-outline-primary">
            <i class="bi bi-arrow-left"></i> Dashboard
        </a>
    </div>

    <!-- JUDUL CETAK -->
    <div class="mb-4">
        <h4 class="fw-bold text-center">LAPORAN MONITORING AKADEMIK MAHASISWA</h4>
        <p class="text-center text-secondary">
            <?= $semester !== '' ? "Semester " . htmlspecialchars($semester) : "Seluruh Semester" ?>
        </p>
    </div>

    <!-- FILTER -->
    <div class="card shadow-sm mb-4 no-print">
        <div class="card-body">
            <form method="GET" class="row align-items-end g-3">

                <div class="col-md-6">
                    <label class="form-label">Filter Semester</label>

                    <select name="semester" class="form-select">
                        <option value="">Semua Semester</option>

                        <?php while ($s = mysqli_fetch_assoc($dataSemester)): ?>
                            <option value="<?= $s['semester'] ?>"
                                <?= ($semester == $s['semester']) ? 'selected' : '' ?>>
                                Semester <?= $s['semester'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-funnel"></i> Tampilkan Laporan
                    </button>

                    <a href="laporan.php" class="btn btn-secondary">
                        Reset
                    </a>

                    <button type="button" onclick="window.print()"
                            class="btn btn-success">
                        <i class="bi bi-printer"></i> Cetak Laporan
                    </button>
                </div>

            </form>
        </div>
    </div>

    <!-- STATISTIK -->
    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card stat-card">
                <p class="text-secondary mb-2">Total Data Nilai</p>
                <h3 class="fw-bold">
                    <?= $statistik['total_nilai'] ?? 0 ?>
                </h3>
                <i class="bi bi-clipboard-data text-primary fs-3"></i>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card stat-card">
                <p class="text-secondary mb-2">Rata-rata Nilai</p>
                <h3 class="fw-bold">
                    <?= $statistik['rata_rata'] !== null
                        ? number_format((float)$statistik['rata_rata'], 2)
                        : '0.00' ?>
                </h3>
                <i class="bi bi-graph-up text-success fs-3"></i>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card stat-card">
                <p class="text-secondary mb-2">Mahasiswa Memiliki Nilai</p>
                <h3 class="fw-bold">
                    <?= $statistik['total_mahasiswa'] ?? 0 ?>
                </h3>
                <i class="bi bi-people text-warning fs-3"></i>
            </div>
        </div>

    </div>

    <!-- TABEL LAPORAN -->
    <div class="card shadow-sm">
        <div class="card-body p-4">

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold">Detail Nilai Akademik</h5>
                <small class="text-secondary">
                    Tanggal cetak: <?= date('d-m-Y') ?>
                </small>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-primary">
                        <tr>
                            <th>No</th>
                            <th>NIM</th>
                            <th>Nama Mahasiswa</th>
                            <th>Program Studi</th>
                            <th>Mata Kuliah</th>
                            <th>Semester</th>
                            <th>Nilai Angka</th>
                            <th>Nilai Huruf</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (mysqli_num_rows($laporan) > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($laporan)): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td><?= htmlspecialchars($row['nim']) ?></td>

                                <td><?= htmlspecialchars($row['nama']) ?></td>

                                <td><?= htmlspecialchars($row['nama_prodi'] ?? '-') ?></td>

                                <td>
                                    <?= htmlspecialchars($row['kode_matkul'] . " - " . $row['nama_matkul']) ?>
                                </td>

                                <td><?= $row['semester'] ?></td>

                                <td><?= number_format((float)$row['nilai_angka'], 2) ?></td>

                                <td>
                                    <span class="badge bg-primary">
                                        <?= htmlspecialchars($row['nilai_huruf']) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="text-center text-secondary">
                                Belum ada data nilai untuk ditampilkan.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>

            <div class="text-end text-secondary">
                Total baris laporan: <?= mysqli_num_rows($laporan) ?> data
            </div>

            <div class="row mt-5">
                <div class="col-md-8"></div>

                <div class="col-md-4 text-center">
                    <p>
                        Dicetak pada <?= date('d F Y') ?>
                    </p>
                    <br><br><br>
                    <p class="fw-bold mb-0">
                        Administrator
                    </p>
                </div>
            </div>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
