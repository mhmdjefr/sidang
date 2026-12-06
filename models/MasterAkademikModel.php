<?php

require_once __DIR__ . '/../config/database.php';

class MasterAkademikModel
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getPageData($entity)
    {
        $definition = $this->getDefinition($entity);
        $options = $this->getOptions($entity);

        foreach ($definition['fields'] as &$field) {
            if ($field['type'] === 'select') {
                $field['options'] = $options[$field['name']] ?? [];
            }
        }
        unset($field);

        return [
            'entity' => $entity,
            'slug' => $definition['slug'],
            'title' => $definition['title'],
            'fields' => $definition['fields'],
            'records' => $this->getRecords($entity),
            'flash' => null,
        ];
    }

    public function saveEntity($entity, $id, array $input)
    {
        $definition = $this->getDefinition($entity);
        $options = $this->getOptions($entity);
        $values = [];

        foreach ($definition['fields'] as $field) {
            $name = $field['name'];
            $raw = $input[$name] ?? '';

            if (!is_scalar($raw)) {
                throw new InvalidArgumentException($field['label'] . ' tidak valid.');
            }

            $value = trim((string) $raw);
            if (!empty($field['required']) && $value === '') {
                throw new InvalidArgumentException($field['label'] . ' wajib diisi.');
            }

            if ($field['type'] === 'select') {
                if ($value === '' && empty($field['required'])) {
                    $values[$name] = null;
                    continue;
                }
                if (!array_key_exists($value, $options[$name] ?? [])) {
                    throw new InvalidArgumentException('Pilihan ' . strtolower($field['label']) . ' tidak valid.');
                }
                $values[$name] = ctype_digit($value) ? (int) $value : $value;
                continue;
            }

            if ($field['type'] === 'number') {
                if ($value === '' && empty($field['required'])) {
                    $values[$name] = null;
                    continue;
                }
                if (!ctype_digit($value)) {
                    throw new InvalidArgumentException($field['label'] . ' harus berupa bilangan bulat.');
                }
                $number = (int) $value;
                if ($number < (int) ($field['min'] ?? 0) || $number > (int) ($field['max'] ?? PHP_INT_MAX)) {
                    throw new InvalidArgumentException($field['label'] . ' berada di luar batas yang diizinkan.');
                }
                $values[$name] = $number;
                continue;
            }

            if ($value !== '' && $this->characterLength($value) > (int) $field['maxLength']) {
                throw new InvalidArgumentException(
                    $field['label'] . ' maksimal ' . (int) $field['maxLength'] . ' karakter.'
                );
            }
            $values[$name] = $value;
        }

        if ($id !== null && !$this->recordExists($definition['table'], $id)) {
            return false;
        }

        $columns = array_keys($values);
        if ($id === null) {
            $columnSql = implode(', ', $columns);
            $placeholders = implode(', ', array_fill(0, count($columns), '?'));
            $stmt = $this->db->prepare(
                'INSERT INTO ' . $definition['table'] . ' (' . $columnSql . ') VALUES (' . $placeholders . ')'
            );
            return $stmt->execute(array_values($values));
        }

        $assignments = implode(', ', array_map(static function ($column) {
            return $column . ' = ?';
        }, $columns));
        $stmt = $this->db->prepare(
            'UPDATE ' . $definition['table'] . ' SET ' . $assignments . ' WHERE id = ?'
        );
        $values[] = (int) $id;
        return $stmt->execute(array_values($values));
    }

    public function deleteEntity($entity, $id)
    {
        $definition = $this->getDefinition($entity);
        $stmt = $this->db->prepare('DELETE FROM ' . $definition['table'] . ' WHERE id = ?');
        $stmt->execute([(int) $id]);
        return $stmt->rowCount() === 1;
    }

    private function getDefinition($entity)
    {
        $definitions = [
            'program_studi' => [
                'table' => 'program_studi',
                'slug' => 'komite/program-studi',
                'title' => 'Program Studi',
                'fields' => [
                    ['name' => 'jurusan_id', 'label' => 'Jurusan', 'type' => 'select', 'required' => true],
                    ['name' => 'kode', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'maxLength' => 20],
                    ['name' => 'nama', 'label' => 'Nama Program Studi', 'type' => 'text', 'required' => true, 'maxLength' => 120],
                    ['name' => 'jenjang', 'label' => 'Jenjang', 'type' => 'text', 'required' => true, 'maxLength' => 10],
                ],
            ],
            'kelas' => [
                'table' => 'kelas',
                'slug' => 'komite/kelas',
                'title' => 'Kelas Mahasiswa',
                'fields' => [
                    ['name' => 'program_studi_id', 'label' => 'Program Studi', 'type' => 'select', 'required' => true],
                    ['name' => 'nama', 'label' => 'Nama Kelas', 'type' => 'text', 'required' => true, 'maxLength' => 30],
                ],
            ],
            'gedung' => [
                'table' => 'gedung',
                'slug' => 'komite/gedung',
                'title' => 'Gedung',
                'fields' => [
                    ['name' => 'kode', 'label' => 'Kode Gedung', 'type' => 'text', 'required' => true, 'maxLength' => 20],
                    ['name' => 'nama', 'label' => 'Nama Gedung', 'type' => 'text', 'required' => true, 'maxLength' => 120],
                    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'required' => true],
                ],
            ],
            'ruangan' => [
                'table' => 'ruangan',
                'slug' => 'komite/ruangan',
                'title' => 'Ruangan',
                'fields' => [
                    ['name' => 'gedung_id', 'label' => 'Gedung', 'type' => 'select', 'required' => true],
                    ['name' => 'nama', 'label' => 'Nama Ruangan', 'type' => 'text', 'required' => true, 'maxLength' => 100],
                    ['name' => 'kapasitas', 'label' => 'Kapasitas', 'type' => 'number', 'required' => false, 'min' => 1, 'max' => 65535],
                    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'required' => true],
                ],
            ],
        ];

        if (!isset($definitions[$entity])) {
            throw new InvalidArgumentException('Jenis data master tidak valid.');
        }

        return $definitions[$entity];
    }

    private function getRecords($entity)
    {
        $queries = [
            'program_studi' => "SELECT ps.id, ps.jurusan_id, ps.kode, ps.nama, ps.jenjang,
                                       j.kode AS jurusan_kode, j.nama AS jurusan_nama
                                  FROM program_studi ps
                                  JOIN jurusan j ON j.id = ps.jurusan_id
                                 ORDER BY ps.kode, ps.nama",
            'kelas' => "SELECT k.id, k.program_studi_id, k.nama,
                               CONCAT(ps.kode, ' - ', ps.nama, ' (', ps.jenjang, ')') AS program_studi
                          FROM kelas k
                          JOIN program_studi ps ON ps.id = k.program_studi_id
                         ORDER BY ps.kode, k.nama",
            'gedung' => 'SELECT id, kode, nama, status FROM gedung ORDER BY kode, nama',
            'ruangan' => "SELECT r.id, r.gedung_id, r.nama, r.kapasitas, r.status,
                                 CONCAT(g.kode, ' - ', g.nama) AS gedung
                            FROM ruangan r
                            JOIN gedung g ON g.id = r.gedung_id
                           ORDER BY g.kode, r.nama",
        ];

        $stmt = $this->db->query($queries[$entity] ?? '');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getOptions($entity)
    {
        $options = ['status' => ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']];
        if ($entity === 'program_studi') {
            $stmt = $this->db->query('SELECT id, kode, nama FROM jurusan ORDER BY kode, nama');
            $options['jurusan_id'] = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $options['jurusan_id'][(string) $row['id']] = $row['kode'] . ' - ' . $row['nama'];
            }
        } elseif ($entity === 'kelas') {
            $stmt = $this->db->query('SELECT id, kode, nama, jenjang FROM program_studi ORDER BY kode, nama');
            $options['program_studi_id'] = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $options['program_studi_id'][(string) $row['id']] =
                    $row['kode'] . ' - ' . $row['nama'] . ' (' . $row['jenjang'] . ')';
            }
        } elseif ($entity === 'ruangan') {
            $stmt = $this->db->query('SELECT id, kode, nama, status FROM gedung ORDER BY kode, nama');
            $options['gedung_id'] = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $options['gedung_id'][(string) $row['id']] =
                    $row['kode'] . ' - ' . $row['nama'] . ' (' . $row['status'] . ')';
            }
        }

        return $options;
    }

    private function recordExists($table, $id)
    {
        $stmt = $this->db->prepare('SELECT 1 FROM ' . $table . ' WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $id]);
        return $stmt->fetchColumn() !== false;
    }

    private function characterLength($value)
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }
        $length = preg_match_all('/./us', $value, $matches);
        if ($length === false) {
            throw new InvalidArgumentException('Teks berisi karakter yang tidak valid.');
        }
        return $length;
    }
}
