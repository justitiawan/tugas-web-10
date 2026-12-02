-- database/mysql.sql
-- Impor file ini kalau memakai MySQL (phpMyAdmin > Import).
-- Catatan: aplikasi juga membuat tabel otomatis kalau belum ada.

CREATE DATABASE IF NOT EXISTS pendaftaran_siswa CHARACTER SET utf8mb4;
USE pendaftaran_siswa;

CREATE TABLE IF NOT EXISTS calon_siswa (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    workspace_id CHAR(32) NOT NULL,
    nama VARCHAR(64) NOT NULL,
    alamat VARCHAR(255) NOT NULL,
    jenis_kelamin VARCHAR(16) NOT NULL,
    agama VARCHAR(64) NOT NULL,
    sekolah_asal VARCHAR(64) NOT NULL,
    jurusan VARCHAR(64) NOT NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_workspace (workspace_id)
) CHARACTER SET utf8mb4;
