<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * TIDAK DIDUKUNG API Phinx: trigger (35).
 */
final class CreateTriggers extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_anggota_kelompok_bi` BEFORE INSERT ON `anggota_kelompok` FOR EACH ROW BEGIN
    -- Satu mahasiswa hanya boleh punya satu keanggotaan aktif (menunggu/disetujui) per periode akademik.
    -- Periode diambil dari kelompok, karena anggota_kelompok tidak lagi menyimpan periode_akademik_id.
    IF NEW.status_konfirmasi IN ('menunggu', 'disetujui')
       AND EXISTS (SELECT 1
                   FROM anggota_kelompok ak
                   JOIN kelompok k ON k.id = ak.kelompok_id
                   WHERE ak.mahasiswa_id = NEW.mahasiswa_id
                     AND ak.status_konfirmasi IN ('menunggu', 'disetujui')
                     AND k.periode_akademik_id = (SELECT periode_akademik_id FROM kelompok
                                                  WHERE id = NEW.kelompok_id)) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Mahasiswa sudah menjadi anggota aktif kelompok lain pada periode akademik yang sama';
    END IF;
END
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_anggota_kelompok_bu` BEFORE UPDATE ON `anggota_kelompok` FOR EACH ROW BEGIN
    -- Satu mahasiswa hanya boleh punya satu keanggotaan aktif (menunggu/disetujui) per periode akademik.
    -- Periode diambil dari kelompok, karena anggota_kelompok tidak lagi menyimpan periode_akademik_id.
    IF NEW.status_konfirmasi IN ('menunggu', 'disetujui')
       AND EXISTS (SELECT 1
                   FROM anggota_kelompok ak
                   JOIN kelompok k ON k.id = ak.kelompok_id
                   WHERE ak.mahasiswa_id = NEW.mahasiswa_id
                     AND ak.id <> OLD.id
                     AND ak.status_konfirmasi IN ('menunggu', 'disetujui')
                     AND k.periode_akademik_id = (SELECT periode_akademik_id FROM kelompok
                                                  WHERE id = NEW.kelompok_id)) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Mahasiswa sudah menjadi anggota aktif kelompok lain pada periode akademik yang sama';
    END IF;
