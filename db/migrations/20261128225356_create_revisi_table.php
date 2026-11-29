<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateRevisiTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

        // Trigger lama membaca kolom catatan, jadi harus dilepas lebih dulu
        $this->dropTriggerPenilaian();

        $this->table('revisi', ['id' => false, 'primary_key' => ['id'], 'encoding' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('sidang_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('peserta_sidang_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('penguji_sidang_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('catatan', 'text', ['null' => false])
            ->addColumn('tipe', 'string', ['limit' => 20, 'null' => false])
            ->addColumn('status', 'string', ['limit' => 30, 'null' => false, 'default' => 'menunggu'])
            ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['peserta_sidang_id', 'sidang_id'], ['name' => 'idx_revisi_peserta_sidang'])
            ->addIndex(['penguji_sidang_id', 'sidang_id'], ['name' => 'idx_revisi_penguji_sidang'])
            ->addIndex(['sidang_id', 'status'], ['name' => 'idx_revisi_sidang_status'])
            ->addForeignKey(['peserta_sidang_id', 'sidang_id'], 'peserta_sidang', ['id', 'sidang_id'], ['constraint' => 'fk_revisi_peserta_sidang', 'delete' => 'RESTRICT'])
            ->addForeignKey(['penguji_sidang_id', 'sidang_id'], 'penguji_sidang', ['id', 'sidang_id'], ['constraint' => 'fk_revisi_penguji_sidang', 'delete' => 'RESTRICT'])
            ->create();

        $this->table('penilaian_sidang')->removeColumn('catatan')->save();
        $this->table('riwayat_penilaian')
            ->removeColumn('catatan_lama')
            ->removeColumn('catatan_baru')
            ->save();

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_penilaian_ad` AFTER DELETE ON `penilaian_sidang` FOR EACH ROW BEGIN
    INSERT INTO riwayat_penilaian
        (penilaian_sidang_id, aksi, peserta_sidang_id, penguji_sidang_id,
         kriteria_nilai_id, nilai_lama, nilai_baru, diubah_oleh_akun_id)
    VALUES
        (OLD.id, 'delete', OLD.peserta_sidang_id, OLD.penguji_sidang_id,
         OLD.kriteria_nilai_id, OLD.nilai, NULL, @app_akun_id);
END
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_penilaian_ai` AFTER INSERT ON `penilaian_sidang` FOR EACH ROW BEGIN
    INSERT INTO riwayat_penilaian
        (penilaian_sidang_id, aksi, peserta_sidang_id, penguji_sidang_id,
         kriteria_nilai_id, nilai_lama, nilai_baru, diubah_oleh_akun_id)
    VALUES
        (NEW.id, 'insert', NEW.peserta_sidang_id, NEW.penguji_sidang_id,
         NEW.kriteria_nilai_id, NULL, NEW.nilai, @app_akun_id);
END
SQL);

        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_penilaian_au` AFTER UPDATE ON `penilaian_sidang` FOR EACH ROW BEGIN
    INSERT INTO riwayat_penilaian
        (penilaian_sidang_id, aksi, peserta_sidang_id, penguji_sidang_id,
         kriteria_nilai_id, nilai_lama, nilai_baru, diubah_oleh_akun_id)
    VALUES
        (NEW.id, 'update', NEW.peserta_sidang_id, NEW.penguji_sidang_id,
         NEW.kriteria_nilai_id, OLD.nilai, NEW.nilai, @app_akun_id);
END
SQL);

        // Finalisasi sidang: proposal cukup 1 x kriteria (hanya ketua penguji yang menilai),
        // skripsi tetap 3 penguji x kriteria. Syarat finalisasi lain tidak berubah.
        $this->execute('DROP TRIGGER IF EXISTS `trg_sidang_bu`');
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_sidang_bu` BEFORE UPDATE ON `sidang` FOR EACH ROW BEGIN
    DECLARE v_kriteria INT;
    DECLARE v_wajib INT;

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

        -- proposal: satu penilai (ketua penguji); skripsi: 3 penguji
        IF NEW.jenis_sidang = 'proposal' THEN
            SET v_wajib = v_kriteria;
        ELSE
            SET v_wajib = 3 * v_kriteria;
        END IF;

        IF EXISTS (
            SELECT 1 FROM peserta_sidang ps
            WHERE ps.sidang_id = OLD.id AND ps.status_kehadiran = 'hadir'
              AND ((SELECT COUNT(*) FROM penilaian_sidang pn
                    WHERE pn.peserta_sidang_id = ps.id) <> v_wajib
                   OR ps.nilai_akhir IS NULL OR ps.hasil IS NULL)
        ) THEN
            IF NEW.jenis_sidang = 'proposal' THEN
                SIGNAL SQLSTATE '45000'
                  SET MESSAGE_TEXT = 'Penilaian belum lengkap (ketua penguji x semua kriteria) atau hasil belum dihitung';
            ELSE
                SIGNAL SQLSTATE '45000'
                  SET MESSAGE_TEXT = 'Penilaian belum lengkap (3 penguji x semua kriteria) atau hasil belum dihitung';
            END IF;
        END IF;

        SET NEW.status = 'selesai';
    END IF;
END
SQL);
    }

    public function down(): void
    {
        $this->execute('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

        $this->dropTriggerPenilaian();

        // Isi catatan yang sudah dihapus tidak dapat dipulihkan; kolom kembali kosong (NULL)
        $this->table('penilaian_sidang')
            ->addColumn('catatan', 'text', ['null' => true, 'after' => 'nilai'])
            ->save();
        $this->table('riwayat_penilaian')
            ->addColumn('catatan_lama', 'text', ['null' => true, 'after' => 'nilai_baru'])
            ->addColumn('catatan_baru', 'text', ['null' => true, 'after' => 'catatan_lama'])
            ->save();

        $this->table('revisi')->drop()->save();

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

        // Kembalikan trg_sidang_bu: semua jenis sidang 3 penguji x kriteria
        $this->execute('DROP TRIGGER IF EXISTS `trg_sidang_bu`');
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
                    WHERE pn.peserta_sidang_id = ps.id) <> 1 * v_kriteria
                   OR ps.nilai_akhir IS NULL OR ps.hasil IS NULL)
        ) THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Penilaian belum lengkap (3 penguji x semua kriteria) atau hasil belum dihitung';
        END IF;

        SET NEW.status = 'selesai';
    END IF;
END
SQL);
    }

    private function dropTriggerPenilaian(): void
    {
        foreach (['trg_penilaian_ai', 'trg_penilaian_au', 'trg_penilaian_ad'] as $nama) {
            $this->execute("DROP TRIGGER IF EXISTS `$nama`");
        }
    }
}