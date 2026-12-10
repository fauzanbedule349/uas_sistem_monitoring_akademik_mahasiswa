
<?php
session_start();
require_once "config/koneksi.php";

// Proteksi halaman
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

// Mengambil statistik
function totalData($conn, $table) {
    $query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM `$table`");
    $data = mysqli_fetch_assoc($query);
    return $data['total'];
}

$totalMahasiswa = totalData($conn, "mahasiswa");
$totalProdi = totalData($conn, "program_studi");
$totalMatkul = totalData($conn, "mata_kuliah");
$totalNilai = totalData($conn, "nilai");

// Grafik mahasiswa per program studi
$queryProdi = mysqli_query($conn, "
    SELECT p.nama_prodi, COUNT(m.id_mahasiswa) AS total
    FROM program_studi p
    LEFT JOIN mahasiswa m ON p.id_prodi = m.id_prodi
    GROUP BY p.id_prodi, p.nama_prodi
");

$labelProdi = [];
$dataProdi = [];

while ($row = mysqli_fetch_assoc($queryProdi)) {
    $labelProdi[] = $row['nama_prodi'];
    $dataProdi[] = (int) $row['total'];
}

// Grafik status mahasiswa
$queryStatus = mysqli_query($conn, "
    SELECT status, COUNT(*) AS total
    FROM mahasiswa
    GROUP BY status
");

$labelStatus = [];
$dataStatus = [];

while ($row = mysqli_fetch_assoc($queryStatus)) {
    $labelStatus[] = $row['status'];
    $dataStatus[] = (int) $row['total'];
}

// Grafik rata-rata nilai per semester
$querySemester = mysqli_query($conn, "
    SELECT semester, AVG(nilai_angka) AS rata_rata
    FROM nilai
    GROUP BY semester
    ORDER BY semester ASC
");

$labelSemester = [];
$dataSemester = [];

while ($row = mysqli_fetch_assoc($querySemester)) {
    $labelSemester[] = "Semester " . $row['semester'];
    $dataSemester[] = round((float) $row['rata_rata'], 2);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Monitoring Akademik</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        body {
            background: #f5f7fb;
            font-family: Arial, sans-serif;
        }

        .sidebar {
            width: 250px;
            min-height: 100vh;
            background: #172554;
            position: fixed;
            top: 0;
            left: 0;
            padding: 25px 15px;
            color: white;
        }

        .brand {
            font-size: 19px;
            font-weight: bold;
            padding: 0 12px;
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: #cbd5e1;
            text-decoration: none;
            padding: 12px 15px;
            margin-bottom: 7px;
            border-radius: 8px;
            transition: .2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #2563eb;
            color: white;
        }

        .sidebar a i {
            margin-right: 10px;
        }

        .main-content {
            margin-left: 250px;
            padding: 25px;
        }

        .navbar-custom {
            background: white;
            padding: 18px 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,.04);
        }

        .stat-card {
            background: white;
            border: none;
            border-radius: 12px;
            padding: 22px;
            box-shadow: 0 2px 10px rgba(0,0,0,.04);
            height: 100%;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 10px;
            font-size: 23px;
        }

        .chart-card {
            background: white;
            border: none;
            border-radius: 12px;
            padding: 22px;
            box-shadow: 0 2px 10px rgba(0,0,0,.04);
            height: 100%;
        }

        .chart-container {
            position: relative;
            height: 300px;
        }

        @media (max-width: 768px) {
            .sidebar {
                position: relative;
                width: 100%;
                min-height: auto;
            }

            .main-content {
                margin-left: 0;
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <div class="brand">
        <i class="bi bi-mortarboard-fill"></i>
        Academic Monitoring
    </div>

    <small class="text-uppercase text-secondary px-3">Menu Utama</small>

    <a href="dashboard.php" class="active">
        <i class="bi bi-grid"></i> Dashboard
    </a>

    <a href="pages/mahasiswa.php">
        <i class="bi bi-people"></i> Data Mahasiswa
    </a>

    <a href="pages/program_studi.php">
        <i class="bi bi-diagram-3"></i> Program Studi
    </a>

    <a href="pages/mata_kuliah.php">
        <i class="bi bi-book"></i> Mata Kuliah
    </a>

    <a href="pages/nilai.php">
        <i class="bi bi-clipboard-data"></i> Data Nilai
    </a>

    <a href="pages/laporan.php">
        <i class="bi bi-file-earmark-bar-graph"></i> Laporan Akademik
    </a>

    <hr class="border-secondary">

    <a href="logout.php" onclick="return confirm('Yakin ingin logout?')">
        <i class="bi bi-box-arrow-right"></i> Logout
    </a>
</div>

<!-- MAIN CONTENT -->
<div class="main-content">

    <!-- NAVBAR -->
    <div class="navbar-custom d-flex justify-content-between align-items-center">
        <div>
            <h5 class="fw-bold mb-1">Dashboard</h5>
            <small class="text-secondary">Sistem Monitoring Akademik Mahasiswa</small>
        </div>

        <div>
            <i class="bi bi-person-circle fs-4 text-primary"></i>
            <span class="fw-semibold ms-2">
                <?= htmlspecialchars($_SESSION['username']) ?>
            </span>
        </div>
    </div>

    <!-- WELCOME -->
    <div class="mb-4">
        <h4 class="fw-bold">Selamat Datang, Admin! 👋</h4>
        <p class="text-secondary">
            Berikut ringkasan informasi akademik mahasiswa.
        </p>
    </div>

    <!-- STATISTIK -->
    <div class="row g-3 mb-4">

        <div class="col-md-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-secondary mb-2">Total Mahasiswa</p>
                        <h3 class="fw-bold"><?= $totalMahasiswa ?></h3>
                    </div>
                    <div class="stat-icon bg-primary-subtle text-primary">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-secondary mb-2">Program Studi</p>
                        <h3 class="fw-bold"><?= $totalProdi ?></h3>
                    </div>
                    <div class="stat-icon bg-success-subtle text-success">
                        <i class="bi bi-diagram-3-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-secondary mb-2">Mata Kuliah</p>
                        <h3 class="fw-bold"><?= $totalMatkul ?></h3>
                    </div>
                    <div class="stat-icon bg-warning-subtle text-warning">
                        <i class="bi bi-book-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-secondary mb-2">Total Data Nilai</p>
                        <h3 class="fw-bold"><?= $totalNilai ?></h3>
                    </div>
                    <div class="stat-icon bg-danger-subtle text-danger">
                        <i class="bi bi-clipboard-data-fill"></i>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- GRAFIK -->
    <div class="row g-3">

        <!-- Grafik mahasiswa per prodi -->
        <div class="col-lg-8">
            <div class="chart-card">
                <h6 class="fw-bold mb-3">Mahasiswa per Program Studi</h6>
                <div class="chart-container">
                    <canvas id="chartProdi"></canvas>
                </div>
            </div>
        </div>

        <!-- Grafik status mahasiswa -->
        <div class="col-lg-4">
            <div class="chart-card">
                <h6 class="fw-bold mb-3">Status Mahasiswa</h6>
                <div class="chart-container">
                    <canvas id="chartStatus"></canvas>
                </div>
            </div>
        </div>

        <!-- Grafik rata-rata nilai -->
        <div class="col-12">
            <div class="chart-card">
                <h6 class="fw-bold mb-3">Rata-rata Nilai per Semester</h6>
                <div class="chart-container">
                    <canvas id="chartSemester"></canvas>
                </div>
            </div>
        </div>

    </div>

    <footer class="text-center text-secondary mt-4 small">
        © 2026 Sistem Monitoring Akademik Mahasiswa
    </footer>

</div>

<!-- JAVASCRIPT CHART.JS -->
<script>
    // Data dari database PHP
    const labelProdi = <?= json_encode($labelProdi) ?>;
    const dataProdi = <?= json_encode($dataProdi) ?>;

    const labelStatus = <?= json_encode($labelStatus) ?>;
    const dataStatus = <?= json_encode($dataStatus) ?>;

    const labelSemester = <?= json_encode($labelSemester) ?>;
    const dataSemester = <?= json_encode($dataSemester) ?>;

    // Grafik mahasiswa per program studi
    new Chart(document.getElementById('chartProdi'), {
        type: 'bar',
        data: {
            labels: labelProdi,
            datasets: [{
                label: 'Jumlah Mahasiswa',
                data: dataProdi,
                backgroundColor: '#3b82f6',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    });

    // Grafik status mahasiswa
    new Chart(document.getElementById('chartStatus'), {
        type: 'pie',
        data: {
            labels: labelStatus,
            datasets: [{
                data: dataStatus,
                backgroundColor: [
                    '#22c55e',
                    '#f59e0b',
                    '#ef4444'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Grafik rata-rata nilai per semester
    new Chart(document.getElementById('chartSemester'), {
        type: 'line',
        data: {
            labels: labelSemester,
            datasets: [{
                label: 'Rata-rata Nilai',
                data: dataSemester,
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.12)',
                fill: true,
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
</script>

</body>
</html>
