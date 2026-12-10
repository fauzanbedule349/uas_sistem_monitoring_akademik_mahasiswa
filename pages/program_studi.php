
<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$pesan = "";

// TAMBAH PROGRAM STUDI
if (isset($_POST['tambah'])) {
    $nama = trim($_POST['nama_prodi']);

    $stmt = mysqli_prepare($conn, "
        INSERT INTO program_studi (nama_prodi) VALUES (?)
    ");

    mysqli_stmt_bind_param($stmt, "s", $nama);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: program_studi.php?pesan=tambah");
        exit;
    } else {
        $pesan = "Gagal menambahkan program studi.";
    }
}

// UPDATE PROGRAM STUDI
if (isset($_POST['update'])) {
    $id = (int) $_POST['id_prodi'];
    $nama = trim($_POST['nama_prodi']);

    $stmt = mysqli_prepare($conn, "
        UPDATE program_studi SET nama_prodi=? WHERE id_prodi=?
    ");

    mysqli_stmt_bind_param($stmt, "si", $nama, $id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: program_studi.php?pesan=update");
        exit;
    } else {
        $pesan = "Gagal memperbarui program studi.";
    }
}

// HAPUS PROGRAM STUDI
if (isset($_POST['hapus'])) {
    $id = (int) $_POST['id_prodi'];

    $stmt = mysqli_prepare($conn, "
        DELETE FROM program_studi WHERE id_prodi=?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: program_studi.php?pesan=hapus");
        exit;
    } else {
        $pesan = "Program studi tidak dapat dihapus karena masih digunakan oleh mahasiswa.";
    }
}

// AMBIL DATA EDIT
$editData = null;

if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];

    $stmt = mysqli_prepare($conn, "
        SELECT * FROM program_studi WHERE id_prodi=?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $editData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

// PENCARIAN
$cari = trim($_GET['cari'] ?? "");

$stmt = mysqli_prepare($conn, "
    SELECT p.*,
    COUNT(m.id_mahasiswa) AS total_mahasiswa
    FROM program_studi p
    LEFT JOIN mahasiswa m ON p.id_prodi = m.id_prodi
    WHERE p.nama_prodi LIKE ?
    GROUP BY p.id_prodi, p.nama_prodi
    ORDER BY p.id_prodi DESC
");

$keyword = "%".$cari."%";

mysqli_stmt_bind_param($stmt, "s", $keyword);
mysqli_stmt_execute($stmt);

$dataProdi = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Program Studi | Academic Monitoring</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body class="bg-light">

<div class="container py-4">

    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">Data Program Studi</h3>
            <p class="text-secondary mb-0">
                Kelola program studi akademik.
            </p>
        </div>

        <a href="../dashboard.php" class="btn btn-outline-primary">
            <i class="bi bi-arrow-left"></i> Dashboard
        </a>
    </div>

    <!-- NOTIFIKASI -->
    <?php if (isset($_GET['pesan'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?php
            if ($_GET['pesan'] == "tambah") echo "Program studi berhasil ditambahkan!";
            if ($_GET['pesan'] == "update") echo "Program studi berhasil diperbarui!";
            if ($_GET['pesan'] == "hapus") echo "Program studi berhasil dihapus!";
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($pesan): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <!-- FORM -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">
                <?= $editData ? "Edit Program Studi" : "Tambah Program Studi" ?>
            </h5>

            <form method="POST">

                <?php if ($editData): ?>
                    <input type="hidden" name="id_prodi"
                           value="<?= $editData['id_prodi'] ?>">
                <?php endif; ?>

                <div class="row align-items-end">

                    <div class="col-md-9 mb-3">
                        <label class="form-label">Nama Program Studi</label>

                        <input type="text"
                               name="nama_prodi"
                               class="form-control"
                               placeholder="Contoh: Teknik Informatika"
                               maxlength="100"
                               required
                               value="<?= htmlspecialchars($editData['nama_prodi'] ?? '') ?>">
                    </div>

                    <div class="col-md-3 mb-3">

                        <?php if ($editData): ?>

                            <button type="submit" name="update"
                                    class="btn btn-warning w-100">
                                <i class="bi bi-pencil-square"></i>
                                Simpan Perubahan
                            </button>

                        <?php else: ?>

                            <button type="submit" name="tambah"
                                    class="btn btn-primary w-100">
                                <i class="bi bi-plus-circle"></i>
                                Tambah Prodi
                            </button>

                        <?php endif; ?>

                    </div>

                </div>

                <?php if ($editData): ?>
                    <a href="program_studi.php" class="btn btn-secondary btn-sm">
                        Batal Edit
                    </a>
                <?php endif; ?>

            </form>

        </div>
    </div>

    <!-- TABEL -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">

                <h5 class="fw-bold mb-0">Daftar Program Studi</h5>

                <form method="GET" class="d-flex gap-2">
                    <input type="text"
                           name="cari"
                           class="form-control"
                           placeholder="Cari program studi..."
                           value="<?= htmlspecialchars($cari) ?>">

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i>
                    </button>

                    <a href="program_studi.php" class="btn btn-secondary">
                        Reset
                    </a>
                </form>

            </div>

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-primary">
                        <tr>
                            <th>No</th>
                            <th>ID Prodi</th>
                            <th>Nama Program Studi</th>
                            <th>Total Mahasiswa</th>
                            <th width="130">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (mysqli_num_rows($dataProdi) > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($p = mysqli_fetch_assoc($dataProdi)): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td><?= $p['id_prodi'] ?></td>

                                <td class="fw-semibold">
                                    <?= htmlspecialchars($p['nama_prodi']) ?>
                                </td>

                                <td>
                                    <span class="badge bg-primary">
                                        <?= $p['total_mahasiswa'] ?> Mahasiswa
                                    </span>
                                </td>

                                <td>

                                    <a href="program_studi.php?edit=<?= $p['id_prodi'] ?>"
                                       class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    <form method="POST"
                                          class="d-inline"
                                          onsubmit="return confirm('Yakin ingin menghapus program studi ini?')">

                                        <input type="hidden"
                                               name="id_prodi"
                                               value="<?= $p['id_prodi'] ?>">

                                        <button type="submit"
                                                name="hapus"
                                                class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>

                                    </form>

                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="text-center text-secondary">
                                Program studi tidak ditemukan.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <small class="text-secondary">
                Total program studi ditemukan:
                <?= mysqli_num_rows($dataProdi) ?> data
            </small>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