END
SQL);

        $this->execute(<<<'SQL'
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
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_dpk_bi` BEFORE INSERT ON `dosen_pembimbing_kelompok` FOR EACH ROW BEGIN
    IF EXISTS (SELECT 1 FROM penguji_sidang p
               JOIN sidang s ON s.id = p.sidang_id
               WHERE s.kelompok_id = NEW.kelompok_id AND p.dosen_id = NEW.dosen_id) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Dosen sudah menjadi penguji kelompok ini: tidak boleh menjadi pembimbing';
    END IF;
END
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_dpk_bu` BEFORE UPDATE ON `dosen_pembimbing_kelompok` FOR EACH ROW BEGIN
    IF (NEW.dosen_id <> OLD.dosen_id OR NEW.kelompok_id <> OLD.kelompok_id)
       AND EXISTS (SELECT 1 FROM penguji_sidang p
                   JOIN sidang s ON s.id = p.sidang_id
                   WHERE s.kelompok_id = NEW.kelompok_id AND p.dosen_id = NEW.dosen_id) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Dosen sudah menjadi penguji kelompok ini: tidak boleh menjadi pembimbing';
    END IF;
END
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_jadwal_bimbingan_bi` BEFORE INSERT ON `jadwal_bimbingan` FOR EACH ROW BEGIN
    CALL sp_validasi_jadwal_bimbingan(NEW.id, NEW.dosen_id, NEW.tanggal,
                                      NEW.jam_mulai, NEW.jam_selesai, NEW.status);
END
SQL);

        $this->execute(<<<'SQL'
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
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_kelompok_bi` BEFORE INSERT ON `kelompok` FOR EACH ROW BEGIN
    IF NEW.status NOT IN ('menunggu_anggota', 'dibubarkan') THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Kelompok baru harus dimulai dari status menunggu_anggota';
    END IF;
END
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_kelompok_bu` BEFORE UPDATE ON `kelompok` FOR EACH ROW BEGIN
    -- kelompok.jenis_penelitian sudah dihapus: kelompok dengan satu anggota aktif tidak wajib punya ketua,
    -- kelompok dengan lebih dari satu anggota aktif wajib punya ketua yang sudah disetujui.
    IF NEW.status IN ('lengkap', 'aktif', 'selesai')
       AND (SELECT COUNT(*) FROM anggota_kelompok
            WHERE kelompok_id = OLD.id
              AND status_konfirmasi IN ('menunggu', 'disetujui')) > 1
       AND NOT EXISTS (SELECT 1 FROM anggota_kelompok
                       WHERE kelompok_id = OLD.id AND peran = 'ketua'
                         AND status_konfirmasi = 'disetujui') THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Kelompok dengan lebih dari satu anggota wajib memiliki ketua yang sudah disetujui';
    END IF;
END
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_kriteria_nilai_bd` BEFORE DELETE ON `kriteria_nilai` FOR EACH ROW BEGIN
    IF (SELECT dikunci FROM versi_kriteria WHERE id = OLD.versi_kriteria_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Versi kriteria sudah dikunci: kriteria tidak dapat dihapus';
    END IF;
END
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_kriteria_nilai_bi` BEFORE INSERT ON `kriteria_nilai` FOR EACH ROW BEGIN
    IF (SELECT dikunci FROM versi_kriteria WHERE id = NEW.versi_kriteria_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Versi kriteria sudah dikunci: tidak dapat menambah kriteria';
    END IF;
END
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_kriteria_nilai_bu` BEFORE UPDATE ON `kriteria_nilai` FOR EACH ROW BEGIN
    IF (SELECT dikunci FROM versi_kriteria WHERE id = OLD.versi_kriteria_id) = 1
       OR (SELECT dikunci FROM versi_kriteria WHERE id = NEW.versi_kriteria_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Versi kriteria sudah dikunci: kriteria tidak dapat diubah';
    END IF;
END
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_pendaftaran_bi` BEFORE INSERT ON `pendaftaran` FOR EACH ROW BEGIN
    IF NEW.status NOT IN ('draft', 'menunggu_konfirmasi') THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Pendaftaran baru harus dimulai dari draft';
    END IF;
END
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_pendaftaran_bu` BEFORE UPDATE ON `pendaftaran` FOR EACH ROW BEGIN
    IF NEW.status = 'diajukan' AND OLD.status <> 'diajukan' THEN
        IF NEW.kelompok_id IS NULL THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Pendaftaran harus terkait dengan kelompok sebelum diajukan';
        END IF;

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

        IF (SELECT COUNT(*) FROM anggota_kelompok
            WHERE kelompok_id = NEW.kelompok_id AND status_konfirmasi = 'disetujui') > 1
           AND NOT EXISTS (SELECT 1 FROM anggota_kelompok
                           WHERE kelompok_id = NEW.kelompok_id AND peran = 'ketua'
                             AND status_konfirmasi = 'disetujui') THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Kelompok dengan lebih dari satu anggota wajib memiliki ketua yang sudah disetujui';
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
    END IF;
END
SQL);

        $this->execute(<<<'SQL'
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
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_penguji_sidang_bd` BEFORE DELETE ON `penguji_sidang` FOR EACH ROW BEGIN
    IF fn_sidang_final(OLD.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: penguji tidak dapat dihapus';
    END IF;
END
SQL);

        $this->execute(<<<'SQL'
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
SQL);

        $this->execute(<<<'SQL'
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
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_penilaian_ad` AFTER DELETE ON `penilaian_sidang` FOR EACH ROW BEGIN
    INSERT INTO riwayat_penilaian
        (penilaian_sidang_id, aksi, peserta_sidang_id, penguji_sidang_id,
         kriteria_nilai_id, nilai_lama, nilai_baru, catatan_lama, catatan_baru,
         diubah_oleh_akun_id)
    VALUES
        (OLD.id, 'delete', OLD.peserta_sidang_id, OLD.penguji_sidang_id,
         OLD.kriteria_nilai_id, OLD.nilai, NULL, OLD.catatan, NULL, @app_akun_id);
END
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_penilaian_ai` AFTER INSERT ON `penilaian_sidang` FOR EACH ROW BEGIN
    INSERT INTO riwayat_penilaian
        (penilaian_sidang_id, aksi, peserta_sidang_id, penguji_sidang_id,
         kriteria_nilai_id, nilai_lama, nilai_baru, catatan_lama, catatan_baru,
         diubah_oleh_akun_id)
    VALUES
        (NEW.id, 'insert', NEW.peserta_sidang_id, NEW.penguji_sidang_id,
         NEW.kriteria_nilai_id, NULL, NEW.nilai, NULL, NEW.catatan, @app_akun_id);
END
SQL);

        $this->execute(<<<'SQL'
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
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_penilaian_bd` BEFORE DELETE ON `penilaian_sidang` FOR EACH ROW BEGIN
    IF fn_sidang_final(OLD.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: penilaian tidak dapat dihapus';
    END IF;
END
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_penilaian_bi` BEFORE INSERT ON `penilaian_sidang` FOR EACH ROW BEGIN
    CALL sp_validasi_penilaian(NEW.sidang_id, NEW.peserta_sidang_id, NEW.kriteria_nilai_id, NEW.nilai);
END
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_penilaian_bu` BEFORE UPDATE ON `penilaian_sidang` FOR EACH ROW BEGIN
    CALL sp_validasi_penilaian(OLD.sidang_id, NEW.peserta_sidang_id, NEW.kriteria_nilai_id, NEW.nilai);
END
SQL);

        $this->execute(<<<'SQL'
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
SQL);

        $this->execute(<<<'SQL'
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
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_peserta_sidang_bd` BEFORE DELETE ON `peserta_sidang` FOR EACH ROW BEGIN
    IF fn_sidang_final(OLD.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: peserta tidak dapat dihapus';
    END IF;
END
SQL);

        $this->execute(<<<'SQL'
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
SQL);

        $this->execute(<<<'SQL'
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
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_riwayat_penilaian_bd` BEFORE DELETE ON `riwayat_penilaian` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'riwayat_penilaian bersifat append-only';
END
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_riwayat_penilaian_bu` BEFORE UPDATE ON `riwayat_penilaian` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'riwayat_penilaian bersifat append-only';
END
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_sidang_ai` AFTER INSERT ON `sidang` FOR EACH ROW BEGIN
    UPDATE versi_kriteria SET dikunci = 1
    WHERE id = NEW.versi_kriteria_id AND dikunci = 0;
END
SQL);

        $this->execute(<<<'SQL'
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
SQL);

        $this->execute(<<<'SQL'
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
SQL);

        $this->execute(<<<'SQL'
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
SQL);
    }

    public function down(): void
    {
        $this->execute('DROP TRIGGER IF EXISTS `trg_versi_kriteria_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_sidang_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_sidang_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_sidang_ai`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_riwayat_penilaian_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_riwayat_penilaian_bd`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_peserta_sidang_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_peserta_sidang_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_peserta_sidang_bd`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_persetujuan_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_persetujuan_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_penilaian_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_penilaian_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_penilaian_bd`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_penilaian_au`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_penilaian_ai`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_penilaian_ad`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_penguji_sidang_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_penguji_sidang_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_penguji_sidang_bd`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_pendaftaran_sidang_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_pendaftaran_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_pendaftaran_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_kriteria_nilai_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_kriteria_nilai_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_kriteria_nilai_bd`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_kelompok_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_kelompok_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_jadwal_bimbingan_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_jadwal_bimbingan_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_dpk_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_dpk_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_bimbingan_bi`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_anggota_kelompok_bu`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_anggota_kelompok_bi`');
    }
}