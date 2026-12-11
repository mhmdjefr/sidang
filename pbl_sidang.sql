-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Nov 03, 2026 at 12:47 PM
-- Server version: 8.0.30
-- PHP Version: 8.2.21

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `pbl_sidang`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_buka_pendaftaran_skripsi` ()   BEGIN
    INSERT INTO pendaftaran_sidang
        (pendaftaran_id, kelompok_id, jenis_sidang, percobaan_ke, status)
    SELECT p.id, p.kelompok_id, 'skripsi', 1, 'diajukan'
    FROM pendaftaran p
    WHERE p.status = 'diterima'
      AND NOT EXISTS (SELECT 1 FROM pendaftaran_sidang x
                      WHERE x.pendaftaran_id = p.id AND x.jenis_sidang = 'skripsi')
      AND fn_tanggal_layak_skripsi(p.kelompok_id, NULL) <= CURDATE();

    SELECT ROW_COUNT() AS pendaftaran_skripsi_dibuka;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_finalisasi_sidang` (IN `p_sidang_id` BIGINT UNSIGNED, IN `p_akun_id` BIGINT UNSIGNED, IN `p_nilai_lulus` DECIMAL(5,2))   BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    IF NOT EXISTS (SELECT 1 FROM sidang WHERE id = p_sidang_id FOR UPDATE) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sidang tidak ditemukan';
    END IF;

    UPDATE peserta_sidang ps
    JOIN v_nilai_peserta v ON v.peserta_sidang_id = ps.id
    SET ps.nilai_akhir = v.nilai_hitung,
        ps.hasil = IF(v.nilai_hitung >= p_nilai_lulus, 'lulus', 'tidak_lulus')
    WHERE ps.sidang_id = p_sidang_id AND ps.status_kehadiran = 'hadir';

    UPDATE sidang
    SET waktu_finalisasi = NOW(),
        difinalisasi_oleh_akun_id = p_akun_id,
        status = 'selesai'
    WHERE id = p_sidang_id;

    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_validasi_jadwal_bimbingan` (IN `p_id` BIGINT UNSIGNED, IN `p_dosen_id` BIGINT UNSIGNED, IN `p_tanggal` DATE, IN `p_mulai` TIME, IN `p_selesai` TIME, IN `p_status` VARCHAR(20))   BEGIN
    IF p_status <> 'dibatalkan' AND EXISTS (
        SELECT 1 FROM jadwal_bimbingan j
        WHERE j.id <> p_id AND j.dosen_id = p_dosen_id AND j.tanggal = p_tanggal
          AND j.status <> 'dibatalkan'
          AND p_mulai < j.jam_selesai AND p_selesai > j.jam_mulai
    ) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Jadwal bimbingan dosen bentrok dengan jadwal lain';
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_validasi_jadwal_sidang` (IN `p_id` BIGINT UNSIGNED, IN `p_tanggal` DATE, IN `p_mulai` TIME, IN `p_selesai` TIME, IN `p_lokasi` VARCHAR(150), IN `p_status` VARCHAR(30))   BEGIN
    IF p_status <> 'dibatalkan' THEN
        IF EXISTS (
            SELECT 1 FROM sidang s
            WHERE s.id <> p_id AND s.tanggal = p_tanggal AND s.lokasi = p_lokasi
              AND s.status <> 'dibatalkan'
              AND p_mulai < s.jam_selesai AND p_selesai > s.jam_mulai
        ) THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Lokasi sudah dipakai sidang lain pada jam tersebut';
        END IF;

        IF EXISTS (
            SELECT 1
            FROM penguji_sidang p1
            JOIN penguji_sidang p2 ON p2.dosen_id = p1.dosen_id AND p2.sidang_id <> p1.sidang_id
            JOIN sidang s2 ON s2.id = p2.sidang_id
            WHERE p1.sidang_id = p_id AND s2.status <> 'dibatalkan'
              AND s2.tanggal = p_tanggal
              AND p_mulai < s2.jam_selesai AND p_selesai > s2.jam_mulai
        ) THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Salah satu dosen penguji bentrok dengan sidang lain';
        END IF;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_validasi_penilaian` (IN `p_sidang_id` BIGINT UNSIGNED, IN `p_peserta_id` BIGINT UNSIGNED, IN `p_kriteria_id` BIGINT UNSIGNED, IN `p_nilai` DECIMAL(5,2))   BEGIN
    DECLARE v_bawah DECIMAL(5,2);
    DECLARE v_atas DECIMAL(5,2);
    DECLARE v_hadir VARCHAR(20);

    IF fn_sidang_final(p_sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: penilaian tidak dapat diubah';
    END IF;

    SELECT status_kehadiran INTO v_hadir FROM peserta_sidang WHERE id = p_peserta_id;
    IF v_hadir <> 'hadir' THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Kehadiran peserta harus dikonfirmasi hadir sebelum dinilai';
    END IF;

    SELECT batas_bawah, batas_atas INTO v_bawah, v_atas
    FROM kriteria_nilai WHERE id = p_kriteria_id;

    IF p_nilai < v_bawah OR p_nilai > v_atas THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Nilai di luar rentang batas_bawah/batas_atas kriteria';
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_validasi_periode_sidang` (IN `p_periode_id` BIGINT UNSIGNED, IN `p_tanggal` DATE)   BEGIN
    DECLARE v_mulai DATE;
    DECLARE v_selesai DATE;

    SELECT tanggal_mulai, tanggal_selesai INTO v_mulai, v_selesai
    FROM periode_akademik WHERE id = p_periode_id;

    IF p_tanggal < v_mulai OR p_tanggal > v_selesai THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Tanggal sidang berada di luar periode akademik sidang';
    END IF;
END$$

--
-- Functions
--
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_bimbingan_selesai` (`p_mahasiswa_id` BIGINT UNSIGNED, `p_tahap` VARCHAR(10)) RETURNS INT READS SQL DATA BEGIN
    DECLARE v_jumlah INT;
    SELECT COUNT(*) INTO v_jumlah FROM bimbingan
    WHERE mahasiswa_id = p_mahasiswa_id AND tahap = p_tahap AND status = 'selesai';
    RETURN v_jumlah;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_disetujui_pembimbing` (`p_kelompok_id` BIGINT UNSIGNED, `p_mahasiswa_id` BIGINT UNSIGNED, `p_tahap` VARCHAR(10)) RETURNS TINYINT(1) READS SQL DATA BEGIN
    RETURN IF(EXISTS (
        SELECT 1 FROM persetujuan_pembimbing
        WHERE kelompok_id = p_kelompok_id AND mahasiswa_id = p_mahasiswa_id
          AND tahap = p_tahap AND status = 'disetujui'), 1, 0);
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_sidang_final` (`p_sidang_id` BIGINT UNSIGNED) RETURNS TINYINT(1) READS SQL DATA BEGIN
    DECLARE v_final DATETIME;
    SELECT waktu_finalisasi INTO v_final FROM sidang WHERE id = p_sidang_id;
    RETURN IF(v_final IS NOT NULL, 1, 0);
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_tanggal_layak_skripsi` (`p_kelompok_id` BIGINT UNSIGNED, `p_mahasiswa_id` BIGINT UNSIGNED) RETURNS DATE READS SQL DATA BEGIN
    DECLARE v_jeda TINYINT UNSIGNED;
    DECLARE v_tanggal DATE;

    SELECT jeda_bulan_setelah_proposal INTO v_jeda
    FROM aturan_tahap WHERE tahap = 'skripsi';

    SELECT MIN(s.tanggal) INTO v_tanggal
    FROM peserta_sidang ps
    JOIN sidang s ON s.id = ps.sidang_id
    WHERE ps.kelompok_id = p_kelompok_id
      AND (p_mahasiswa_id IS NULL OR ps.mahasiswa_id = p_mahasiswa_id)
      AND s.jenis_sidang = 'proposal'
      AND s.waktu_finalisasi IS NOT NULL
      AND ps.hasil IN ('lulus', 'lulus_revisi');

    IF v_tanggal IS NULL THEN
        RETURN NULL;
    END IF;
    RETURN DATE_ADD(v_tanggal, INTERVAL COALESCE(v_jeda, 0) MONTH);
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_tanggal_syarat_terpenuhi` (`p_kelompok_id` BIGINT UNSIGNED, `p_mahasiswa_id` BIGINT UNSIGNED, `p_tahap` VARCHAR(10)) RETURNS DATE READS SQL DATA BEGIN
    DECLARE v_min INT UNSIGNED;
    DECLARE v_offset INT UNSIGNED;
    DECLARE v_tgl_bimbingan DATE;
    DECLARE v_tgl_setuju DATE;

    SELECT minimal_bimbingan INTO v_min FROM aturan_tahap WHERE tahap = p_tahap;
    IF v_min IS NULL THEN
        RETURN NULL;
    END IF;

    SELECT DATE(waktu_keputusan) INTO v_tgl_setuju
    FROM persetujuan_pembimbing
    WHERE kelompok_id = p_kelompok_id AND mahasiswa_id = p_mahasiswa_id
      AND tahap = p_tahap AND status = 'disetujui';
    IF v_tgl_setuju IS NULL THEN
        RETURN NULL;
    END IF;

    SET v_offset = v_min - 1;
    SELECT j.tanggal INTO v_tgl_bimbingan
    FROM bimbingan b
    JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
    WHERE b.mahasiswa_id = p_mahasiswa_id AND b.tahap = p_tahap AND b.status = 'selesai'
    ORDER BY j.tanggal, b.id
    LIMIT 1 OFFSET v_offset;
    IF v_tgl_bimbingan IS NULL THEN
        RETURN NULL;
    END IF;

    RETURN GREATEST(v_tgl_bimbingan, v_tgl_setuju);
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `akses`
--

CREATE TABLE `akses` (
  `id` bigint UNSIGNED NOT NULL,
  `module` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `permission` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'view',
  `deskripsi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ;

--
-- Dumping data for table `akses`
--

