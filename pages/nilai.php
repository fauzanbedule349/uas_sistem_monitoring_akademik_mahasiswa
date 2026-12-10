
<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$pesan = "";

// KONVERSI NILAI ANGKA KE HURUF
function konversiNilai($angka) {
    if ($angka >= 85) return "A";
    if ($angka >= 80) return "AB";
    if ($angka >= 70) return "B";
    if ($angka >= 65) return "BC";
    if ($angka >= 60) return "C";
    if ($angka >= 50) return "D";
    return "E";
}

// TAMBAH NILAI
if (isset($_POST['tambah'])) {
    $id_mahasiswa = (int) $_POST['id_mahasiswa'];
    $id_matkul = (int) $_POST['id_matkul'];
    $semester = (int) $_POST['semester'];
    $angka = (float) $_POST['nilai_angka'];
    $huruf = konversiNilai($angka);

    if ($angka < 0 || $angka > 100) {
        $pesan = "Nilai harus berada antara 0 sampai 100.";
    } else {
        $stmt = mysqli_prepare($conn, "
            INSERT INTO nilai
            (id_mahasiswa, id_matkul, semester, nilai_angka, nilai_huruf)
            VALUES (?, ?, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $stmt, "iiids",
            $id_mahasiswa, $id_matkul, $semester, $angka, $huruf
        );

        if (mysqli_stmt_execute($stmt)) {
            header("Location: nilai.php?pesan=tambah");
            exit;
        } else {
            $pesan = "Gagal menambahkan nilai. Periksa kembali data yang dipilih.";
        }
    }
}

// UPDATE NILAI
if (isset($_POST['update'])) {
    $id = (int) $_POST['id_nilai'];
    $id_mahasiswa = (int) $_POST['id_mahasiswa'];
    $id_matkul = (int) $_POST['id_matkul'];
    $semester = (int) $_POST['semester'];
    $angka = (float) $_POST['nilai_angka'];
    $huruf = konversiNilai($angka);

    if ($angka < 0 || $angka > 100) {
        $pesan = "Nilai harus berada antara 0 sampai 100.";
    } else {
        $stmt = mysqli_prepare($conn, "
            UPDATE nilai
            SET id_mahasiswa=?, id_matkul=?, semester=?,
                nilai_angka=?, nilai_huruf=?
            WHERE id_nilai=?
        ");

        mysqli_stmt_bind_param(
            $stmt, "iiidsi",
            $id_mahasiswa, $id_matkul, $semester, $angka, $huruf, $id
        );

        if (mysqli_stmt_execute($stmt)) {
            header("Location: nilai.php?pesan=update");
            exit;
        } else {
            $pesan = "Gagal memperbarui nilai.";
        }
    }
}

// HAPUS NILAI
if (isset($_POST['hapus'])) {
    $id = (int) $_POST['id_nilai'];

    $stmt = mysqli_prepare($conn, "
        DELETE FROM nilai WHERE id_nilai=?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: nilai.php?pesan=hapus");
        exit;
    } else {
        $pesan = "Gagal menghapus data nilai.";
    }
}

// AMBIL DATA EDIT
$editData = null;

if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];

    $stmt = mysqli_prepare($conn, "
        SELECT * FROM nilai WHERE id_nilai=?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $editData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

// DROPDOWN MAHASISWA
$dataMahasiswa = mysqli_query($conn, "
    SELECT id_mahasiswa, nim, nama
    FROM mahasiswa
    ORDER BY nama ASC
");

// DROPDOWN MATA KULIAH
$dataMatkul = mysqli_query($conn, "
    SELECT id_matkul, kode_matkul, nama_matkul
    FROM mata_kuliah
    ORDER BY nama_matkul ASC
");

// PENCARIAN
$cari = trim($_GET['cari'] ?? "");

$stmt = mysqli_prepare($conn, "
    SELECT n.*, m.nim, m.nama,
           mk.kode_matkul, mk.nama_matkul
    FROM nilai n
    JOIN mahasiswa m ON n.id_mahasiswa = m.id_mahasiswa
    JOIN mata_kuliah mk ON n.id_matkul = mk.id_matkul
    WHERE m.nim LIKE ?
       OR m.nama LIKE ?
       OR mk.nama_matkul LIKE ?
    ORDER BY n.id_nilai DESC
");

$keyword = "%".$cari."%";

mysqli_stmt_bind_param($stmt, "sss", $keyword, $keyword, $keyword);
mysqli_stmt_execute($stmt);

$daftarNilai = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Nilai Akademik</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body class="bg-light">

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">Data Nilai Mahasiswa</h3>
            <p class="text-secondary mb-0">Kelola nilai akademik mahasiswa.</p>
        </div>

        <a href="../dashboard.php" class="btn btn-outline-primary">
            <i class="bi bi-arrow-left"></i> Dashboard
        </a>
    </div>

    <!-- NOTIFIKASI -->
    <?php if (isset($_GET['pesan'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?php
            if ($_GET['pesan'] == "tambah") echo "Nilai berhasil ditambahkan!";
            if ($_GET['pesan'] == "update") echo "Nilai berhasil diperbarui!";
            if ($_GET['pesan'] == "hapus") echo "Nilai berhasil dihapus!";
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($pesan): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <!-- FORM NILAI -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">
                <?= $editData ? "Edit Data Nilai" : "Tambah Data Nilai" ?>
            </h5>

            <form method="POST">

                <?php if ($editData): ?>
                    <input type="hidden" name="id_nilai"
                           value="<?= $editData['id_nilai'] ?>">
                <?php endif; ?>

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Mahasiswa</label>

                        <select name="id_mahasiswa" class="form-select" required>
                            <option value="">Pilih Mahasiswa</option>

                            <?php while ($m = mysqli_fetch_assoc($dataMahasiswa)): ?>
                                <option value="<?= $m['id_mahasiswa'] ?>"
                                    <?= (($editData['id_mahasiswa'] ?? '') == $m['id_mahasiswa']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($m['nim'] . " - " . $m['nama']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Mata Kuliah</label>

                        <select name="id_matkul" class="form-select" required>
                            <option value="">Pilih Mata Kuliah</option>

                            <?php while ($mk = mysqli_fetch_assoc($dataMatkul)): ?>
                                <option value="<?= $mk['id_matkul'] ?>"
                                    <?= (($editData['id_matkul'] ?? '') == $mk['id_matkul']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($mk['kode_matkul'] . " - " . $mk['nama_matkul']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Semester</label>

                        <select name="semester" class="form-select" required>
                            <option value="">Pilih Semester</option>

                            <?php for ($i = 1; $i <= 14; $i++): ?>
                                <option value="<?= $i ?>"
                                    <?= (($editData['semester'] ?? '') == $i) ? 'selected' : '' ?>>
                                    Semester <?= $i ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Nilai Angka</label>

                        <input type="number"
                               name="nilai_angka"
                               id="nilaiAngka"
                               class="form-control"
                               min="0" max="100" step="0.01"
                               required
                               value="<?= htmlspecialchars($editData['nilai_angka'] ?? '') ?>"
                               oninput="hitungHuruf()">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Nilai Huruf Otomatis</label>

                        <input type="text"
                               id="nilaiHuruf"
                               class="form-control"
                               readonly
                               placeholder="Hasil nilai huruf">
                    </div>

                    <div class="col-12">
                        <?php if ($editData): ?>
                            <button type="submit" name="update" class="btn btn-warning">
                                <i class="bi bi-pencil-square"></i> Simpan Perubahan
                            </button>

                            <a href="nilai.php" class="btn btn-secondary">Batal</a>
                        <?php else: ?>
                            <button type="submit" name="tambah" class="btn btn-primary">
                                <i class="bi bi-plus-circle"></i> Simpan Nilai
                            </button>
                        <?php endif; ?>
                    </div>

                </div>
            </form>
        </div>
    </div>

    <!-- TABEL NILAI -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <div class="d-flex justify-content-between flex-wrap gap-3 mb-3">
                <h5 class="fw-bold">Daftar Nilai Mahasiswa</h5>

                <form method="GET" class="d-flex gap-2">
                    <input type="text" name="cari" class="form-control"
                           placeholder="Cari mahasiswa atau mata kuliah..."
                           value="<?= htmlspecialchars($cari) ?>">

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i>
                    </button>

                    <a href="nilai.php" class="btn btn-secondary">Reset</a>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-primary">
                        <tr>
                            <th>No</th>
                            <th>NIM</th>
                            <th>Nama Mahasiswa</th>
                            <th>Mata Kuliah</th>
                            <th>Semester</th>
                            <th>Nilai Angka</th>
                            <th>Nilai Huruf</th>
                            <th width="130">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (mysqli_num_rows($daftarNilai) > 0): ?>
                        <?php $no = 1; ?>

                        <?php while ($n = mysqli_fetch_assoc($daftarNilai)): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($n['nim']) ?></td>
                                <td><?= htmlspecialchars($n['nama']) ?></td>
                                <td>
                                    <?= htmlspecialchars($n['kode_matkul'] . " - " . $n['nama_matkul']) ?>
                                </td>
                                <td><?= $n['semester'] ?></td>
                                <td><?= $n['nilai_angka'] ?></td>
                                <td>
                                    <span class="badge bg-primary">
                                        <?= htmlspecialchars($n['nilai_huruf']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="nilai.php?edit=<?= $n['id_nilai'] ?>"
                                       class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    <form method="POST" class="d-inline"
                                          onsubmit="return confirm('Yakin ingin menghapus nilai ini?')">
                                        <input type="hidden" name="id_nilai"
                                               value="<?= $n['id_nilai'] ?>">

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
                                Data nilai tidak ditemukan.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>

                </table>
            </div>

            <small class="text-secondary">
                Total data nilai: <?= mysqli_num_rows($daftarNilai) ?> data
            </small>

        </div>
    </div>

</div>

<script>
function hitungHuruf() {
    const angka = parseFloat(document.getElementById('nilaiAngka').value);
    const huruf = document.getElementById('nilaiHuruf');

    if (isNaN(angka) || angka < 0 || angka > 100) {
        huruf.value = "";
        return;
    }

    if (angka >= 85) huruf.value = "A";
    else if (angka >= 80) huruf.value = "AB";
    else if (angka >= 70) huruf.value = "B";
    else if (angka >= 65) huruf.value = "BC";
    else if (angka >= 60) huruf.value = "C";
    else if (angka >= 50) huruf.value = "D";
    else huruf.value = "E";
}

hitungHuruf();
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
