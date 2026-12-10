
<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$pesan = "";

// TAMBAH
if (isset($_POST['tambah'])) {
    $kode = trim($_POST['kode_matkul']);
    $nama = trim($_POST['nama_matkul']);
    $sks = (int) $_POST['sks'];

    $stmt = mysqli_prepare($conn, "
        INSERT INTO mata_kuliah (kode_matkul, nama_matkul, sks)
        VALUES (?, ?, ?)
    ");
    mysqli_stmt_bind_param($stmt, "ssi", $kode, $nama, $sks);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: mata_kuliah.php?pesan=tambah");
        exit;
    } else {
        $pesan = "Gagal menambahkan mata kuliah. Periksa apakah kode sudah digunakan.";
    }
}

// UPDATE
if (isset($_POST['update'])) {
    $id = (int) $_POST['id_matkul'];
    $kode = trim($_POST['kode_matkul']);
    $nama = trim($_POST['nama_matkul']);
    $sks = (int) $_POST['sks'];

    $stmt = mysqli_prepare($conn, "
        UPDATE mata_kuliah
        SET kode_matkul=?, nama_matkul=?, sks=?
        WHERE id_matkul=?
    ");
    mysqli_stmt_bind_param($stmt, "ssii", $kode, $nama, $sks, $id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: mata_kuliah.php?pesan=update");
        exit;
    } else {
        $pesan = "Gagal memperbarui mata kuliah. Periksa kode mata kuliah.";
    }
}

// HAPUS
if (isset($_POST['hapus'])) {
    $id = (int) $_POST['id_matkul'];

    $stmt = mysqli_prepare($conn, "
        DELETE FROM mata_kuliah WHERE id_matkul=?
    ");
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: mata_kuliah.php?pesan=hapus");
        exit;
    } else {
        $pesan = "Mata kuliah tidak dapat dihapus karena masih digunakan dalam data nilai.";
    }
}

// DATA EDIT
$editData = null;

if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];

    $stmt = mysqli_prepare($conn, "
        SELECT * FROM mata_kuliah WHERE id_matkul=?
    ");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $editData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

// PENCARIAN
$cari = trim($_GET['cari'] ?? "");

$stmt = mysqli_prepare($conn, "
    SELECT * FROM mata_kuliah
    WHERE kode_matkul LIKE ? OR nama_matkul LIKE ?
    ORDER BY id_matkul DESC
");

$keyword = "%".$cari."%";
mysqli_stmt_bind_param($stmt, "ss", $keyword, $keyword);
mysqli_stmt_execute($stmt);

$dataMatkul = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Mata Kuliah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body class="bg-light">
<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">Data Mata Kuliah</h3>
            <p class="text-secondary mb-0">Kelola daftar mata kuliah.</p>
        </div>
        <a href="../dashboard.php" class="btn btn-outline-primary">
            <i class="bi bi-arrow-left"></i> Dashboard
        </a>
    </div>

    <?php if (isset($_GET['pesan'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?php
            if ($_GET['pesan'] == "tambah") echo "Mata kuliah berhasil ditambahkan!";
            if ($_GET['pesan'] == "update") echo "Mata kuliah berhasil diperbarui!";
            if ($_GET['pesan'] == "hapus") echo "Mata kuliah berhasil dihapus!";
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($pesan): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <!-- FORM -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">
                <?= $editData ? "Edit Mata Kuliah" : "Tambah Mata Kuliah" ?>
            </h5>

            <form method="POST">
                <?php if ($editData): ?>
                    <input type="hidden" name="id_matkul" value="<?= $editData['id_matkul'] ?>">
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Kode Mata Kuliah</label>
                        <input type="text" name="kode_matkul" class="form-control"
                               maxlength="20" required
                               placeholder="Contoh: IF101"
                               value="<?= htmlspecialchars($editData['kode_matkul'] ?? '') ?>">
                    </div>

                    <div class="col-md-5">
                        <label class="form-label">Nama Mata Kuliah</label>
                        <input type="text" name="nama_matkul" class="form-control"
                               maxlength="100" required
                               placeholder="Nama mata kuliah"
                               value="<?= htmlspecialchars($editData['nama_matkul'] ?? '') ?>">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">SKS</label>
                        <input type="number" name="sks" class="form-control"
                               min="1" max="10" required
                               value="<?= htmlspecialchars($editData['sks'] ?? '3') ?>">
                    </div>

                    <div class="col-12">
                        <?php if ($editData): ?>
                            <button type="submit" name="update" class="btn btn-warning">
                                <i class="bi bi-pencil-square"></i> Simpan Perubahan
                            </button>
                            <a href="mata_kuliah.php" class="btn btn-secondary">Batal</a>
                        <?php else: ?>
                            <button type="submit" name="tambah" class="btn btn-primary">
                                <i class="bi bi-plus-circle"></i> Tambah Mata Kuliah
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- TABEL -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <div class="d-flex justify-content-between flex-wrap gap-3 mb-3">
                <h5 class="fw-bold">Daftar Mata Kuliah</h5>

                <form method="GET" class="d-flex gap-2">
                    <input type="text" name="cari" class="form-control"
                           placeholder="Cari kode atau nama..."
                           value="<?= htmlspecialchars($cari) ?>">
                    <button class="btn btn-primary" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                    <a href="mata_kuliah.php" class="btn btn-secondary">Reset</a>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-primary">
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Nama Mata Kuliah</th>
                            <th>SKS</th>
                            <th width="130">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (mysqli_num_rows($dataMatkul) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($m = mysqli_fetch_assoc($dataMatkul)): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($m['kode_matkul']) ?></td>
                                <td><?= htmlspecialchars($m['nama_matkul']) ?></td>
                                <td><?= $m['sks'] ?></td>
                                <td>
                                    <a href="mata_kuliah.php?edit=<?= $m['id_matkul'] ?>"
                                       class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    <form method="POST" class="d-inline"
                                          onsubmit="return confirm('Yakin ingin menghapus mata kuliah ini?')">
                                        <input type="hidden" name="id_matkul"
                                               value="<?= $m['id_matkul'] ?>">
                                        <button type="submit" name="hapus" class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center text-secondary">
                                Data mata kuliah tidak ditemukan.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <small class="text-secondary">
                Total data: <?= mysqli_num_rows($dataMatkul) ?> mata kuliah
            </small>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
