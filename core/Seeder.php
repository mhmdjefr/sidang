<?php

use Ramsey\Uuid\Uuid;

abstract class Seeder
{
    protected $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    abstract public function run();

    protected function call($seeders)
    {
        foreach ((array) $seeders as $class) {
            $file = dirname(__DIR__) . "/database/seeders/{$class}.php";

            if (!is_file($file)) {
                throw new RuntimeException("Seeder file not found: database/seeders/{$class}.php");
            }

            require_once $file;

            echo "  Seeding: {$class}\n";
            (new $class())->run();
        }
    }

    protected function insert($table, array $rows, $autoId = true)
    {
        $table = $this->ident($table);
        $ids   = [];

        foreach ($rows as $row) {
            if ($autoId && !array_key_exists('id', $row)) {
                $row = ['id' => Uuid::uuid4()->toString()] + $row;
            }

            $cols = array_map([$this, 'ident'], array_keys($row));
            $sql  = sprintf(
                'INSERT INTO `%s` (`%s`) VALUES (%s)',
                $table,
                implode('`, `', $cols),
                implode(', ', array_fill(0, count($cols), '?'))
            );

            $this->db->prepare($sql)->execute(array_values($row));
            $ids[] = $row['id'] ?? null;
        }

        return $ids;
    }

    protected function idOf($table, $column, $value)
    {
        $sql = sprintf(
            'SELECT id FROM `%s` WHERE `%s` = ? LIMIT 1',
            $this->ident($table),
            $this->ident($column)
        );

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$value]);
        $id = $stmt->fetchColumn();

        if ($id === false) {
            throw new RuntimeException("No row in '{$table}' where {$column} = '{$value}'. Seed that table first.");
        }

        return $id;
    }

    protected function idWhere($table, array $conditions)
    {
        if ($conditions === []) {
            throw new InvalidArgumentException('At least one condition is required to find an id.');
        }

        $table = $this->ident($table);
        $where = [];

        foreach (array_keys($conditions) as $column) {
            $where[] = sprintf('`%s` = ?', $this->ident($column));
        }

        $sql = sprintf(
            'SELECT id FROM `%s` WHERE %s LIMIT 1',
            $table,
            implode(' AND ', $where)
        );

        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_values($conditions));
        $id = $stmt->fetchColumn();

        if ($id === false) {
            throw new RuntimeException("No row in '{$table}' matches the requested conditions. Seed that table first.");
        }

        return $id;
    }

    protected function truncate($table)
    {
        $table = $this->ident($table);

        $this->db->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            $this->db->exec("TRUNCATE TABLE `{$table}`");
        } finally {
            $this->db->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
    }

    private function ident($name)
    {
        if (!is_string($name) || !preg_match('/^[A-Za-z0-9_]+$/', $name)) {
            throw new InvalidArgumentException("Invalid table/column name: {$name}");
        }

        return $name;
    }
}