INSERT INTO `akses` (`id`, `module`, `permission`, `deskripsi`) VALUES
(1, 'pendaftaran_sempro', 'delete', 'delete pendaftaran_sempro'),
(2, 'pendaftaran_sempro', 'update', 'update pendaftaran_sempro'),
(3, 'pendaftaran_sempro', 'create', 'create pendaftaran_sempro'),
(4, 'pendaftaran_sempro', 'view', 'view pendaftaran_sempro'),
(5, 'pendaftaran_skripsi', 'delete', 'delete pendaftaran_skripsi'),
(6, 'pendaftaran_skripsi', 'update', 'update pendaftaran_skripsi'),
(7, 'pendaftaran_skripsi', 'create', 'create pendaftaran_skripsi'),
(8, 'pendaftaran_skripsi', 'view', 'view pendaftaran_skripsi'),
(9, 'bimbingan_sempro', 'delete', 'delete bimbingan_sempro'),
(10, 'bimbingan_sempro', 'update', 'update bimbingan_sempro'),
(11, 'bimbingan_sempro', 'create', 'create bimbingan_sempro'),
(12, 'bimbingan_sempro', 'view', 'view bimbingan_sempro'),
(13, 'bimbingan_skripsi', 'delete', 'delete bimbingan_skripsi'),
(14, 'bimbingan_skripsi', 'update', 'update bimbingan_skripsi'),
(15, 'bimbingan_skripsi', 'create', 'create bimbingan_skripsi'),
(16, 'bimbingan_skripsi', 'view', 'view bimbingan_skripsi'),
(17, 'penjadwalan_kegiatan', 'delete', 'delete penjadwalan_kegiatan'),
(18, 'penjadwalan_kegiatan', 'update', 'update penjadwalan_kegiatan'),
(19, 'penjadwalan_kegiatan', 'create', 'create penjadwalan_kegiatan'),
(20, 'penjadwalan_kegiatan', 'view', 'view penjadwalan_kegiatan'),
(21, 'penjadwalan_bimbingan', 'delete', 'delete penjadwalan_bimbingan'),
(22, 'penjadwalan_bimbingan', 'update', 'update penjadwalan_bimbingan'),
(23, 'penjadwalan_bimbingan', 'create', 'create penjadwalan_bimbingan'),
(24, 'penjadwalan_bimbingan', 'view', 'view penjadwalan_bimbingan'),
(25, 'penjadwalan_sidang_sempro', 'delete', 'delete penjadwalan_sidang_sempro'),
(26, 'penjadwalan_sidang_sempro', 'update', 'update penjadwalan_sidang_sempro'),
(27, 'penjadwalan_sidang_sempro', 'create', 'create penjadwalan_sidang_sempro'),
(28, 'penjadwalan_sidang_sempro', 'view', 'view penjadwalan_sidang_sempro'),
(29, 'penjadwalan_sidang_skripsi', 'delete', 'delete penjadwalan_sidang_skripsi'),
(30, 'penjadwalan_sidang_skripsi', 'update', 'update penjadwalan_sidang_skripsi'),
(31, 'penjadwalan_sidang_skripsi', 'create', 'create penjadwalan_sidang_skripsi'),
(32, 'penjadwalan_sidang_skripsi', 'view', 'view penjadwalan_sidang_skripsi'),
(33, 'penilaian_sempro', 'delete', 'delete penilaian_sempro'),
(34, 'penilaian_sempro', 'update', 'update penilaian_sempro'),
(35, 'penilaian_sempro', 'create', 'create penilaian_sempro'),
(36, 'penilaian_sempro', 'view', 'view penilaian_sempro'),
(37, 'penilaian_skripsi', 'delete', 'delete penilaian_skripsi'),
(38, 'penilaian_skripsi', 'update', 'update penilaian_skripsi'),
(39, 'penilaian_skripsi', 'create', 'create penilaian_skripsi'),
(40, 'penilaian_skripsi', 'view', 'view penilaian_skripsi'),
(41, 'rubrik_penilaian', 'delete', 'delete rubrik_penilaian'),
(42, 'rubrik_penilaian', 'update', 'update rubrik_penilaian'),
(43, 'rubrik_penilaian', 'create', 'create rubrik_penilaian'),
(44, 'rubrik_penilaian', 'view', 'view rubrik_penilaian'),
(45, 'master_mahasiswa', 'delete', 'delete master_mahasiswa'),
(46, 'master_mahasiswa', 'update', 'update master_mahasiswa'),
(47, 'master_mahasiswa', 'create', 'create master_mahasiswa'),
(48, 'master_mahasiswa', 'view', 'view master_mahasiswa'),
(49, 'master_dosen', 'delete', 'delete master_dosen'),
(50, 'master_dosen', 'update', 'update master_dosen'),
(51, 'master_dosen', 'create', 'create master_dosen'),
(52, 'master_dosen', 'view', 'view master_dosen'),
(53, 'master_komite', 'delete', 'delete master_komite'),
(54, 'master_komite', 'update', 'update master_komite'),
(55, 'master_komite', 'create', 'create master_komite'),
(56, 'master_komite', 'view', 'view master_komite'),
(57, 'master_orang_tua', 'delete', 'delete master_orang_tua'),
(58, 'master_orang_tua', 'update', 'update master_orang_tua'),
(59, 'master_orang_tua', 'create', 'create master_orang_tua'),
(60, 'master_orang_tua', 'view', 'view master_orang_tua'),
(61, 'master_materi_pembahasan', 'delete', 'delete master_materi_pembahasan'),
(62, 'master_materi_pembahasan', 'update', 'update master_materi_pembahasan'),
(63, 'master_materi_pembahasan', 'create', 'create master_materi_pembahasan'),
(64, 'master_materi_pembahasan', 'view', 'view master_materi_pembahasan'),
(65, 'master_kelompok', 'delete', 'delete master_kelompok'),
(66, 'master_kelompok', 'update', 'update master_kelompok'),
(67, 'master_kelompok', 'create', 'create master_kelompok'),
(68, 'master_kelompok', 'view', 'view master_kelompok'),
(128, 'pendaftaran_sempro', 'approve', 'approve pendaftaran_sempro'),
(129, 'pendaftaran_skripsi', 'approve', 'approve pendaftaran_skripsi'),
(130, 'bimbingan_sempro', 'approve', 'approve bimbingan_sempro'),
(131, 'bimbingan_skripsi', 'approve', 'approve bimbingan_skripsi');

-- --------------------------------------------------------

--
-- Table structure for table `akun`
--

