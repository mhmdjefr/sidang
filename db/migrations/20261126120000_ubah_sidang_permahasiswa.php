<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Mengubah pendaftaran_sidang dan sidang agar bersifat per-mahasiswa (bukan per-kelompok).
 * Kelompok tetap menjadi lingkup pembawaan materi/topik dan dosen pembimbing.
 */
final class UbahSidangPermahasiswa extends AbstractMigration
{
    public function up(): void
    {
        $this->execute("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");

        // 1. Tambah mahasiswa_id pada pendaftaran_sidang dan isi dari data yang ada
        $this->table('pendaftaran_sidang')
            ->addColumn('mahasiswa_id', 'biginteger', ['signed' => false, 'null' => true, 'after' => 'kelompok_id'])
            ->save();

        $this->execute(<<<'SQL'
UPDATE `pendaftaran_sidang` ps
LEFT JOIN (
    SELECT s.pendaftaran_sidang_id, MIN(pes.id) AS min_peserta_id
    FROM `sidang` s
    JOIN `peserta_sidang` pes ON pes.sidang_id = s.id
    GROUP BY s.pendaftaran_sidang_id
) x ON x.pendaftaran_sidang_id = ps.id
LEFT JOIN `peserta_sidang` pes2 ON pes2.id = x.min_peserta_id
LEFT JOIN (
    SELECT ak1.kelompok_id, ak1.mahasiswa_id
    FROM `anggota_kelompok` ak1
    WHERE ak1.id = (
        SELECT ak2.id FROM `anggota_kelompok` ak2
        WHERE ak2.kelompok_id = ak1.kelompok_id
          AND ak2.status_konfirmasi = 'disetujui'
        ORDER BY (ak2.peran = 'ketua') DESC, ak2.id ASC
        LIMIT 1
    )
) ak ON ak.kelompok_id = ps.kelompok_id
SET ps.mahasiswa_id = COALESCE(pes2.mahasiswa_id, ak.mahasiswa_id)
WHERE ps.mahasiswa_id IS NULL
SQL);

        $this->table('pendaftaran_sidang')
            ->changeColumn('mahasiswa_id', 'biginteger', ['signed' => false, 'null' => false])
            ->save();

        // 2. Tambah mahasiswa_id pada sidang dan isi dari pendaftaran_sidang
        $this->table('sidang')
            ->addColumn('mahasiswa_id', 'biginteger', ['signed' => false, 'null' => true, 'after' => 'kelompok_id'])
            ->save();

        $this->execute(<<<'SQL'
UPDATE `sidang` s
JOIN `pendaftaran_sidang` ps ON ps.id = s.pendaftaran_sidang_id
SET s.mahasiswa_id = ps.mahasiswa_id
WHERE s.mahasiswa_id IS NULL
SQL);

        $this->table('sidang')
            ->changeColumn('mahasiswa_id', 'biginteger', ['signed' => false, 'null' => false])
            ->save();

        // 3. Lepas FK lama yang mengikat ke struktur per-kelompok
        $this->table('peserta_sidang')
            ->dropForeignKey(['sidang_id', 'kelompok_id'])
            ->removeIndexByName('fk_peserta_sidang_kelompok')
            ->save();

        $this->table('sidang')
            ->dropForeignKey(['pendaftaran_sidang_id', 'kelompok_id', 'jenis_sidang'])
            ->removeIndexByName('fk_sidang_pendaftaran_kelompok')
            ->save();

        // 4. Perbarui index & FK pada pendaftaran_sidang (per mahasiswa)
        $this->table('pendaftaran_sidang')
            ->removeIndexByName('uq_pendaftaran_sidang_percobaan')
            ->removeIndexByName('uq_ps_id_kelompok_jenis')
            ->addIndex(['pendaftaran_id', 'mahasiswa_id', 'jenis_sidang', 'percobaan_ke'], ['name' => 'uq_pendaftaran_sidang_percobaan', 'unique' => true])
            ->addIndex(['id', 'kelompok_id', 'mahasiswa_id', 'jenis_sidang'], ['name' => 'uq_ps_id_kelompok_mhs_jenis', 'unique' => true])
            ->addIndex(['kelompok_id', 'mahasiswa_id'], ['name' => 'idx_ps_kelompok_mahasiswa'])
            ->addIndex(['mahasiswa_id'], ['name' => 'idx_ps_mahasiswa'])
            ->addForeignKey(['kelompok_id', 'mahasiswa_id'], 'anggota_kelompok', ['kelompok_id', 'mahasiswa_id'], ['constraint' => 'fk_ps_anggota_kelompok', 'delete' => 'RESTRICT'])
            ->save();

        // 5. Perbarui index & FK pada sidang (per mahasiswa)
        $this->table('sidang')
            ->addIndex(['id', 'kelompok_id', 'mahasiswa_id'], ['name' => 'uq_sidang_id_kelompok_mhs', 'unique' => true])
            ->addIndex(['kelompok_id', 'mahasiswa_id'], ['name' => 'idx_sidang_kelompok_mahasiswa'])
            ->addIndex(['mahasiswa_id'], ['name' => 'idx_sidang_mahasiswa'])
            ->addIndex(['pendaftaran_sidang_id', 'kelompok_id', 'mahasiswa_id', 'jenis_sidang'], ['name' => 'fk_sidang_pendaftaran_mhs'])
            ->addForeignKey(['pendaftaran_sidang_id', 'kelompok_id', 'mahasiswa_id', 'jenis_sidang'], 'pendaftaran_sidang', ['id', 'kelompok_id', 'mahasiswa_id', 'jenis_sidang'], ['constraint' => 'fk_sidang_pendaftaran_mhs', 'delete' => 'RESTRICT'])
            ->addForeignKey(['kelompok_id', 'mahasiswa_id'], 'anggota_kelompok', ['kelompok_id', 'mahasiswa_id'], ['constraint' => 'fk_sidang_anggota_kelompok', 'delete' => 'RESTRICT'])
            ->save();

        // 6. Perbarui index & FK pada peserta_sidang (1 sidang = 1 mahasiswa)
        $this->table('peserta_sidang')
            ->addIndex(['sidang_id'], ['name' => 'uq_peserta_satu_per_sidang', 'unique' => true])
            ->addIndex(['sidang_id', 'kelompok_id', 'mahasiswa_id'], ['name' => 'fk_peserta_sidang_mhs'])
            ->addForeignKey(['sidang_id', 'kelompok_id', 'mahasiswa_id'], 'sidang', ['id', 'kelompok_id', 'mahasiswa_id'], ['constraint' => 'fk_peserta_sidang_mhs', 'delete' => 'RESTRICT'])
            ->save();

        // 7. Perbarui stored procedure sp_buka_pendaftaran_skripsi agar membuka pendaftaran skripsi per-mahasiswa
        $this->execute('DROP PROCEDURE IF EXISTS `sp_buka_pendaftaran_skripsi`');
        $this->execute(<<<'SQL'
CREATE PROCEDURE `sp_buka_pendaftaran_skripsi` ()   BEGIN
    INSERT INTO pendaftaran_sidang
        (pendaftaran_id, kelompok_id, mahasiswa_id, jenis_sidang, percobaan_ke, status)
    SELECT p.id, p.kelompok_id, ak.mahasiswa_id, 'skripsi', 1, 'diajukan'
    FROM pendaftaran p
    JOIN anggota_kelompok ak
      ON ak.kelompok_id = p.kelompok_id AND ak.status_konfirmasi = 'disetujui'
    WHERE p.status = 'diterima'
      AND NOT EXISTS (SELECT 1 FROM pendaftaran_sidang x
                      WHERE x.pendaftaran_id = p.id
                        AND x.mahasiswa_id = ak.mahasiswa_id
                        AND x.jenis_sidang = 'skripsi')
      AND fn_tanggal_layak_skripsi(p.kelompok_id, ak.mahasiswa_id) <= CURDATE();

    SELECT ROW_COUNT() AS pendaftaran_skripsi_dibuka;
END
SQL);

        // 8. Perbarui trigger trg_pendaftaran_sidang_bi agar memvalidasi kelulusan proposal per-mahasiswa
        $this->execute('DROP TRIGGER IF EXISTS `trg_pendaftaran_sidang_bi`');
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_pendaftaran_sidang_bi` BEFORE INSERT ON `pendaftaran_sidang` FOR EACH ROW BEGIN
    DECLARE v_layak DATE;
    DECLARE v_pesan VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

    IF (SELECT status FROM pendaftaran WHERE id = NEW.pendaftaran_id) <> 'diterima' THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Pendaftaran kelompok harus berstatus diterima sebelum mendaftar sidang';
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM anggota_kelompok
        WHERE kelompok_id = NEW.kelompok_id
          AND mahasiswa_id = NEW.mahasiswa_id
          AND status_konfirmasi = 'disetujui'
    ) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Mahasiswa bukan anggota aktif yang disetujui pada kelompok ini';
    END IF;

    -- Skripsi dibuka setelah proposal mahasiswa tersebut diluluskan + jeda (aturan_tahap)
    IF NEW.jenis_sidang = 'skripsi' THEN
        SET v_layak = fn_tanggal_layak_skripsi(NEW.kelompok_id, NEW.mahasiswa_id);
        IF v_layak IS NULL THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Mahasiswa belum dinyatakan lulus sidang proposal';
        END IF;
        IF CURDATE() < v_layak THEN
            SET v_pesan = CONCAT('Pendaftaran skripsi baru dibuka pada ', v_layak);
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
        END IF;
    END IF;
END
SQL);
    }

    public function down(): void
    {
        $this->execute("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        $this->removeIncompatiblePermahasiswaRegistrations();

        // Kembalikan trigger trg_pendaftaran_sidang_bi
        $this->execute('DROP TRIGGER IF EXISTS `trg_pendaftaran_sidang_bi`');
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_pendaftaran_sidang_bi` BEFORE INSERT ON `pendaftaran_sidang` FOR EACH ROW BEGIN
    DECLARE v_layak DATE;
    DECLARE v_pesan VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

    IF (SELECT status FROM pendaftaran WHERE id = NEW.pendaftaran_id) <> 'diterima' THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Pendaftaran kelompok harus berstatus diterima sebelum mendaftar sidang';
    END IF;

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

        // Kembalikan stored procedure sp_buka_pendaftaran_skripsi
        $this->execute('DROP PROCEDURE IF EXISTS `sp_buka_pendaftaran_skripsi`');
        $this->execute(<<<'SQL'
CREATE PROCEDURE `sp_buka_pendaftaran_skripsi` ()   BEGIN
    INSERT INTO pendaftaran_sidang
        (pendaftaran_id, kelompok_id, jenis_sidang, percobaan_ke, status)
    SELECT p.id, p.kelompok_id, 'skripsi', 1, 'diajukan'
    FROM pendaftaran p
    WHERE p.status = 'diterima'
      AND NOT EXISTS (SELECT 1 FROM pendaftaran_sidang x
                      WHERE x.pendaftaran_id = p.id AND x.jenis_sidang = 'skripsi')
      AND fn_tanggal_layak_skripsi(p.kelompok_id, NULL) <= CURDATE();

    SELECT ROW_COUNT() AS pendaftaran_skripsi_dibuka;
END
SQL);

        // Kembalikan peserta_sidang
        $this->table('peserta_sidang')
            ->dropForeignKey(['sidang_id', 'kelompok_id', 'mahasiswa_id'])
            ->removeIndexByName('fk_peserta_sidang_mhs')
            ->removeIndexByName('uq_peserta_satu_per_sidang')
            ->save();

        // Kembalikan sidang
        $this->table('sidang')
            ->dropForeignKey(['pendaftaran_sidang_id', 'kelompok_id', 'mahasiswa_id', 'jenis_sidang'])
            ->dropForeignKey(['kelompok_id', 'mahasiswa_id'])
            ->removeIndexByName('fk_sidang_pendaftaran_mhs')
            ->removeIndexByName('idx_sidang_mahasiswa')
            ->removeIndexByName('idx_sidang_kelompok_mahasiswa')
            ->removeIndexByName('uq_sidang_id_kelompok_mhs')
            ->save();

        // Kembalikan pendaftaran_sidang
        $this->table('pendaftaran_sidang')
            ->dropForeignKey(['kelompok_id', 'mahasiswa_id'])
            ->removeIndexByName('idx_ps_mahasiswa')
            ->removeIndexByName('idx_ps_kelompok_mahasiswa')
            ->removeIndexByName('uq_ps_id_kelompok_mhs_jenis')
            ->removeIndexByName('uq_pendaftaran_sidang_percobaan')
            ->addIndex(['pendaftaran_id', 'jenis_sidang', 'percobaan_ke'], ['name' => 'uq_pendaftaran_sidang_percobaan', 'unique' => true])
            ->addIndex(['id', 'kelompok_id', 'jenis_sidang'], ['name' => 'uq_ps_id_kelompok_jenis', 'unique' => true])
            ->save();

        // Pasang kembali FK lama
        $this->table('sidang')
            ->addIndex(['pendaftaran_sidang_id', 'kelompok_id', 'jenis_sidang'], ['name' => 'fk_sidang_pendaftaran_kelompok'])
            ->addForeignKey(['pendaftaran_sidang_id', 'kelompok_id', 'jenis_sidang'], 'pendaftaran_sidang', ['id', 'kelompok_id', 'jenis_sidang'], ['constraint' => 'fk_sidang_pendaftaran_kelompok', 'delete' => 'RESTRICT'])
            ->removeColumn('mahasiswa_id')
            ->save();

        $this->table('peserta_sidang')
            ->addIndex(['sidang_id', 'kelompok_id'], ['name' => 'fk_peserta_sidang_kelompok'])
            ->addForeignKey(['sidang_id', 'kelompok_id'], 'sidang', ['id', 'kelompok_id'], ['constraint' => 'fk_peserta_sidang_kelompok', 'delete' => 'RESTRICT'])
            ->save();

        $this->table('pendaftaran_sidang')
            ->removeColumn('mahasiswa_id')
            ->save();
    }

