
CREATE DATABASE IF NOT EXISTS monitoring_akademik;
USE monitoring_akademik;


CREATE TABLE admin (
    id_admin INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

CREATE TABLE program_studi (
    id_prodi INT AUTO_INCREMENT PRIMARY KEY,
    nama_prodi VARCHAR(100) NOT NULL
);

CREATE TABLE mahasiswa (
    id_mahasiswa INT AUTO_INCREMENT PRIMARY KEY,
    nim VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    jenis_kelamin ENUM('L','P') NOT NULL,
    id_prodi INT NOT NULL,
    angkatan YEAR NOT NULL,
    status ENUM('Aktif','Cuti','Nonaktif') DEFAULT 'Aktif',
    FOREIGN KEY (id_prodi)
        REFERENCES program_studi(id_prodi)
);

CREATE TABLE mata_kuliah (
    id_matkul INT AUTO_INCREMENT PRIMARY KEY,
    kode_matkul VARCHAR(20) NOT NULL UNIQUE,
    nama_matkul VARCHAR(100) NOT NULL,
    sks INT NOT NULL
);

CREATE TABLE nilai (
    id_nilai INT AUTO_INCREMENT PRIMARY KEY,
    id_mahasiswa INT NOT NULL,
    id_matkul INT NOT NULL,
    semester INT NOT NULL,
    nilai_angka DECIMAL(5,2) NOT NULL,
    nilai_huruf CHAR(2) NOT NULL,
    FOREIGN KEY (id_mahasiswa)
        REFERENCES mahasiswa(id_mahasiswa),
    FOREIGN KEY (id_matkul)
        REFERENCES mata_kuliah(id_matkul)
);
