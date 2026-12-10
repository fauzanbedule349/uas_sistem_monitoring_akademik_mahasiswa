
<?php
session_start();
require_once "../config/koneksi.php";

// Proteksi halaman
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$pesan = "";
$editData = null;

// TAMBAH DATA
if (isset($_POST['tambah'])) {
    $nim = trim($_POST['nim']);
    $nama = trim($_POST['nama']);
    $jk = $_POST['jenis_kelamin'];
    $id_prodi = (int) $_POST['id_prodi'];
    $angkatan = (int) $_POST['angkatan'];
    $status = $_POST['status'];

    $stmt = mysqli_prepare($conn, "
        INSERT INTO mahasiswa
        (nim, nama, jenis_kelamin, id_prodi, angkatan, status)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    mysqli_stmt_bind_param(
        $stmt, "sssiis",
        $nim, $nama, $jk, $id_prodi, $angkatan, $status
    );

    if (mysqli_stmt_execute($stmt)) {
        header("Location: mahasiswa.php?pesan=tambah");
        exit;
    } else {
        $pesan = "Gagal menambahkan data. Pastikan NIM belum digunakan.";
    }
}

// UPDATE DATA
if (isset($_POST['update'])) {
    $id = (int) $_POST['id_mahasiswa'];
    $nim = trim($_POST['nim']);
    $nama = trim($_POST['nama']);
    $jk = $_POST['jenis_kelamin'];
    $id_prodi = (int) $_POST['id_prodi'];
    $angkatan = (int) $_POST['angkatan'];
    $status = $_POST['status'];

    $stmt = mysqli_prepare($conn, "
        UPDATE mahasiswa
        SET nim=?, nama=?, jenis_kelamin=?, id_prodi=?,
            angkatan=?, status=?
        WHERE id_mahasiswa=?
    ");

    mysqli_stmt_bind_param(
        $stmt, "sssiisi",
        $nim, $nama, $jk, $id_prodi, $angkatan, $status, $id
    );

    if (mysqli_stmt_execute($stmt)) {
        header("Location: mahasiswa.php?pesan=update");
        exit;
    } else {
        $pesan = "Gagal mengubah data. Periksa kembali NIM.";
    }
}

// HAPUS DATA
if (isset($_POST['hapus'])) {
    $id = (int) $_POST['id_mahasiswa'];

    $stmt = mysqli_prepare($conn, "
        DELETE FROM mahasiswa WHERE id_mahasiswa=?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: mahasiswa.php?pesan=hapus");
        exit;
    } else {
        $pesan = "Data tidak dapat dihapus karena masih memiliki data nilai.";
    }
}

// AMBIL DATA UNTUK EDIT
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];

    $stmt = mysqli_prepare($conn, "
        SELECT * FROM mahasiswa WHERE id_mahasiswa=?
    ");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $editData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

// DATA PROGRAM STUDI
$prodi = mysqli_query($conn, "
    SELECT * FROM program_studi ORDER BY nama_prodi ASC
");

// PENCARIAN
$cari = trim($_GET['cari'] ?? "");

$stmt = mysqli_prepare($conn, "
    SELECT m.*, p.nama_prodi
    FROM mahasiswa m
    LEFT JOIN program_studi p ON m.id_prodi = p.id_prodi
    WHERE m.nim LIKE ? OR m.nama LIKE ?
    ORDER BY m.id_mahasiswa DESC
");

$keyword = "%".$cari."%";
mysqli_stmt_bind_param($stmt, "ss", $keyword, $keyword);
mysqli_stmt_execute($stmt);
$dataMahasiswa = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Mahasiswa | Academic Monitoring</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body class="bg-light">

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">Data Mahasiswa</h3>
            <p class="text-secondary mb-0">Kelola data mahasiswa akademik.</p>
        </div>

        <a href="../dashboard.php" class="btn btn-outline-primary">
            <i class="bi bi-arrow-left"></i> Dashboard
        </a>
    </div>

    <?php if (isset($_GET['pesan'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?php
            if ($_GET['pesan'] == "tambah") echo "Data mahasiswa berhasil ditambahkan!";
            if ($_GET['pesan'] == "update") echo "Data mahasiswa berhasil diperbarui!";
            if ($_GET['pesan'] == "hapus") echo "Data mahasiswa berhasil dihapus!";
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($pesan): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <!-- FORM TAMBAH / EDIT -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">
                <?= $editData ? "Edit Data Mahasiswa" : "Tambah Mahasiswa" ?>
            </h5>

            <form method="POST">

                <?php if ($editData): ?>
                    <input type="hidden" name="id_mahasiswa"
                           value="<?= $editData['id_mahasiswa'] ?>">
                <?php endif; ?>

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">NIM</label>
                        <input type="text" name="nim" class="form-control"
                               required maxlength="20"
                               value="<?= htmlspecialchars($editData['nim'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Nama Mahasiswa</label>
                        <input type="text" name="nama" class="form-control"
                               required maxlength="100"
                               value="<?= htmlspecialchars($editData['nama'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Jenis Kelamin</label>
                        <select name="jenis_kelamin" class="form-select" required>
                            <option value="">Pilih Jenis Kelamin</option>
                            <option value="L" <?= (($editData['jenis_kelamin'] ?? '') == 'L') ? 'selected' : '' ?>>
                                Laki-laki
                            </option>
                            <option value="P" <?= (($editData['jenis_kelamin'] ?? '') == 'P') ? 'selected' : '' ?>>
                                Perempuan
                            </option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Program Studi</label>
                        <select name="id_prodi" class="form-select" required>
                            <option value="">Pilih Program Studi</option>

                            <?php while ($p = mysqli_fetch_assoc($prodi)): ?>
                                <option value="<?= $p['id_prodi'] ?>"
                                    <?= (($editData['id_prodi'] ?? '') == $p['id_prodi']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['nama_prodi']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Angkatan</label>
                        <input type="number" name="angkatan" class="form-control"
                               min="2000" max="2100" required
                               value="<?= htmlspecialchars($editData['angkatan'] ?? date('Y')) ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Status Mahasiswa</label>
                        <select name="status" class="form-select" required>
                            <?php foreach (['Aktif', 'Cuti', 'Nonaktif'] as $s): ?>
                                <option value="<?= $s ?>"
                                    <?= (($editData['status'] ?? 'Aktif') == $s) ? 'selected' : '' ?>>
                                    <?= $s ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12">
                        <?php if ($editData): ?>
                            <button type="submit" name="update" class="btn btn-warning">
                                <i class="bi bi-pencil-square"></i> Simpan Perubahan
                            </button>
                            <a href="mahasiswa.php" class="btn btn-secondary">Batal</a>
                        <?php else: ?>
                            <button type="submit" name="tambah" class="btn btn-primary">
                                <i class="bi bi-plus-circle"></i> Tambah Mahasiswa
                            </button>
                        <?php endif; ?>
                    </div>

                </div>
            </form>
        </div>
    </div>

    <!-- TABEL MAHASISWA -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <div class="d-flex flex-wrap justify-content-between gap-3 mb-3">
                <h5 class="fw-bold mb-0">Daftar Mahasiswa</h5>

                <form method="GET" class="d-flex gap-2">
                    <input type="text" name="cari" class="form-control"
                           placeholder="Cari NIM atau nama..."
                           value="<?= htmlspecialchars($cari) ?>">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i>
                    </button>
                    <a href="mahasiswa.php" class="btn btn-secondary">Reset</a>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-primary">
                        <tr>
                            <th>No</th>
                            <th>NIM</th>
                            <th>Nama</th>
                            <th>Jenis Kelamin</th>
                            <th>Program Studi</th>
                            <th>Angkatan</th>
                            <th>Status</th>
                            <th width="150">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (mysqli_num_rows($dataMahasiswa) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($m = mysqli_fetch_assoc($dataMahasiswa)): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($m['nim']) ?></td>
                                <td><?= htmlspecialchars($m['nama']) ?></td>
                                <td>
                                    <?= $m['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan' ?>
                                </td>
                                <td><?= htmlspecialchars($m['nama_prodi'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($m['angkatan']) ?></td>
                                <td>
                                    <?php
                                    $warna = 'success';
                                    if ($m['status'] == 'Cuti') $warna = 'warning';
                                    if ($m['status'] == 'Nonaktif') $warna = 'danger';
                                    ?>
                                    <span class="badge bg-<?= $warna ?>">
                                        <?= htmlspecialchars($m['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="mahasiswa.php?edit=<?= $m['id_mahasiswa'] ?>"
                                       class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    <form method="POST" class="d-inline"
                                          onsubmit="return confirm('Yakin ingin menghapus mahasiswa ini?')">
                                        <input type="hidden" name="id_mahasiswa"
                                               value="<?= $m['id_mahasiswa'] ?>">
                                        <button type="submit" name="hapus"
                                                class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-secondary">
                                Data mahasiswa tidak ditemukan.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <small class="text-secondary">
                Total data ditemukan: <?= mysqli_num_rows($dataMahasiswa) ?> mahasiswa
            </small>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