    private function removeIncompatiblePermahasiswaRegistrations(): void
    {
        $this->execute('DROP TEMPORARY TABLE IF EXISTS `_rollback_ps_duplikat`');
        $this->execute(<<<'SQL'
CREATE TEMPORARY TABLE `_rollback_ps_duplikat` (
    `id` BIGINT UNSIGNED NOT NULL PRIMARY KEY
) ENGINE=InnoDB
SQL);
        $this->execute(<<<'SQL'
INSERT INTO `_rollback_ps_duplikat` (`id`)
SELECT `id`
FROM (
    SELECT `id`,
           ROW_NUMBER() OVER (
               PARTITION BY `pendaftaran_id`, `jenis_sidang`, `percobaan_ke`
               ORDER BY `punya_sidang` DESC, `id` ASC
           ) AS `urutan`
    FROM (
        SELECT ps.`id`, ps.`pendaftaran_id`, ps.`jenis_sidang`, ps.`percobaan_ke`,
               MAX(s.`id` IS NOT NULL) AS `punya_sidang`
        FROM `pendaftaran_sidang` ps
        LEFT JOIN `sidang` s ON s.`pendaftaran_sidang_id` = ps.`id`
        GROUP BY ps.`id`, ps.`pendaftaran_id`, ps.`jenis_sidang`, ps.`percobaan_ke`
    ) AS `pendaftaran_dengan_sidang`
) AS `urutan_pendaftaran`
WHERE `urutan` > 1
SQL);

        $duplikat = $this->fetchRow('SELECT COUNT(*) AS `jumlah` FROM `_rollback_ps_duplikat`');
        if ((int) $duplikat['jumlah'] === 0) {
            $this->execute('DROP TEMPORARY TABLE `_rollback_ps_duplikat`');
            return;
        }

        $this->execute(<<<'SQL'
CREATE TEMPORARY TABLE `_rollback_sidang` (
    `id` BIGINT UNSIGNED NOT NULL PRIMARY KEY
) ENGINE=InnoDB
SQL);
        $this->execute(<<<'SQL'
INSERT INTO `_rollback_sidang` (`id`)
SELECT s.`id`
FROM `sidang` s
JOIN `_rollback_ps_duplikat` ps ON ps.`id` = s.`pendaftaran_sidang_id`
SQL);

        $this->execute(<<<'SQL'
CREATE TEMPORARY TABLE `_rollback_peserta` (
    `id` BIGINT UNSIGNED NOT NULL PRIMARY KEY
) ENGINE=InnoDB
SQL);
        $this->execute(<<<'SQL'
INSERT INTO `_rollback_peserta` (`id`)
SELECT ps.`id`
FROM `peserta_sidang` ps
JOIN `_rollback_sidang` s ON s.`id` = ps.`sidang_id`
SQL);

        $this->execute('DROP TRIGGER IF EXISTS `trg_penilaian_bd`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_penguji_sidang_bd`');
        $this->execute('DROP TRIGGER IF EXISTS `trg_peserta_sidang_bd`');

        try {
            $this->execute(<<<'SQL'
DELETE FROM `penilaian_sidang`
WHERE `sidang_id` IN (SELECT `id` FROM `_rollback_sidang`)
SQL);
            $this->execute(<<<'SQL'
DELETE FROM `riwayat_penilaian`
WHERE `peserta_sidang_id` IN (SELECT `id` FROM `_rollback_peserta`)
SQL);
            $this->execute(<<<'SQL'
DELETE FROM `penguji_sidang`
WHERE `sidang_id` IN (SELECT `id` FROM `_rollback_sidang`)
SQL);
            $this->execute(<<<'SQL'
DELETE FROM `peserta_sidang`
WHERE `sidang_id` IN (SELECT `id` FROM `_rollback_sidang`)
SQL);
            $this->execute(<<<'SQL'
DELETE FROM `sidang`
WHERE `id` IN (SELECT `id` FROM `_rollback_sidang`)
SQL);
            $this->execute(<<<'SQL'
DELETE FROM `pendaftaran_sidang`
WHERE `id` IN (SELECT `id` FROM `_rollback_ps_duplikat`)
SQL);
        } finally {
            $this->execute(<<<'SQL'
CREATE TRIGGER `trg_penilaian_bd` BEFORE DELETE ON `penilaian_sidang` FOR EACH ROW BEGIN
    IF fn_sidang_final(OLD.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: penilaian tidak dapat dihapus';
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
CREATE TRIGGER `trg_peserta_sidang_bd` BEFORE DELETE ON `peserta_sidang` FOR EACH ROW BEGIN
    IF fn_sidang_final(OLD.sidang_id) = 1 THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Sidang sudah difinalisasi: peserta tidak dapat dihapus';
    END IF;
END
SQL);
            $this->execute('DROP TEMPORARY TABLE `_rollback_peserta`');
            $this->execute('DROP TEMPORARY TABLE `_rollback_sidang`');
            $this->execute('DROP TEMPORARY TABLE `_rollback_ps_duplikat`');
        }
    }
}