CREATE TABLE `akun` (
  `id` bigint UNSIGNED NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Simpan password hash (bcrypt/Argon2), bukan plaintext',
  `tipe_profil` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

-- --------------------------------------------------------

--
-- Table structure for table `akun_role`
--

CREATE TABLE `akun_role` (
  `id` bigint UNSIGNED NOT NULL,
  `akun_id` bigint UNSIGNED NOT NULL,
  `role_id` bigint UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `anggota_kelompok`
--

CREATE TABLE `anggota_kelompok` (
  `id` bigint UNSIGNED NOT NULL,
  `kelompok_id` bigint UNSIGNED NOT NULL,
  `periode_akademik_id` bigint UNSIGNED NOT NULL,
  `mahasiswa_id` bigint UNSIGNED NOT NULL,
  `peran` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'anggota',
  `status_konfirmasi` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `waktu_konfirmasi` datetime DEFAULT NULL,
  `ketua_aktif_key` bigint UNSIGNED GENERATED ALWAYS AS ((case when ((`peran` = _utf8mb4'ketua') and (`status_konfirmasi` in (_utf8mb4'menunggu',_utf8mb4'disetujui'))) then `kelompok_id` end)) VIRTUAL,
  `mahasiswa_aktif_key` bigint UNSIGNED GENERATED ALWAYS AS ((case when (`status_konfirmasi` in (_utf8mb4'menunggu',_utf8mb4'disetujui')) then `mahasiswa_id` end)) VIRTUAL
) ;

--
-- Triggers `anggota_kelompok`
--
DELIMITER $$
CREATE TRIGGER `trg_anggota_kelompok_bi` BEFORE INSERT ON `anggota_kelompok` FOR EACH ROW BEGIN
    IF NEW.status_konfirmasi IN ('menunggu', 'disetujui')
       AND (SELECT jenis_penelitian FROM kelompok WHERE id = NEW.kelompok_id) = 'perorangan'
       AND EXISTS (SELECT 1 FROM anggota_kelompok
                   WHERE kelompok_id = NEW.kelompok_id
                     AND status_konfirmasi IN ('menunggu', 'disetujui')) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Penelitian perorangan hanya boleh memiliki satu anggota aktif';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_anggota_kelompok_bu` BEFORE UPDATE ON `anggota_kelompok` FOR EACH ROW BEGIN
    IF NEW.status_konfirmasi IN ('menunggu', 'disetujui')
       AND (SELECT jenis_penelitian FROM kelompok WHERE id = NEW.kelompok_id) = 'perorangan'
       AND EXISTS (SELECT 1 FROM anggota_kelompok
                   WHERE kelompok_id = NEW.kelompok_id AND id <> OLD.id
                     AND status_konfirmasi IN ('menunggu', 'disetujui')) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Penelitian perorangan hanya boleh memiliki satu anggota aktif';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `aturan_kompen`
--

CREATE TABLE `aturan_kompen` (
  `periode_akademik_id` bigint UNSIGNED NOT NULL,
  `batas_waktu` date NOT NULL,
  `satuan_hari` smallint UNSIGNED NOT NULL DEFAULT '1',
  `kompen_per_satuan` decimal(6,2) NOT NULL DEFAULT '1.00'
) ;

-- --------------------------------------------------------

--
-- Table structure for table `aturan_tahap`
--

CREATE TABLE `aturan_tahap` (
  `tahap` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `minimal_bimbingan` tinyint UNSIGNED NOT NULL,
  `jeda_bulan_setelah_proposal` tinyint UNSIGNED DEFAULT NULL
) ;

--
-- Dumping data for table `aturan_tahap`
--

INSERT INTO `aturan_tahap` (`tahap`, `minimal_bimbingan`, `jeda_bulan_setelah_proposal`) VALUES
('proposal', 3, NULL),
('skripsi', 10, 3);

-- --------------------------------------------------------

--
-- Table structure for table `bimbingan`
--

CREATE TABLE `bimbingan` (
  `id` bigint UNSIGNED NOT NULL,
  `jadwal_bimbingan_id` bigint UNSIGNED NOT NULL,
  `mahasiswa_id` bigint UNSIGNED NOT NULL,
  `tahap` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'proposal (sempro) atau skripsi',
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu' COMMENT 'Hanya status selesai yang dihitung sebagai syarat sidang',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ;

--
-- Triggers `bimbingan`
--
DELIMITER $$
CREATE TRIGGER `trg_bimbingan_bi` BEFORE INSERT ON `bimbingan` FOR EACH ROW BEGIN
    DECLARE v_kuota INT UNSIGNED;
    DECLARE v_dosen BIGINT UNSIGNED;
    DECLARE v_status VARCHAR(20);

    -- FOR UPDATE: kunci baris jadwal agar kuota aman dari race condition.
    -- Akibatnya INSERT bimbingan harus memakai id jadwal sebagai parameter/literal,
    -- BUKAN subquery/INSERT..SELECT dari jadwal_bimbingan (MySQL error 1442).
    SELECT kuota_bimbingan, dosen_id, status INTO v_kuota, v_dosen, v_status
    FROM jadwal_bimbingan WHERE id = NEW.jadwal_bimbingan_id FOR UPDATE;

    IF v_status <> 'tersedia' THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Jadwal bimbingan tidak tersedia';
    END IF;

    IF (SELECT COUNT(*) FROM bimbingan
        WHERE jadwal_bimbingan_id = NEW.jadwal_bimbingan_id
          AND status NOT IN ('ditolak', 'dibatalkan')) >= v_kuota THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Kuota jadwal bimbingan sudah penuh';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM anggota_kelompok ak
        JOIN dosen_pembimbing_kelompok dpk
          ON dpk.kelompok_id = ak.kelompok_id AND dpk.status = 'aktif'
        WHERE ak.mahasiswa_id = NEW.mahasiswa_id
          AND ak.status_konfirmasi = 'disetujui'
          AND dpk.dosen_id = v_dosen
    ) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Mahasiswa hanya dapat bimbingan dengan pembimbing aktif kelompoknya';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `data_pribadi_mahasiswa`
--

CREATE TABLE `data_pribadi_mahasiswa` (
  `mahasiswa_id` bigint UNSIGNED NOT NULL,
  `alamat` text COLLATE utf8mb4_unicode_ci,
  `nomor_telepon` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dosen`
--

CREATE TABLE `dosen` (
  `id` bigint UNSIGNED NOT NULL,
  `akun_id` bigint UNSIGNED NOT NULL,
  `tipe_profil` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'dosen',
  `nip` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

-- --------------------------------------------------------

--
-- Table structure for table `dosen_pembimbing_kelompok`
--

CREATE TABLE `dosen_pembimbing_kelompok` (
  `id` bigint UNSIGNED NOT NULL,
  `kelompok_id` bigint UNSIGNED NOT NULL,
  `dosen_id` bigint UNSIGNED NOT NULL,
  `tanggal_penugasan` date NOT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `aktif_key` bigint UNSIGNED GENERATED ALWAYS AS ((case when (`status` = _utf8mb4'aktif') then `kelompok_id` end)) VIRTUAL
) ;

--
-- Triggers `dosen_pembimbing_kelompok`
--
DELIMITER $$
CREATE TRIGGER `trg_dpk_bi` BEFORE INSERT ON `dosen_pembimbing_kelompok` FOR EACH ROW BEGIN
    IF EXISTS (SELECT 1 FROM penguji_sidang p
               JOIN sidang s ON s.id = p.sidang_id
               WHERE s.kelompok_id = NEW.kelompok_id AND p.dosen_id = NEW.dosen_id) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Dosen sudah menjadi penguji kelompok ini: tidak boleh menjadi pembimbing';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_dpk_bu` BEFORE UPDATE ON `dosen_pembimbing_kelompok` FOR EACH ROW BEGIN
    IF (NEW.dosen_id <> OLD.dosen_id OR NEW.kelompok_id <> OLD.kelompok_id)
       AND EXISTS (SELECT 1 FROM penguji_sidang p
                   JOIN sidang s ON s.id = p.sidang_id
                   WHERE s.kelompok_id = NEW.kelompok_id AND p.dosen_id = NEW.dosen_id) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Dosen sudah menjadi penguji kelompok ini: tidak boleh menjadi pembimbing';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `jadwal_bimbingan`
--

CREATE TABLE `jadwal_bimbingan` (
  `id` bigint UNSIGNED NOT NULL,
  `dosen_id` bigint UNSIGNED NOT NULL,
  `tanggal` date NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `tempat` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kuota_bimbingan` int UNSIGNED NOT NULL DEFAULT '1',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tersedia',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ;

--
-- Triggers `jadwal_bimbingan`
--
DELIMITER $$
CREATE TRIGGER `trg_jadwal_bimbingan_bi` BEFORE INSERT ON `jadwal_bimbingan` FOR EACH ROW BEGIN
    CALL sp_validasi_jadwal_bimbingan(NEW.id, NEW.dosen_id, NEW.tanggal,
                                      NEW.jam_mulai, NEW.jam_selesai, NEW.status);
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_jadwal_bimbingan_bu` BEFORE UPDATE ON `jadwal_bimbingan` FOR EACH ROW BEGIN
    CALL sp_validasi_jadwal_bimbingan(OLD.id, NEW.dosen_id, NEW.tanggal,
                                      NEW.jam_mulai, NEW.jam_selesai, NEW.status);
    IF NEW.kuota_bimbingan < (SELECT COUNT(*) FROM bimbingan
                              WHERE jadwal_bimbingan_id = OLD.id
                                AND status NOT IN ('ditolak', 'dibatalkan')) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Kuota tidak boleh lebih kecil dari jumlah bimbingan yang sudah terdaftar';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `jadwal_kegiatan`
--

CREATE TABLE `jadwal_kegiatan` (
  `id` bigint UNSIGNED NOT NULL,
  `periode_akademik_id` bigint UNSIGNED DEFAULT NULL,
  `nama` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `jenis_kegiatan` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'lainnya',
  `tanggal_mulai` datetime NOT NULL,
  `tanggal_selesai` datetime NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif'
) ;

-- --------------------------------------------------------

--
-- Table structure for table `jurusan`
--

CREATE TABLE `jurusan` (
  `id` bigint UNSIGNED NOT NULL,
  `kode` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kelas`
--

CREATE TABLE `kelas` (
  `id` bigint UNSIGNED NOT NULL,
  `program_studi_id` bigint UNSIGNED NOT NULL,
  `nama` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kelompok`
--

CREATE TABLE `kelompok` (
  `id` bigint UNSIGNED NOT NULL,
  `periode_akademik_id` bigint UNSIGNED NOT NULL,
  `nama_kelompok` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_penelitian` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'kelompok',
  `tanggal_pembentukan` date NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu_anggota',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

--
-- Triggers `kelompok`
--
DELIMITER $$
CREATE TRIGGER `trg_kelompok_bi` BEFORE INSERT ON `kelompok` FOR EACH ROW BEGIN
    IF NEW.status NOT IN ('menunggu_anggota', 'dibubarkan') THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Kelompok baru harus dimulai dari status menunggu_anggota';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_kelompok_bu` BEFORE UPDATE ON `kelompok` FOR EACH ROW BEGIN
    IF NEW.jenis_penelitian = 'perorangan'
       AND (SELECT COUNT(*) FROM anggota_kelompok
            WHERE kelompok_id = OLD.id
              AND status_konfirmasi IN ('menunggu', 'disetujui')) > 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Penelitian perorangan hanya boleh memiliki satu anggota aktif';
    END IF;

    IF NEW.jenis_penelitian = 'kelompok'
       AND NEW.status IN ('lengkap', 'aktif', 'selesai')
       AND NOT EXISTS (SELECT 1 FROM anggota_kelompok
                       WHERE kelompok_id = OLD.id AND peran = 'ketua'
                         AND status_konfirmasi = 'disetujui') THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Penelitian berkelompok wajib memiliki ketua yang sudah disetujui';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `komite`
--

CREATE TABLE `komite` (
  `id` bigint UNSIGNED NOT NULL,
  `akun_id` bigint UNSIGNED NOT NULL,
  `tipe_profil` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'komite',
  `nip` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

-- --------------------------------------------------------

--
-- Table structure for table `kriteria_nilai`
--

CREATE TABLE `kriteria_nilai` (
  `id` bigint UNSIGNED NOT NULL,
  `versi_kriteria_id` bigint UNSIGNED NOT NULL,
  `nama` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batas_bawah` decimal(5,2) NOT NULL DEFAULT '0.00',
  `batas_atas` decimal(5,2) NOT NULL DEFAULT '100.00',
  `bobot` decimal(5,2) NOT NULL
) ;

--
-- Triggers `kriteria_nilai`
--
DELIMITER $$
CREATE TRIGGER `trg_kriteria_nilai_bd` BEFORE DELETE ON `kriteria_nilai` FOR EACH ROW BEGIN
    IF (SELECT dikunci FROM versi_kriteria WHERE id = OLD.versi_kriteria_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Versi kriteria sudah dikunci: kriteria tidak dapat dihapus';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_kriteria_nilai_bi` BEFORE INSERT ON `kriteria_nilai` FOR EACH ROW BEGIN
    IF (SELECT dikunci FROM versi_kriteria WHERE id = NEW.versi_kriteria_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Versi kriteria sudah dikunci: tidak dapat menambah kriteria';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_kriteria_nilai_bu` BEFORE UPDATE ON `kriteria_nilai` FOR EACH ROW BEGIN
    IF (SELECT dikunci FROM versi_kriteria WHERE id = OLD.versi_kriteria_id) = 1
       OR (SELECT dikunci FROM versi_kriteria WHERE id = NEW.versi_kriteria_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Versi kriteria sudah dikunci: kriteria tidak dapat diubah';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `logbook_mahasiswa`
--

CREATE TABLE `logbook_mahasiswa` (
  `id` bigint UNSIGNED NOT NULL,
  `bimbingan_id` bigint UNSIGNED NOT NULL,
  `materi_pembahasan` text COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Sebelumnya bernama pembahasan (ambigu dengan tabel pembahasan)',
  `capaian` text COLLATE utf8mb4_unicode_ci,
  `waktu_pembuatan` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `catatan_dosen` text COLLATE utf8mb4_unicode_ci,
  `waktu_verifikasi` datetime DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_logbook_mahasiswa`
--

CREATE TABLE `riwayat_logbook_mahasiswa` (
  `id` bigint UNSIGNED NOT NULL,
  `logbook_id` bigint UNSIGNED NOT NULL,
  `versi` int UNSIGNED NOT NULL,
  `materi_pembahasan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `capaian` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan_dosen` text COLLATE utf8mb4_unicode_ci,
  `waktu_pembuatan` datetime NOT NULL,
  `waktu_verifikasi` datetime DEFAULT NULL,
  `waktu_diarsipkan` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ;

-- --------------------------------------------------------

--
-- Table structure for table `mahasiswa`
--

CREATE TABLE `mahasiswa` (
  `id` bigint UNSIGNED NOT NULL,
  `akun_id` bigint UNSIGNED NOT NULL,
  `tipe_profil` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'mahasiswa',
  `nim` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `program_studi_id` bigint UNSIGNED NOT NULL,
  `kelas_id` bigint UNSIGNED DEFAULT NULL,
  `angkatan` smallint UNSIGNED DEFAULT NULL,
  `status_mahasiswa` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

-- --------------------------------------------------------

--
-- Table structure for table `orang_tua`
--

CREATE TABLE `orang_tua` (
  `id` bigint UNSIGNED NOT NULL,
  `nama` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_telepon` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alamat` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orang_tua_mahasiswa`
--

CREATE TABLE `orang_tua_mahasiswa` (
  `id` bigint UNSIGNED NOT NULL,
  `mahasiswa_id` bigint UNSIGNED NOT NULL,
  `orang_tua_id` bigint UNSIGNED NOT NULL,
  `hubungan` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_wali_utama` tinyint(1) NOT NULL DEFAULT '0'
) ;

-- --------------------------------------------------------

--
-- Table structure for table `pembahasan`
--

CREATE TABLE `pembahasan` (
  `id` bigint UNSIGNED NOT NULL,
  `mahasiswa_id` bigint UNSIGNED NOT NULL,
  `topik_id` bigint UNSIGNED NOT NULL,
  `judul` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sub_judul` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `abstrak` text COLLATE utf8mb4_unicode_ci,
  `studi_kasus` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

-- --------------------------------------------------------

--
-- Table structure for table `pendaftaran`
--

CREATE TABLE `pendaftaran` (
  `id` bigint UNSIGNED NOT NULL,
  `kelompok_id` bigint UNSIGNED NOT NULL,
  `pilihan_dosen_id` bigint UNSIGNED DEFAULT NULL,
  `tanggal_pengajuan` datetime DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `catatan_admin` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

--
-- Triggers `pendaftaran`
--
DELIMITER $$
CREATE TRIGGER `trg_pendaftaran_bi` BEFORE INSERT ON `pendaftaran` FOR EACH ROW BEGIN
    IF NEW.status NOT IN ('draft', 'menunggu_konfirmasi') THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Pendaftaran baru harus dimulai dari draft';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_pendaftaran_bu` BEFORE UPDATE ON `pendaftaran` FOR EACH ROW BEGIN
    IF NEW.status = 'diajukan' AND OLD.status <> 'diajukan' THEN
        IF EXISTS (SELECT 1 FROM anggota_kelompok
                   WHERE kelompok_id = NEW.kelompok_id AND status_konfirmasi = 'menunggu') THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Semua anggota harus menyetujui sebelum pendaftaran diajukan';
        END IF;

        IF NOT EXISTS (SELECT 1 FROM anggota_kelompok
                       WHERE kelompok_id = NEW.kelompok_id AND status_konfirmasi = 'disetujui') THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Kelompok belum memiliki anggota yang menyetujui';
        END IF;

        IF (SELECT jenis_penelitian FROM kelompok WHERE id = NEW.kelompok_id) = 'kelompok'
           AND NOT EXISTS (SELECT 1 FROM anggota_kelompok
                           WHERE kelompok_id = NEW.kelompok_id AND peran = 'ketua'
                             AND status_konfirmasi = 'disetujui') THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Penelitian berkelompok wajib memiliki ketua yang sudah disetujui';
        END IF;

        IF EXISTS (
            SELECT 1 FROM anggota_kelompok ak
            WHERE ak.kelompok_id = NEW.kelompok_id AND ak.status_konfirmasi = 'disetujui'
              AND NOT EXISTS (SELECT 1 FROM pendaftaran_pembahasan pp
                              WHERE pp.pendaftaran_id = NEW.id
                                AND pp.mahasiswa_id = ak.mahasiswa_id)
        ) THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Setiap anggota harus memiliki tepat satu pembahasan di pendaftaran';
        END IF;

        IF NEW.tanggal_pengajuan IS NULL THEN
            SET NEW.tanggal_pengajuan = NOW();
        END IF;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `pendaftaran_pembahasan`
--

CREATE TABLE `pendaftaran_pembahasan` (
  `id` bigint UNSIGNED NOT NULL,
  `pendaftaran_id` bigint UNSIGNED NOT NULL,
  `kelompok_id` bigint UNSIGNED NOT NULL,
  `mahasiswa_id` bigint UNSIGNED NOT NULL,
  `pembahasan_id` bigint UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pendaftaran_sidang`
--

CREATE TABLE `pendaftaran_sidang` (
  `id` bigint UNSIGNED NOT NULL,
  `pendaftaran_id` bigint UNSIGNED NOT NULL,
  `kelompok_id` bigint UNSIGNED NOT NULL,
  `jenis_sidang` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `percobaan_ke` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `tanggal_pengajuan` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'diajukan',
  `catatan_admin` text COLLATE utf8mb4_unicode_ci
) ;

--
-- Triggers `pendaftaran_sidang`
--
DELIMITER $$
CREATE TRIGGER `trg_pendaftaran_sidang_bi` BEFORE INSERT ON `pendaftaran_sidang` FOR EACH ROW BEGIN
    DECLARE v_layak DATE;
    DECLARE v_pesan VARCHAR(255);

    IF (SELECT status FROM pendaftaran WHERE id = NEW.pendaftaran_id) <> 'diterima' THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Pendaftaran kelompok harus berstatus diterima sebelum mendaftar sidang';
    END IF;

    -- Skripsi dibuka setelah proposal diluluskan + jeda (aturan_tahap)
    IF NEW.jenis_sidang = 'skripsi' THEN
        SET v_layak = fn_tanggal_layak_skripsi(NEW.kelompok_id, NULL);
        IF v_layak IS NULL THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Belum ada anggota yang dinyatakan lulus sidang proposal';
        END IF;
        IF CURDATE() < v_layak THEN
            SET v_pesan = CONCAT('Pendaftaran skripsi baru dibuka pada ', v_layak);
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
        END IF;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `penguji_sidang`
--

CREATE TABLE `penguji_sidang` (
  `id` bigint UNSIGNED NOT NULL,
  `sidang_id` bigint UNSIGNED NOT NULL,
  `dosen_id` bigint UNSIGNED NOT NULL,
  `peran_penguji` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL
) ;

--
-- Triggers `penguji_sidang`
--
DELIMITER $$
CREATE TRIGGER `trg_penguji_sidang_bd` BEFORE DELETE ON `penguji_sidang` FOR EACH ROW BEGIN
    IF fn_sidang_final(OLD.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: penguji tidak dapat dihapus';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_penguji_sidang_bi` BEFORE INSERT ON `penguji_sidang` FOR EACH ROW BEGIN
    DECLARE v_tanggal DATE;
    DECLARE v_mulai TIME;
    DECLARE v_selesai TIME;

    IF fn_sidang_final(NEW.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: penguji tidak dapat diubah';
    END IF;

    IF EXISTS (SELECT 1 FROM dosen_pembimbing_kelompok d
               JOIN sidang s ON s.kelompok_id = d.kelompok_id
               WHERE s.id = NEW.sidang_id AND d.dosen_id = NEW.dosen_id) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Pembimbing kelompok tidak boleh menjadi penguji kelompok yang sama';
    END IF;

    SELECT tanggal, jam_mulai, jam_selesai INTO v_tanggal, v_mulai, v_selesai
    FROM sidang WHERE id = NEW.sidang_id;

    IF EXISTS (
        SELECT 1 FROM penguji_sidang p
        JOIN sidang s ON s.id = p.sidang_id
        WHERE p.dosen_id = NEW.dosen_id AND p.sidang_id <> NEW.sidang_id
          AND s.status <> 'dibatalkan' AND s.tanggal = v_tanggal
          AND v_mulai < s.jam_selesai AND v_selesai > s.jam_mulai
    ) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Dosen penguji bentrok dengan sidang lain';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_penguji_sidang_bu` BEFORE UPDATE ON `penguji_sidang` FOR EACH ROW BEGIN
    IF fn_sidang_final(OLD.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: penguji tidak dapat diubah';
    END IF;

    IF NEW.dosen_id <> OLD.dosen_id AND EXISTS (
        SELECT 1 FROM dosen_pembimbing_kelompok d
        JOIN sidang s ON s.kelompok_id = d.kelompok_id
        WHERE s.id = NEW.sidang_id AND d.dosen_id = NEW.dosen_id) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Pembimbing kelompok tidak boleh menjadi penguji kelompok yang sama';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `penilaian_sidang`
--

CREATE TABLE `penilaian_sidang` (
  `id` bigint UNSIGNED NOT NULL,
  `peserta_sidang_id` bigint UNSIGNED NOT NULL,
  `sidang_id` bigint UNSIGNED NOT NULL,
  `penguji_sidang_id` bigint UNSIGNED NOT NULL,
  `versi_kriteria_id` bigint UNSIGNED NOT NULL,
  `kriteria_nilai_id` bigint UNSIGNED NOT NULL,
  `nilai` decimal(5,2) NOT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

--
-- Triggers `penilaian_sidang`
--
DELIMITER $$
CREATE TRIGGER `trg_penilaian_ad` AFTER DELETE ON `penilaian_sidang` FOR EACH ROW BEGIN
    INSERT INTO riwayat_penilaian
        (penilaian_sidang_id, aksi, peserta_sidang_id, penguji_sidang_id,
         kriteria_nilai_id, nilai_lama, nilai_baru, catatan_lama, catatan_baru,
         diubah_oleh_akun_id)
    VALUES
        (OLD.id, 'delete', OLD.peserta_sidang_id, OLD.penguji_sidang_id,
         OLD.kriteria_nilai_id, OLD.nilai, NULL, OLD.catatan, NULL, @app_akun_id);
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_penilaian_ai` AFTER INSERT ON `penilaian_sidang` FOR EACH ROW BEGIN
    INSERT INTO riwayat_penilaian
        (penilaian_sidang_id, aksi, peserta_sidang_id, penguji_sidang_id,
         kriteria_nilai_id, nilai_lama, nilai_baru, catatan_lama, catatan_baru,
         diubah_oleh_akun_id)
    VALUES
        (NEW.id, 'insert', NEW.peserta_sidang_id, NEW.penguji_sidang_id,
         NEW.kriteria_nilai_id, NULL, NEW.nilai, NULL, NEW.catatan, @app_akun_id);
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_penilaian_au` AFTER UPDATE ON `penilaian_sidang` FOR EACH ROW BEGIN
    INSERT INTO riwayat_penilaian
        (penilaian_sidang_id, aksi, peserta_sidang_id, penguji_sidang_id,
         kriteria_nilai_id, nilai_lama, nilai_baru, catatan_lama, catatan_baru,
         diubah_oleh_akun_id)
    VALUES
        (NEW.id, 'update', NEW.peserta_sidang_id, NEW.penguji_sidang_id,
         NEW.kriteria_nilai_id, OLD.nilai, NEW.nilai, OLD.catatan, NEW.catatan,
         @app_akun_id);
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_penilaian_bd` BEFORE DELETE ON `penilaian_sidang` FOR EACH ROW BEGIN
    IF fn_sidang_final(OLD.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: penilaian tidak dapat dihapus';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_penilaian_bi` BEFORE INSERT ON `penilaian_sidang` FOR EACH ROW BEGIN
    CALL sp_validasi_penilaian(NEW.sidang_id, NEW.peserta_sidang_id, NEW.kriteria_nilai_id, NEW.nilai);
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_penilaian_bu` BEFORE UPDATE ON `penilaian_sidang` FOR EACH ROW BEGIN
    CALL sp_validasi_penilaian(OLD.sidang_id, NEW.peserta_sidang_id, NEW.kriteria_nilai_id, NEW.nilai);
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `periode_akademik`
--

CREATE TABLE `periode_akademik` (
  `id` bigint UNSIGNED NOT NULL,
  `tahun_ajaran` varchar(9) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Contoh: 2026/2027',
  `semester` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'direncanakan'
) ;

-- --------------------------------------------------------

--
-- Table structure for table `persetujuan_pembimbing`
--

CREATE TABLE `persetujuan_pembimbing` (
  `id` bigint UNSIGNED NOT NULL,
  `kelompok_id` bigint UNSIGNED NOT NULL,
  `mahasiswa_id` bigint UNSIGNED NOT NULL,
  `tahap` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dosen_id` bigint UNSIGNED NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `waktu_keputusan` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

--
-- Triggers `persetujuan_pembimbing`
--
DELIMITER $$
CREATE TRIGGER `trg_persetujuan_bi` BEFORE INSERT ON `persetujuan_pembimbing` FOR EACH ROW BEGIN
    IF NOT EXISTS (SELECT 1 FROM dosen_pembimbing_kelompok
                   WHERE kelompok_id = NEW.kelompok_id AND dosen_id = NEW.dosen_id
                     AND status = 'aktif') THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Persetujuan hanya dapat diberikan oleh dosen pembimbing aktif kelompok';
    END IF;
    IF NEW.status IN ('disetujui', 'ditolak') AND NEW.waktu_keputusan IS NULL THEN
        SET NEW.waktu_keputusan = NOW();
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_persetujuan_bu` BEFORE UPDATE ON `persetujuan_pembimbing` FOR EACH ROW BEGIN
    IF (NEW.dosen_id <> OLD.dosen_id OR NEW.status <> OLD.status)
       AND NOT EXISTS (SELECT 1 FROM dosen_pembimbing_kelompok
                       WHERE kelompok_id = NEW.kelompok_id AND dosen_id = NEW.dosen_id
                         AND status = 'aktif') THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Persetujuan hanya dapat diberikan oleh dosen pembimbing aktif kelompok';
    END IF;
    IF NEW.status IN ('disetujui', 'ditolak') AND NEW.waktu_keputusan IS NULL THEN
        SET NEW.waktu_keputusan = NOW();
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `peserta_sidang`
--

CREATE TABLE `peserta_sidang` (
  `id` bigint UNSIGNED NOT NULL,
  `sidang_id` bigint UNSIGNED NOT NULL,
  `kelompok_id` bigint UNSIGNED NOT NULL,
  `mahasiswa_id` bigint UNSIGNED NOT NULL,
  `nilai_akhir` decimal(5,2) DEFAULT NULL COMMENT 'Snapshot saat finalisasi; hitung ulang lewat v_nilai_peserta',
  `hasil` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_kehadiran` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'belum_dikonfirmasi'
) ;

--
-- Triggers `peserta_sidang`
--
DELIMITER $$
CREATE TRIGGER `trg_peserta_sidang_bd` BEFORE DELETE ON `peserta_sidang` FOR EACH ROW BEGIN
    IF fn_sidang_final(OLD.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: peserta tidak dapat dihapus';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_peserta_sidang_bi` BEFORE INSERT ON `peserta_sidang` FOR EACH ROW BEGIN
    DECLARE v_jenis VARCHAR(30);
    DECLARE v_tanggal DATE;
    DECLARE v_min TINYINT UNSIGNED;
    DECLARE v_layak DATE;

    IF fn_sidang_final(NEW.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: peserta tidak dapat ditambah';
    END IF;

    SELECT jenis_sidang, tanggal INTO v_jenis, v_tanggal
    FROM sidang WHERE id = NEW.sidang_id;

    SELECT minimal_bimbingan INTO v_min FROM aturan_tahap WHERE tahap = v_jenis;
    IF v_min IS NULL THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'aturan_tahap untuk jenis sidang ini belum diisi';
    END IF;

    -- Skripsi: harus lulus proposal dan sudah lewat jeda (aturan_tahap)
    IF v_jenis = 'skripsi' THEN
        SET v_layak = fn_tanggal_layak_skripsi(NEW.kelompok_id, NEW.mahasiswa_id);
        IF v_layak IS NULL THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Mahasiswa belum dinyatakan lulus sidang proposal';
        END IF;
        IF v_tanggal < v_layak THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Sidang skripsi belum memenuhi jeda minimal setelah sidang proposal';
        END IF;
    END IF;

    IF fn_bimbingan_selesai(NEW.mahasiswa_id, v_jenis) < v_min THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Jumlah bimbingan selesai belum memenuhi minimal untuk tahap ini';
    END IF;

    IF fn_disetujui_pembimbing(NEW.kelompok_id, NEW.mahasiswa_id, v_jenis) = 0 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Belum ada persetujuan dosen pembimbing untuk tahap ini';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_peserta_sidang_bu` BEFORE UPDATE ON `peserta_sidang` FOR EACH ROW BEGIN
    IF fn_sidang_final(OLD.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: data peserta tidak dapat diubah';
    END IF;

    IF OLD.status_kehadiran = 'hadir' AND NEW.status_kehadiran <> 'hadir'
       AND EXISTS (SELECT 1 FROM penilaian_sidang WHERE peserta_sidang_id = OLD.id) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Peserta sudah dinilai: status kehadiran tidak dapat diubah';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `program_studi`
--

CREATE TABLE `program_studi` (
  `id` bigint UNSIGNED NOT NULL,
  `jurusan_id` bigint UNSIGNED NOT NULL,
  `kode` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenjang` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'D4'
) ;

-- --------------------------------------------------------

--
-- Table structure for table `referensi_pembahasan`
--

CREATE TABLE `referensi_pembahasan` (
  `id` bigint UNSIGNED NOT NULL,
  `pembahasan_id` bigint UNSIGNED NOT NULL,
  `referensi` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_penilaian`
--

CREATE TABLE `riwayat_penilaian` (
  `id` bigint UNSIGNED NOT NULL,
  `penilaian_sidang_id` bigint UNSIGNED NOT NULL,
  `aksi` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `peserta_sidang_id` bigint UNSIGNED NOT NULL,
  `penguji_sidang_id` bigint UNSIGNED NOT NULL,
  `kriteria_nilai_id` bigint UNSIGNED NOT NULL,
  `nilai_lama` decimal(5,2) DEFAULT NULL,
  `nilai_baru` decimal(5,2) DEFAULT NULL,
  `catatan_lama` text COLLATE utf8mb4_unicode_ci,
  `catatan_baru` text COLLATE utf8mb4_unicode_ci,
  `diubah_oleh_akun_id` bigint UNSIGNED DEFAULT NULL,
  `waktu_perubahan` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ;

--
-- Triggers `riwayat_penilaian`
--
DELIMITER $$
CREATE TRIGGER `trg_riwayat_penilaian_bd` BEFORE DELETE ON `riwayat_penilaian` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'riwayat_penilaian bersifat append-only';
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_riwayat_penilaian_bu` BEFORE UPDATE ON `riwayat_penilaian` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'riwayat_penilaian bersifat append-only';
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `role`
--

CREATE TABLE `role` (
  `id` bigint UNSIGNED NOT NULL,
  `nama` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role`
--

INSERT INTO `role` (`id`, `nama`, `deskripsi`) VALUES
(1, 'mahasiswa', 'Pengguna dengan akses mahasiswa'),
(2, 'dosen', 'Dosen (pembimbing/penguji ditentukan oleh penugasan)'),
(3, 'komite', 'Pengelola administrasi sistem');

-- --------------------------------------------------------

--
-- Table structure for table `role_akses`
--

CREATE TABLE `role_akses` (
  `id` bigint UNSIGNED NOT NULL,
  `role_id` bigint UNSIGNED NOT NULL,
  `akses_id` bigint UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_akses`
--

INSERT INTO `role_akses` (`id`, `role_id`, `akses_id`) VALUES
(179, 1, 2),
(178, 1, 3),
(180, 1, 4),
(182, 1, 6),
(181, 1, 7),
(183, 1, 8),
(160, 1, 10),
(159, 1, 11),
(161, 1, 12),
(163, 1, 14),
(162, 1, 15),
(164, 1, 16),
(187, 1, 20),
(186, 1, 24),
(188, 1, 28),
(189, 1, 32),
(184, 1, 36),
(185, 1, 40),
(169, 1, 46),
(170, 1, 48),
(165, 1, 52),
(176, 1, 58),
(175, 1, 59),
(177, 1, 60),
(172, 1, 61),
(173, 1, 62),
(171, 1, 63),
(174, 1, 64),
(167, 1, 66),
(166, 1, 67),
(168, 1, 68),
(138, 2, 4),
(139, 2, 8),
(129, 2, 10),
(130, 2, 12),
(132, 2, 14),
(133, 2, 16),
(150, 2, 20),
(147, 2, 21),
(148, 2, 22),
(146, 2, 23),
(149, 2, 24),
(151, 2, 28),
(152, 2, 32),
(141, 2, 34),
(140, 2, 35),
(142, 2, 36),
(144, 2, 38),
(143, 2, 39),
(145, 2, 40),
(153, 2, 44),
(136, 2, 48),
(134, 2, 52),
(137, 2, 64),
(135, 2, 68),
(128, 2, 130),
(131, 2, 131),
(37, 3, 1),
(38, 3, 2),
(36, 3, 3),
(39, 3, 4),
(42, 3, 5),
(43, 3, 6),
(41, 3, 7),
(44, 3, 8),
(3, 3, 9),
(4, 3, 10),
(2, 3, 11),
(5, 3, 12),
(8, 3, 13),
(9, 3, 14),
(7, 3, 15),
(10, 3, 16),
(52, 3, 17),
(53, 3, 18),
(51, 3, 19),
(54, 3, 20),
(48, 3, 21),
(49, 3, 22),
(47, 3, 23),
(50, 3, 24),
(56, 3, 25),
(57, 3, 26),
(55, 3, 27),
(58, 3, 28),
(60, 3, 29),
(61, 3, 30),
(59, 3, 31),
(62, 3, 32),
(45, 3, 36),
(46, 3, 40),
(64, 3, 41),
(65, 3, 42),
(63, 3, 43),
(66, 3, 44),
(24, 3, 45),
(25, 3, 46),
(23, 3, 47),
(26, 3, 48),
(12, 3, 49),
(13, 3, 50),
(11, 3, 51),
(14, 3, 52),
(20, 3, 53),
(21, 3, 54),
(19, 3, 55),
(22, 3, 56),
(32, 3, 57),
(33, 3, 58),
(31, 3, 59),
(34, 3, 60),
(28, 3, 61),
(29, 3, 62),
(27, 3, 63),
(30, 3, 64),
(16, 3, 65),
(17, 3, 66),
(15, 3, 67),
(18, 3, 68),
(35, 3, 128),
(40, 3, 129),
(1, 3, 130),
(6, 3, 131);

-- --------------------------------------------------------

--
-- Table structure for table `sidang`
--

CREATE TABLE `sidang` (
  `id` bigint UNSIGNED NOT NULL,
  `pendaftaran_sidang_id` bigint UNSIGNED NOT NULL,
  `kelompok_id` bigint UNSIGNED NOT NULL,
  `jenis_sidang` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `versi_kriteria_id` bigint UNSIGNED NOT NULL,
  `periode_akademik_id` bigint UNSIGNED NOT NULL COMMENT 'Periode TEMPAT sidang berlangsung; menentukan rubrik',
  `tanggal` date NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `lokasi` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'terjadwal',
  `waktu_finalisasi` datetime DEFAULT NULL COMMENT 'Terisi = nilai terkunci permanen',
  `difinalisasi_oleh_akun_id` bigint UNSIGNED DEFAULT NULL,
  `mode_penjadwalan` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `dijadwalkan_oleh_akun_id` bigint UNSIGNED DEFAULT NULL COMMENT 'NULL jika dijadwalkan otomatis oleh sistem',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

--
-- Triggers `sidang`
--
DELIMITER $$
CREATE TRIGGER `trg_sidang_ai` AFTER INSERT ON `sidang` FOR EACH ROW BEGIN
    UPDATE versi_kriteria SET dikunci = 1
    WHERE id = NEW.versi_kriteria_id AND dikunci = 0;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_sidang_bi` BEFORE INSERT ON `sidang` FOR EACH ROW BEGIN
    IF (SELECT status FROM versi_kriteria WHERE id = NEW.versi_kriteria_id) <> 'aktif' THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Versi kriteria yang dipakai sidang harus berstatus aktif';
    END IF;

    IF NEW.waktu_finalisasi IS NOT NULL THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang baru tidak boleh langsung difinalisasi';
    END IF;

    CALL sp_validasi_periode_sidang(NEW.periode_akademik_id, NEW.tanggal);

    CALL sp_validasi_jadwal_sidang(NEW.id, NEW.tanggal, NEW.jam_mulai,
                                   NEW.jam_selesai, NEW.lokasi, NEW.status);
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_sidang_bu` BEFORE UPDATE ON `sidang` FOR EACH ROW BEGIN
    DECLARE v_kriteria INT;

    IF OLD.waktu_finalisasi IS NOT NULL THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi dan tidak dapat diubah';
    END IF;

    IF NEW.versi_kriteria_id <> OLD.versi_kriteria_id THEN
        IF (SELECT status FROM versi_kriteria WHERE id = NEW.versi_kriteria_id) <> 'aktif' THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Versi kriteria yang dipakai sidang harus berstatus aktif';
        END IF;
        UPDATE versi_kriteria SET dikunci = 1
        WHERE id = NEW.versi_kriteria_id AND dikunci = 0;
    END IF;

    IF NEW.waktu_finalisasi IS NULL THEN
        CALL sp_validasi_periode_sidang(NEW.periode_akademik_id, NEW.tanggal);
        CALL sp_validasi_jadwal_sidang(OLD.id, NEW.tanggal, NEW.jam_mulai,
                                       NEW.jam_selesai, NEW.lokasi, NEW.status);
    ELSE
        -- Validasi finalisasi
        IF (SELECT COUNT(*) FROM penguji_sidang WHERE sidang_id = OLD.id) <> 3 THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Sidang harus memiliki tepat 3 penguji sebelum difinalisasi';
        END IF;

        IF NOT EXISTS (SELECT 1 FROM peserta_sidang
                       WHERE sidang_id = OLD.id AND status_kehadiran = 'hadir') THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Tidak ada peserta yang hadir';
        END IF;

        IF EXISTS (SELECT 1 FROM peserta_sidang
                   WHERE sidang_id = OLD.id AND status_kehadiran = 'belum_dikonfirmasi') THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Kehadiran seluruh peserta harus dikonfirmasi';
        END IF;

        SELECT COUNT(*) INTO v_kriteria
        FROM kriteria_nilai WHERE versi_kriteria_id = NEW.versi_kriteria_id;

        IF EXISTS (
            SELECT 1 FROM peserta_sidang ps
            WHERE ps.sidang_id = OLD.id AND ps.status_kehadiran = 'hadir'
              AND ((SELECT COUNT(*) FROM penilaian_sidang pn
                    WHERE pn.peserta_sidang_id = ps.id) <> 3 * v_kriteria
                   OR ps.nilai_akhir IS NULL OR ps.hasil IS NULL)
        ) THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Penilaian belum lengkap (3 penguji x semua kriteria) atau hasil belum dihitung';
        END IF;

        SET NEW.status = 'selesai';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `topik`
--

CREATE TABLE `topik` (
  `id` bigint UNSIGNED NOT NULL,
  `nama` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif'
) ;

-- --------------------------------------------------------

--
-- Table structure for table `versi_kriteria`
--

CREATE TABLE `versi_kriteria` (
  `id` bigint UNSIGNED NOT NULL,
  `periode_akademik_id` bigint UNSIGNED NOT NULL,
  `jenis_sidang` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `dikunci` tinyint(1) NOT NULL DEFAULT '0',
  `dikunci_pada` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `aktif_key` varchar(40) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS ((case when (`status` = _utf8mb4'aktif') then concat(`periode_akademik_id`,_utf8mb4'-',`jenis_sidang`) end)) VIRTUAL
) ;

--
-- Triggers `versi_kriteria`
--
DELIMITER $$
CREATE TRIGGER `trg_versi_kriteria_bu` BEFORE UPDATE ON `versi_kriteria` FOR EACH ROW BEGIN
    DECLARE v_total DECIMAL(7,2);

    IF OLD.dikunci = 1 THEN
        IF NEW.dikunci = 0 OR NEW.jenis_sidang <> OLD.jenis_sidang
           OR NEW.periode_akademik_id <> OLD.periode_akademik_id THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Versi kriteria sudah dikunci: buat versi baru untuk perubahan';
        END IF;
    ELSEIF NEW.dikunci = 1 THEN
        SELECT COALESCE(SUM(bobot), 0) INTO v_total
        FROM kriteria_nilai WHERE versi_kriteria_id = OLD.id;
        IF v_total <> 100 THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Total bobot kriteria dalam satu versi harus tepat 100';
        END IF;
        SET NEW.dikunci_pada = NOW();
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_fakta_penilaian`
-- (See below for the actual view)
--
CREATE TABLE `v_fakta_penilaian` (
`angkatan` smallint unsigned
,`bobot` decimal(5,2)
,`dosen_penguji_id` bigint unsigned
,`jenis_penelitian` varchar(12)
,`jenis_sidang` varchar(30)
,`jurusan` varchar(120)
,`kelompok_id` bigint unsigned
,`kriteria` varchar(120)
,`kriteria_id` bigint unsigned
,`mahasiswa_id` bigint unsigned
,`nama_kelompok` varchar(100)
,`nilai` decimal(5,2)
,`nim` varchar(25)
,`peran_penguji` varchar(30)
,`periode_id` bigint unsigned
,`periode_kelompok_id` bigint unsigned
,`program_studi` varchar(120)
,`semester` varchar(10)
,`sidang_id` bigint unsigned
,`tahun_ajaran` varchar(9)
,`tanggal_sidang` date
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_kesiapan_sidang`
-- (See below for the actual view)
--
CREATE TABLE `v_kesiapan_sidang` (
`bimbingan_selesai` int
,`disetujui_pembimbing` tinyint(1)
,`kelompok_id` bigint unsigned
,`mahasiswa_id` bigint unsigned
,`memenuhi_syarat` int
,`minimal_bimbingan` tinyint unsigned
,`nim` varchar(25)
,`tahap` varchar(10)
,`tanggal_layak_skripsi` date
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_ketua_kelompok`
-- (See below for the actual view)
--
CREATE TABLE `v_ketua_kelompok` (
`jenis_penelitian` varchar(12)
,`kelompok_id` bigint unsigned
,`ketua_mahasiswa_id` bigint unsigned
,`ketua_nama` varchar(120)
,`ketua_nim` varchar(25)
,`nama_kelompok` varchar(100)
,`periode_akademik_id` bigint unsigned
,`wajib_ketua_belum_ada` int
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_kompen_skripsi`
-- (See below for the actual view)
--
CREATE TABLE `v_kompen_skripsi` (
`batas_waktu` date
,`hari_terlambat` int
,`jumlah_kompen` decimal(26,2)
,`kelompok_id` bigint unsigned
,`mahasiswa_id` bigint unsigned
,`nim` varchar(25)
,`satuan_terlambat` bigint
,`syarat_terpenuhi_pada` date
,`tanggal_acuan` date
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_nilai_peserta`
-- (See below for the actual view)
--
CREATE TABLE `v_nilai_peserta` (
`jumlah_penguji_min` bigint
,`mahasiswa_id` bigint unsigned
,`nilai_hitung` decimal(33,2)
,`peserta_sidang_id` bigint unsigned
,`sidang_id` bigint unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_validasi_nilai_akhir`
-- (See below for the actual view)
--
CREATE TABLE `v_validasi_nilai_akhir` (
`mahasiswa_id` bigint unsigned
,`nilai_hitung` decimal(33,2)
,`nilai_tersimpan` decimal(5,2)
,`peserta_sidang_id` bigint unsigned
,`selisih` decimal(34,2)
,`sidang_id` bigint unsigned
);

-- --------------------------------------------------------

--
-- Structure for view `v_fakta_penilaian`
--
DROP TABLE IF EXISTS `v_fakta_penilaian`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_fakta_penilaian`  AS SELECT `pa`.`id` AS `periode_id`, `pa`.`tahun_ajaran` AS `tahun_ajaran`, `pa`.`semester` AS `semester`, `s`.`id` AS `sidang_id`, `s`.`jenis_sidang` AS `jenis_sidang`, `s`.`tanggal` AS `tanggal_sidang`, `kel`.`id` AS `kelompok_id`, `kel`.`nama_kelompok` AS `nama_kelompok`, `kel`.`jenis_penelitian` AS `jenis_penelitian`, `kel`.`periode_akademik_id` AS `periode_kelompok_id`, `m`.`id` AS `mahasiswa_id`, `m`.`nim` AS `nim`, `m`.`angkatan` AS `angkatan`, `pr`.`nama` AS `program_studi`, `j`.`nama` AS `jurusan`, `d`.`id` AS `dosen_penguji_id`, `pj`.`peran_penguji` AS `peran_penguji`, `kn`.`id` AS `kriteria_id`, `kn`.`nama` AS `kriteria`, `kn`.`bobot` AS `bobot`, `pn`.`nilai` AS `nilai` FROM ((((((((((`penilaian_sidang` `pn` join `peserta_sidang` `p` on((`p`.`id` = `pn`.`peserta_sidang_id`))) join `sidang` `s` on((`s`.`id` = `pn`.`sidang_id`))) join `kelompok` `kel` on((`kel`.`id` = `s`.`kelompok_id`))) join `periode_akademik` `pa` on((`pa`.`id` = `s`.`periode_akademik_id`))) join `mahasiswa` `m` on((`m`.`id` = `p`.`mahasiswa_id`))) join `program_studi` `pr` on((`pr`.`id` = `m`.`program_studi_id`))) join `jurusan` `j` on((`j`.`id` = `pr`.`jurusan_id`))) join `penguji_sidang` `pj` on((`pj`.`id` = `pn`.`penguji_sidang_id`))) join `dosen` `d` on((`d`.`id` = `pj`.`dosen_id`))) join `kriteria_nilai` `kn` on((`kn`.`id` = `pn`.`kriteria_nilai_id`)))  ;

-- --------------------------------------------------------

--
-- Structure for view `v_kesiapan_sidang`
--
DROP TABLE IF EXISTS `v_kesiapan_sidang`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_kesiapan_sidang`  AS SELECT `y`.`kelompok_id` AS `kelompok_id`, `y`.`mahasiswa_id` AS `mahasiswa_id`, `y`.`nim` AS `nim`, `y`.`tahap` AS `tahap`, `y`.`minimal_bimbingan` AS `minimal_bimbingan`, `y`.`bimbingan_selesai` AS `bimbingan_selesai`, `y`.`disetujui_pembimbing` AS `disetujui_pembimbing`, `y`.`tanggal_layak_skripsi` AS `tanggal_layak_skripsi`, ((`y`.`bimbingan_selesai` >= `y`.`minimal_bimbingan`) and (`y`.`disetujui_pembimbing` = 1) and ((`y`.`tahap` = 'proposal') or ((`y`.`tanggal_layak_skripsi` is not null) and (`y`.`tanggal_layak_skripsi` <= curdate())))) AS `memenuhi_syarat` FROM (select `ak`.`kelompok_id` AS `kelompok_id`,`ak`.`mahasiswa_id` AS `mahasiswa_id`,`m`.`nim` AS `nim`,`t`.`tahap` AS `tahap`,`t`.`minimal_bimbingan` AS `minimal_bimbingan`,`fn_bimbingan_selesai`(`ak`.`mahasiswa_id`,`t`.`tahap`) AS `bimbingan_selesai`,`fn_disetujui_pembimbing`(`ak`.`kelompok_id`,`ak`.`mahasiswa_id`,`t`.`tahap`) AS `disetujui_pembimbing`,(case when (`t`.`tahap` = 'skripsi') then `fn_tanggal_layak_skripsi`(`ak`.`kelompok_id`,`ak`.`mahasiswa_id`) end) AS `tanggal_layak_skripsi` from ((`anggota_kelompok` `ak` join `mahasiswa` `m` on((`m`.`id` = `ak`.`mahasiswa_id`))) join `aturan_tahap` `t`) where (`ak`.`status_konfirmasi` = 'disetujui')) AS `y`  ;

-- --------------------------------------------------------

--
-- Structure for view `v_ketua_kelompok`
--
DROP TABLE IF EXISTS `v_ketua_kelompok`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_ketua_kelompok`  AS SELECT `k`.`id` AS `kelompok_id`, `k`.`periode_akademik_id` AS `periode_akademik_id`, `k`.`nama_kelompok` AS `nama_kelompok`, `k`.`jenis_penelitian` AS `jenis_penelitian`, `m`.`id` AS `ketua_mahasiswa_id`, `m`.`nim` AS `ketua_nim`, `m`.`nama` AS `ketua_nama`, ((`k`.`jenis_penelitian` = 'kelompok') and (`m`.`id` is null)) AS `wajib_ketua_belum_ada` FROM ((`kelompok` `k` left join `anggota_kelompok` `ak` on(((`ak`.`kelompok_id` = `k`.`id`) and (`ak`.`peran` = 'ketua') and (`ak`.`status_konfirmasi` in ('menunggu','disetujui'))))) left join `mahasiswa` `m` on((`m`.`id` = `ak`.`mahasiswa_id`)))  ;

-- --------------------------------------------------------

--
-- Structure for view `v_kompen_skripsi`
--
DROP TABLE IF EXISTS `v_kompen_skripsi`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_kompen_skripsi`  AS SELECT `z`.`kelompok_id` AS `kelompok_id`, `z`.`mahasiswa_id` AS `mahasiswa_id`, `z`.`nim` AS `nim`, `z`.`batas_waktu` AS `batas_waktu`, `z`.`syarat_terpenuhi_pada` AS `syarat_terpenuhi_pada`, coalesce(`z`.`syarat_terpenuhi_pada`,curdate()) AS `tanggal_acuan`, greatest((to_days(coalesce(`z`.`syarat_terpenuhi_pada`,curdate())) - to_days(`z`.`batas_waktu`)),0) AS `hari_terlambat`, ceiling((greatest((to_days(coalesce(`z`.`syarat_terpenuhi_pada`,curdate())) - to_days(`z`.`batas_waktu`)),0) / `z`.`satuan_hari`)) AS `satuan_terlambat`, (ceiling((greatest((to_days(coalesce(`z`.`syarat_terpenuhi_pada`,curdate())) - to_days(`z`.`batas_waktu`)),0) / `z`.`satuan_hari`)) * `z`.`kompen_per_satuan`) AS `jumlah_kompen` FROM (select `ak`.`kelompok_id` AS `kelompok_id`,`ak`.`mahasiswa_id` AS `mahasiswa_id`,`m`.`nim` AS `nim`,`ako`.`batas_waktu` AS `batas_waktu`,`ako`.`satuan_hari` AS `satuan_hari`,`ako`.`kompen_per_satuan` AS `kompen_per_satuan`,`fn_tanggal_syarat_terpenuhi`(`ak`.`kelompok_id`,`ak`.`mahasiswa_id`,'skripsi') AS `syarat_terpenuhi_pada` from (((`anggota_kelompok` `ak` join `kelompok` `k` on((`k`.`id` = `ak`.`kelompok_id`))) join `aturan_kompen` `ako` on((`ako`.`periode_akademik_id` = `k`.`periode_akademik_id`))) join `mahasiswa` `m` on((`m`.`id` = `ak`.`mahasiswa_id`))) where ((`ak`.`status_konfirmasi` = 'disetujui') and (`fn_tanggal_layak_skripsi`(`ak`.`kelompok_id`,`ak`.`mahasiswa_id`) is not null))) AS `z`  ;

-- --------------------------------------------------------

--
-- Structure for view `v_nilai_peserta`
--
DROP TABLE IF EXISTS `v_nilai_peserta`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_nilai_peserta`  AS SELECT `x`.`peserta_sidang_id` AS `peserta_sidang_id`, `ps`.`sidang_id` AS `sidang_id`, `ps`.`mahasiswa_id` AS `mahasiswa_id`, round((sum((`x`.`rata_nilai` * `k`.`bobot`)) / sum(`k`.`bobot`)),2) AS `nilai_hitung`, min(`x`.`jumlah_penguji`) AS `jumlah_penguji_min` FROM (((select `penilaian_sidang`.`peserta_sidang_id` AS `peserta_sidang_id`,`penilaian_sidang`.`kriteria_nilai_id` AS `kriteria_nilai_id`,avg(`penilaian_sidang`.`nilai`) AS `rata_nilai`,count(0) AS `jumlah_penguji` from `penilaian_sidang` group by `penilaian_sidang`.`peserta_sidang_id`,`penilaian_sidang`.`kriteria_nilai_id`) `x` join `kriteria_nilai` `k` on((`k`.`id` = `x`.`kriteria_nilai_id`))) join `peserta_sidang` `ps` on((`ps`.`id` = `x`.`peserta_sidang_id`))) GROUP BY `x`.`peserta_sidang_id`, `ps`.`sidang_id`, `ps`.`mahasiswa_id`  ;

-- --------------------------------------------------------

--
-- Structure for view `v_validasi_nilai_akhir`
--
DROP TABLE IF EXISTS `v_validasi_nilai_akhir`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_validasi_nilai_akhir`  AS SELECT `ps`.`id` AS `peserta_sidang_id`, `ps`.`sidang_id` AS `sidang_id`, `ps`.`mahasiswa_id` AS `mahasiswa_id`, `ps`.`nilai_akhir` AS `nilai_tersimpan`, `v`.`nilai_hitung` AS `nilai_hitung`, round((`ps`.`nilai_akhir` - `v`.`nilai_hitung`),2) AS `selisih` FROM (`peserta_sidang` `ps` join `v_nilai_peserta` `v` on((`v`.`peserta_sidang_id` = `ps`.`id`))) WHERE ((`ps`.`nilai_akhir` is not null) AND (`ps`.`nilai_akhir` <> `v`.`nilai_hitung`))  ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `akses`
--
ALTER TABLE `akses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_akses_module_permission` (`module`,`permission`);

--
-- Indexes for table `akun`
--
ALTER TABLE `akun`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `uq_akun_id_tipe` (`id`,`tipe_profil`);

--
-- Indexes for table `akun_role`
--
ALTER TABLE `akun_role`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_akun_role` (`akun_id`,`role_id`),
  ADD KEY `idx_akun_role_role` (`role_id`);

--
-- Indexes for table `anggota_kelompok`
--
ALTER TABLE `anggota_kelompok`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_anggota_kelompok` (`kelompok_id`,`mahasiswa_id`),
  ADD UNIQUE KEY `uq_satu_ketua_aktif` (`ketua_aktif_key`),
  ADD UNIQUE KEY `uq_satu_kelompok_aktif_per_periode` (`periode_akademik_id`,`mahasiswa_aktif_key`),
  ADD KEY `idx_anggota_mahasiswa` (`mahasiswa_id`),
  ADD KEY `fk_anggota_kelompok_periode` (`kelompok_id`,`periode_akademik_id`);

--
-- Indexes for table `aturan_kompen`
--
ALTER TABLE `aturan_kompen`
  ADD PRIMARY KEY (`periode_akademik_id`);

--
-- Indexes for table `aturan_tahap`
--
ALTER TABLE `aturan_tahap`
  ADD PRIMARY KEY (`tahap`);

--
-- Indexes for table `bimbingan`
--
ALTER TABLE `bimbingan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_bimbingan_jadwal_mahasiswa` (`jadwal_bimbingan_id`,`mahasiswa_id`),
  ADD KEY `idx_bimbingan_mahasiswa_tahap` (`mahasiswa_id`,`tahap`,`status`);

--
-- Indexes for table `data_pribadi_mahasiswa`
--
ALTER TABLE `data_pribadi_mahasiswa`
  ADD PRIMARY KEY (`mahasiswa_id`);

--
-- Indexes for table `dosen`
--
ALTER TABLE `dosen`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `akun_id` (`akun_id`),
  ADD UNIQUE KEY `nip` (`nip`),
  ADD KEY `fk_dosen_akun` (`akun_id`,`tipe_profil`);

--
-- Indexes for table `dosen_pembimbing_kelompok`
--
ALTER TABLE `dosen_pembimbing_kelompok`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_dpk_satu_aktif` (`aktif_key`),
  ADD KEY `idx_dpk_kelompok_status` (`kelompok_id`,`status`),
  ADD KEY `idx_dpk_dosen` (`dosen_id`);

--
-- Indexes for table `jadwal_bimbingan`
--
ALTER TABLE `jadwal_bimbingan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_jadwal_bimbingan_dosen_tanggal` (`dosen_id`,`tanggal`);

--
-- Indexes for table `jadwal_kegiatan`
--
ALTER TABLE `jadwal_kegiatan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_jadwal_kegiatan_periode` (`periode_akademik_id`);

--
-- Indexes for table `jurusan`
--
ALTER TABLE `jurusan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`),
  ADD UNIQUE KEY `nama` (`nama`);

--
-- Indexes for table `kelas`
--
ALTER TABLE `kelas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_kelas_prodi_nama` (`program_studi_id`,`nama`),
  ADD UNIQUE KEY `uq_kelas_id_prodi` (`id`,`program_studi_id`);

--
-- Indexes for table `kelompok`
--
ALTER TABLE `kelompok`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_kelompok_id_periode` (`id`,`periode_akademik_id`),
  ADD UNIQUE KEY `uq_kelompok_periode_nama` (`periode_akademik_id`,`nama_kelompok`),
  ADD KEY `idx_kelompok_periode_status` (`periode_akademik_id`,`status`);

--
-- Indexes for table `komite`
--
ALTER TABLE `komite`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `akun_id` (`akun_id`),
  ADD UNIQUE KEY `nip` (`nip`),
  ADD KEY `fk_komite_akun` (`akun_id`,`tipe_profil`);

--
-- Indexes for table `kriteria_nilai`
--
ALTER TABLE `kriteria_nilai`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_kriteria_versi_nama` (`versi_kriteria_id`,`nama`),
  ADD UNIQUE KEY `uq_kriteria_id_versi` (`id`,`versi_kriteria_id`);

--
-- Indexes for table `logbook_mahasiswa`
--
ALTER TABLE `logbook_mahasiswa`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_logbook_bimbingan` (`bimbingan_id`);

--
-- Indexes for table `riwayat_logbook_mahasiswa`
--
ALTER TABLE `riwayat_logbook_mahasiswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_riwayat_logbook_versi` (`logbook_id`,`versi`);

--
-- Indexes for table `mahasiswa`
--
ALTER TABLE `mahasiswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `akun_id` (`akun_id`),
  ADD UNIQUE KEY `nim` (`nim`),
  ADD KEY `idx_mahasiswa_prodi` (`program_studi_id`),
  ADD KEY `idx_mahasiswa_kelas` (`kelas_id`,`program_studi_id`),
  ADD KEY `fk_mahasiswa_akun` (`akun_id`,`tipe_profil`);

--
-- Indexes for table `orang_tua`
--
ALTER TABLE `orang_tua`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orang_tua_mahasiswa`
--
ALTER TABLE `orang_tua_mahasiswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_orang_tua_mahasiswa` (`mahasiswa_id`,`orang_tua_id`),
  ADD KEY `idx_otm_orang_tua` (`orang_tua_id`);

--
-- Indexes for table `pembahasan`
--
ALTER TABLE `pembahasan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_pembahasan_id_mahasiswa` (`id`,`mahasiswa_id`),
  ADD KEY `idx_pembahasan_mahasiswa` (`mahasiswa_id`),
  ADD KEY `idx_pembahasan_topik` (`topik_id`);

--
-- Indexes for table `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kelompok_id` (`kelompok_id`),
  ADD UNIQUE KEY `uq_pendaftaran_id_kelompok` (`id`,`kelompok_id`),
  ADD KEY `idx_pendaftaran_dosen` (`pilihan_dosen_id`);

--
-- Indexes for table `pendaftaran_pembahasan`
--
ALTER TABLE `pendaftaran_pembahasan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_pendaftaran_mahasiswa` (`pendaftaran_id`,`mahasiswa_id`),
  ADD UNIQUE KEY `uq_pendaftaran_pembahasan` (`pendaftaran_id`,`pembahasan_id`),
  ADD KEY `idx_pp_kelompok_mahasiswa` (`kelompok_id`,`mahasiswa_id`),
  ADD KEY `idx_pp_pembahasan` (`pembahasan_id`,`mahasiswa_id`),
  ADD KEY `fk_pp_pendaftaran_kelompok` (`pendaftaran_id`,`kelompok_id`);

--
-- Indexes for table `pendaftaran_sidang`
--
ALTER TABLE `pendaftaran_sidang`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_pendaftaran_sidang_percobaan` (`pendaftaran_id`,`jenis_sidang`,`percobaan_ke`),
  ADD UNIQUE KEY `uq_ps_id_kelompok_jenis` (`id`,`kelompok_id`,`jenis_sidang`),
  ADD KEY `idx_ps_kelompok` (`kelompok_id`),
  ADD KEY `fk_ps_pendaftaran_kelompok` (`pendaftaran_id`,`kelompok_id`);

--
-- Indexes for table `penguji_sidang`
--
ALTER TABLE `penguji_sidang`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_penguji_sidang_dosen` (`sidang_id`,`dosen_id`),
  ADD UNIQUE KEY `uq_penguji_sidang_peran` (`sidang_id`,`peran_penguji`),
  ADD UNIQUE KEY `uq_penguji_id_sidang` (`id`,`sidang_id`),
  ADD KEY `idx_penguji_dosen` (`dosen_id`);

--
-- Indexes for table `penilaian_sidang`
--
ALTER TABLE `penilaian_sidang`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_penilaian_detail` (`peserta_sidang_id`,`penguji_sidang_id`,`kriteria_nilai_id`),
  ADD KEY `idx_penilaian_peserta_sidang` (`peserta_sidang_id`,`sidang_id`),
  ADD KEY `idx_penilaian_penguji_sidang` (`penguji_sidang_id`,`sidang_id`),
  ADD KEY `idx_penilaian_sidang_versi` (`sidang_id`,`versi_kriteria_id`),
  ADD KEY `idx_penilaian_kriteria_versi` (`kriteria_nilai_id`,`versi_kriteria_id`);

--
-- Indexes for table `periode_akademik`
--
ALTER TABLE `periode_akademik`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_periode` (`tahun_ajaran`,`semester`);

--
-- Indexes for table `persetujuan_pembimbing`
--
ALTER TABLE `persetujuan_pembimbing`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_persetujuan` (`kelompok_id`,`mahasiswa_id`,`tahap`),
  ADD KEY `idx_persetujuan_mahasiswa` (`mahasiswa_id`,`tahap`,`status`),
  ADD KEY `idx_persetujuan_dosen` (`dosen_id`);

--
-- Indexes for table `peserta_sidang`
--
ALTER TABLE `peserta_sidang`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_peserta_sidang_mahasiswa` (`sidang_id`,`mahasiswa_id`),
  ADD UNIQUE KEY `uq_peserta_id_sidang` (`id`,`sidang_id`),
  ADD KEY `idx_peserta_kelompok_mahasiswa` (`kelompok_id`,`mahasiswa_id`),
  ADD KEY `fk_peserta_sidang_kelompok` (`sidang_id`,`kelompok_id`);

--
-- Indexes for table `program_studi`
--
ALTER TABLE `program_studi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`),
  ADD UNIQUE KEY `uq_prodi_jurusan_nama` (`jurusan_id`,`nama`);

--
-- Indexes for table `referensi_pembahasan`
--
ALTER TABLE `referensi_pembahasan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_referensi_pembahasan` (`pembahasan_id`);

--
-- Indexes for table `riwayat_penilaian`
--
ALTER TABLE `riwayat_penilaian`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_riwayat_penilaian` (`penilaian_sidang_id`,`waktu_perubahan`),
  ADD KEY `idx_riwayat_peserta` (`peserta_sidang_id`);

--
-- Indexes for table `role`
--
ALTER TABLE `role`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama` (`nama`);

--
-- Indexes for table `role_akses`
--
ALTER TABLE `role_akses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_role_akses` (`role_id`,`akses_id`),
  ADD KEY `idx_role_akses_akses` (`akses_id`);

--
-- Indexes for table `sidang`
--
ALTER TABLE `sidang`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pendaftaran_sidang_id` (`pendaftaran_sidang_id`),
  ADD UNIQUE KEY `uq_sidang_id_kelompok` (`id`,`kelompok_id`),
  ADD UNIQUE KEY `uq_sidang_id_versi` (`id`,`versi_kriteria_id`),
  ADD KEY `idx_sidang_tanggal` (`tanggal`,`lokasi`),
  ADD KEY `idx_sidang_kelompok` (`kelompok_id`),
  ADD KEY `idx_sidang_versi` (`versi_kriteria_id`,`jenis_sidang`,`periode_akademik_id`),
  ADD KEY `idx_sidang_periode` (`periode_akademik_id`,`jenis_sidang`),
  ADD KEY `idx_sidang_final_akun` (`difinalisasi_oleh_akun_id`),
  ADD KEY `idx_sidang_dijadwalkan_akun` (`dijadwalkan_oleh_akun_id`),
  ADD KEY `fk_sidang_pendaftaran_kelompok` (`pendaftaran_sidang_id`,`kelompok_id`,`jenis_sidang`);

--
-- Indexes for table `topik`
--
ALTER TABLE `topik`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama` (`nama`);

--
-- Indexes for table `versi_kriteria`
--
ALTER TABLE `versi_kriteria`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_versi_periode_jenis_nama` (`periode_akademik_id`,`jenis_sidang`,`nama`),
  ADD UNIQUE KEY `uq_versi_id_jenis_periode` (`id`,`jenis_sidang`,`periode_akademik_id`),
  ADD UNIQUE KEY `uq_versi_satu_aktif` (`aktif_key`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `akses`
--
ALTER TABLE `akses`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `akun`
--
ALTER TABLE `akun`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `akun_role`
--
ALTER TABLE `akun_role`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `anggota_kelompok`
--
ALTER TABLE `anggota_kelompok`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bimbingan`
--
ALTER TABLE `bimbingan`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dosen`
--
ALTER TABLE `dosen`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dosen_pembimbing_kelompok`
--
ALTER TABLE `dosen_pembimbing_kelompok`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jadwal_bimbingan`
--
ALTER TABLE `jadwal_bimbingan`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jadwal_kegiatan`
--
ALTER TABLE `jadwal_kegiatan`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jurusan`
--
ALTER TABLE `jurusan`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kelas`
--
ALTER TABLE `kelas`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kelompok`
--
ALTER TABLE `kelompok`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `komite`
--
ALTER TABLE `komite`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kriteria_nilai`
--
ALTER TABLE `kriteria_nilai`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `logbook_mahasiswa`
--
ALTER TABLE `logbook_mahasiswa`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `riwayat_logbook_mahasiswa`
--
ALTER TABLE `riwayat_logbook_mahasiswa`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mahasiswa`
--
ALTER TABLE `mahasiswa`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orang_tua`
--
ALTER TABLE `orang_tua`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orang_tua_mahasiswa`
--
ALTER TABLE `orang_tua_mahasiswa`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pembahasan`
--
ALTER TABLE `pembahasan`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pendaftaran`
--
ALTER TABLE `pendaftaran`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pendaftaran_pembahasan`
--
ALTER TABLE `pendaftaran_pembahasan`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pendaftaran_sidang`
--
ALTER TABLE `pendaftaran_sidang`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `penguji_sidang`
--
ALTER TABLE `penguji_sidang`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `penilaian_sidang`
--
ALTER TABLE `penilaian_sidang`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `periode_akademik`
--
ALTER TABLE `periode_akademik`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `persetujuan_pembimbing`
--
ALTER TABLE `persetujuan_pembimbing`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `peserta_sidang`
--
ALTER TABLE `peserta_sidang`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `program_studi`
--
ALTER TABLE `program_studi`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `referensi_pembahasan`
--
ALTER TABLE `referensi_pembahasan`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `riwayat_penilaian`
--
ALTER TABLE `riwayat_penilaian`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `role`
--
ALTER TABLE `role`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `role_akses`
--
ALTER TABLE `role_akses`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=190;

--
-- AUTO_INCREMENT for table `sidang`
--
ALTER TABLE `sidang`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `topik`
--
ALTER TABLE `topik`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `versi_kriteria`
--
ALTER TABLE `versi_kriteria`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `akun_role`
--
ALTER TABLE `akun_role`
  ADD CONSTRAINT `fk_akun_role_akun` FOREIGN KEY (`akun_id`) REFERENCES `akun` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_akun_role_role` FOREIGN KEY (`role_id`) REFERENCES `role` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `anggota_kelompok`
--
ALTER TABLE `anggota_kelompok`
  ADD CONSTRAINT `fk_anggota_kelompok_periode` FOREIGN KEY (`kelompok_id`,`periode_akademik_id`) REFERENCES `kelompok` (`id`, `periode_akademik_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_anggota_mahasiswa` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `aturan_kompen`
--
ALTER TABLE `aturan_kompen`
  ADD CONSTRAINT `fk_aturan_kompen_periode` FOREIGN KEY (`periode_akademik_id`) REFERENCES `periode_akademik` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `bimbingan`
--
ALTER TABLE `bimbingan`
  ADD CONSTRAINT `fk_bimbingan_jadwal` FOREIGN KEY (`jadwal_bimbingan_id`) REFERENCES `jadwal_bimbingan` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_bimbingan_mahasiswa` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `data_pribadi_mahasiswa`
--
ALTER TABLE `data_pribadi_mahasiswa`
  ADD CONSTRAINT `fk_dpm_mahasiswa` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `dosen`
--
ALTER TABLE `dosen`
  ADD CONSTRAINT `fk_dosen_akun` FOREIGN KEY (`akun_id`,`tipe_profil`) REFERENCES `akun` (`id`, `tipe_profil`) ON DELETE RESTRICT;

--
-- Constraints for table `dosen_pembimbing_kelompok`
--
ALTER TABLE `dosen_pembimbing_kelompok`
  ADD CONSTRAINT `fk_dpk_dosen` FOREIGN KEY (`dosen_id`) REFERENCES `dosen` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_dpk_kelompok` FOREIGN KEY (`kelompok_id`) REFERENCES `kelompok` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `jadwal_bimbingan`
--
ALTER TABLE `jadwal_bimbingan`
  ADD CONSTRAINT `fk_jadwal_bimbingan_dosen` FOREIGN KEY (`dosen_id`) REFERENCES `dosen` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `jadwal_kegiatan`
--
ALTER TABLE `jadwal_kegiatan`
  ADD CONSTRAINT `fk_jadwal_kegiatan_periode` FOREIGN KEY (`periode_akademik_id`) REFERENCES `periode_akademik` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `kelas`
--
ALTER TABLE `kelas`
  ADD CONSTRAINT `fk_kelas_prodi` FOREIGN KEY (`program_studi_id`) REFERENCES `program_studi` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `kelompok`
--
ALTER TABLE `kelompok`
  ADD CONSTRAINT `fk_kelompok_periode` FOREIGN KEY (`periode_akademik_id`) REFERENCES `periode_akademik` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `komite`
--
ALTER TABLE `komite`
  ADD CONSTRAINT `fk_komite_akun` FOREIGN KEY (`akun_id`,`tipe_profil`) REFERENCES `akun` (`id`, `tipe_profil`) ON DELETE RESTRICT;

--
-- Constraints for table `kriteria_nilai`
--
ALTER TABLE `kriteria_nilai`
  ADD CONSTRAINT `fk_kriteria_versi` FOREIGN KEY (`versi_kriteria_id`) REFERENCES `versi_kriteria` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `logbook_mahasiswa`
--
ALTER TABLE `logbook_mahasiswa`
  ADD CONSTRAINT `fk_logbook_bimbingan` FOREIGN KEY (`bimbingan_id`) REFERENCES `bimbingan` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `riwayat_logbook_mahasiswa`
--
ALTER TABLE `riwayat_logbook_mahasiswa`
  ADD CONSTRAINT `fk_riwayat_logbook_mahasiswa` FOREIGN KEY (`logbook_id`) REFERENCES `logbook_mahasiswa` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `mahasiswa`
--
ALTER TABLE `mahasiswa`
  ADD CONSTRAINT `fk_mahasiswa_akun` FOREIGN KEY (`akun_id`,`tipe_profil`) REFERENCES `akun` (`id`, `tipe_profil`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_mahasiswa_kelas_prodi` FOREIGN KEY (`kelas_id`,`program_studi_id`) REFERENCES `kelas` (`id`, `program_studi_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_mahasiswa_prodi` FOREIGN KEY (`program_studi_id`) REFERENCES `program_studi` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `orang_tua_mahasiswa`
--
ALTER TABLE `orang_tua_mahasiswa`
  ADD CONSTRAINT `fk_otm_mahasiswa` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_otm_orang_tua` FOREIGN KEY (`orang_tua_id`) REFERENCES `orang_tua` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `pembahasan`
--
ALTER TABLE `pembahasan`
  ADD CONSTRAINT `fk_pembahasan_mahasiswa` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_pembahasan_topik` FOREIGN KEY (`topik_id`) REFERENCES `topik` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD CONSTRAINT `fk_pendaftaran_kelompok` FOREIGN KEY (`kelompok_id`) REFERENCES `kelompok` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_pendaftaran_pilihan_dosen` FOREIGN KEY (`pilihan_dosen_id`) REFERENCES `dosen` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `pendaftaran_pembahasan`
--
ALTER TABLE `pendaftaran_pembahasan`
  ADD CONSTRAINT `fk_pp_anggota_kelompok` FOREIGN KEY (`kelompok_id`,`mahasiswa_id`) REFERENCES `anggota_kelompok` (`kelompok_id`, `mahasiswa_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_pp_pembahasan_pemilik` FOREIGN KEY (`pembahasan_id`,`mahasiswa_id`) REFERENCES `pembahasan` (`id`, `mahasiswa_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_pp_pendaftaran_kelompok` FOREIGN KEY (`pendaftaran_id`,`kelompok_id`) REFERENCES `pendaftaran` (`id`, `kelompok_id`) ON DELETE CASCADE;

--
-- Constraints for table `pendaftaran_sidang`
--
ALTER TABLE `pendaftaran_sidang`
  ADD CONSTRAINT `fk_ps_pendaftaran_kelompok` FOREIGN KEY (`pendaftaran_id`,`kelompok_id`) REFERENCES `pendaftaran` (`id`, `kelompok_id`) ON DELETE RESTRICT;

--
-- Constraints for table `penguji_sidang`
--
ALTER TABLE `penguji_sidang`
  ADD CONSTRAINT `fk_penguji_dosen` FOREIGN KEY (`dosen_id`) REFERENCES `dosen` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_penguji_sidang` FOREIGN KEY (`sidang_id`) REFERENCES `sidang` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `penilaian_sidang`
--
ALTER TABLE `penilaian_sidang`
  ADD CONSTRAINT `fk_penilaian_kriteria_versi` FOREIGN KEY (`kriteria_nilai_id`,`versi_kriteria_id`) REFERENCES `kriteria_nilai` (`id`, `versi_kriteria_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_penilaian_penguji_sidang` FOREIGN KEY (`penguji_sidang_id`,`sidang_id`) REFERENCES `penguji_sidang` (`id`, `sidang_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_penilaian_peserta_sidang` FOREIGN KEY (`peserta_sidang_id`,`sidang_id`) REFERENCES `peserta_sidang` (`id`, `sidang_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_penilaian_sidang_versi` FOREIGN KEY (`sidang_id`,`versi_kriteria_id`) REFERENCES `sidang` (`id`, `versi_kriteria_id`) ON DELETE RESTRICT;

--
-- Constraints for table `persetujuan_pembimbing`
--
ALTER TABLE `persetujuan_pembimbing`
  ADD CONSTRAINT `fk_persetujuan_anggota` FOREIGN KEY (`kelompok_id`,`mahasiswa_id`) REFERENCES `anggota_kelompok` (`kelompok_id`, `mahasiswa_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_persetujuan_dosen` FOREIGN KEY (`dosen_id`) REFERENCES `dosen` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `peserta_sidang`
--
ALTER TABLE `peserta_sidang`
  ADD CONSTRAINT `fk_peserta_anggota_kelompok` FOREIGN KEY (`kelompok_id`,`mahasiswa_id`) REFERENCES `anggota_kelompok` (`kelompok_id`, `mahasiswa_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_peserta_sidang_kelompok` FOREIGN KEY (`sidang_id`,`kelompok_id`) REFERENCES `sidang` (`id`, `kelompok_id`) ON DELETE RESTRICT;

--
-- Constraints for table `program_studi`
--
ALTER TABLE `program_studi`
  ADD CONSTRAINT `fk_prodi_jurusan` FOREIGN KEY (`jurusan_id`) REFERENCES `jurusan` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `referensi_pembahasan`
--
ALTER TABLE `referensi_pembahasan`
  ADD CONSTRAINT `fk_referensi_pembahasan` FOREIGN KEY (`pembahasan_id`) REFERENCES `pembahasan` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `role_akses`
--
ALTER TABLE `role_akses`
  ADD CONSTRAINT `fk_role_akses_akses` FOREIGN KEY (`akses_id`) REFERENCES `akses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_role_akses_role` FOREIGN KEY (`role_id`) REFERENCES `role` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sidang`
--
ALTER TABLE `sidang`
  ADD CONSTRAINT `fk_sidang_dijadwalkan_akun` FOREIGN KEY (`dijadwalkan_oleh_akun_id`) REFERENCES `akun` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_sidang_final_akun` FOREIGN KEY (`difinalisasi_oleh_akun_id`) REFERENCES `akun` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_sidang_pendaftaran_kelompok` FOREIGN KEY (`pendaftaran_sidang_id`,`kelompok_id`,`jenis_sidang`) REFERENCES `pendaftaran_sidang` (`id`, `kelompok_id`, `jenis_sidang`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_sidang_versi_jenis_periode` FOREIGN KEY (`versi_kriteria_id`,`jenis_sidang`,`periode_akademik_id`) REFERENCES `versi_kriteria` (`id`, `jenis_sidang`, `periode_akademik_id`) ON DELETE RESTRICT;

--
-- Constraints for table `versi_kriteria`
--
ALTER TABLE `versi_kriteria`
  ADD CONSTRAINT `fk_versi_periode` FOREIGN KEY (`periode_akademik_id`) REFERENCES `periode_akademik` (`id`) ON DELETE RESTRICT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
