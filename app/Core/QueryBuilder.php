<?php
/**
 * Query Builder kecil berbasis PDO.
 * Semua nilai tetap dikirim melalui prepared statement.
 */
class QueryBuilder
{
    private PDO $pdo;
    private string $table;
    private array $where = [];
    private array $params = [];
    private string $order = '';

    public function __construct(PDO $pdo, string $table)
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) {
            throw new InvalidArgumentException('Nama tabel tidak valid.');
        }
        $this->pdo = $pdo;
        $this->table = "`{$table}`";
    }

    public function where(string $column, string $operator, mixed $value): self
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $column)) {
            throw new InvalidArgumentException('Nama kolom tidak valid.');
        }
        $allowed = ['=', '!=', '>', '>=', '<', '<=', 'LIKE'];
        if (!in_array(strtoupper($operator), $allowed, true)) {
            throw new InvalidArgumentException('Operator tidak diizinkan.');
        }
        $key = ':p' . count($this->params);
        $this->where[] = "`{$column}` {$operator} {$key}";
        $this->params[$key] = $value;
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $column)) {
            throw new InvalidArgumentException('Kolom urutan tidak valid.');
        }
        $direction = strtoupper($direction);
        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            throw new InvalidArgumentException('Arah urutan tidak valid.');
        }
        $this->order = " ORDER BY `{$column}` {$direction}";
        return $this;
    }

    public function get(string $columns = '*'): array
    {
        $sql = "SELECT {$columns} FROM {$this->table}" . $this->buildWhere() . $this->order;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($this->params);
        return $stmt->fetchAll();
    }

    public function first(string $columns = '*'): ?array
    {
        $sql = "SELECT {$columns} FROM {$this->table}" . $this->buildWhere() . $this->order . " LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($this->params);
        return $stmt->fetch() ?: null;
    }

    public function insert(array $data): int
    {
        $cols = $this->columns(array_keys($data));
        $keys = array_map(fn ($c) => ':' . $c, $cols);
        $sql = "INSERT INTO {$this->table} (`" . implode('`,`', $cols) . "`) VALUES (" . implode(',', $keys) . ")";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($this->bind($cols, $data));
        return (int)$this->pdo->lastInsertId();
    }

    public function update(array $data): int
    {
        $cols = $this->columns(array_keys($data));
        $sets = array_map(fn ($c) => "`{$c}`=:{$c}", $cols);
        $sql = "UPDATE {$this->table} SET " . implode(',', $sets) . $this->buildWhere();
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($this->bind($cols, $data) + $this->params);
        return $stmt->rowCount();
    }

    public function delete(): int
    {
        $sql = "DELETE FROM {$this->table}" . $this->buildWhere();
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($this->params);
        return $stmt->rowCount();
    }

    private function columns(array $names): array
    {
        foreach ($names as $name) {
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name)) {
                throw new InvalidArgumentException('Nama kolom tidak valid.');
            }
        }
        return $names;
    }

    private function bind(array $cols, array $data): array
    {
        $bound = [];
        foreach ($cols as $col) {
            $bound[':' . $col] = $data[$col];
        }
        return $bound;
    }

    private function buildWhere(): string
    {
        return $this->where ? ' WHERE ' . implode(' AND ', $this->where) : '';
    }
}
