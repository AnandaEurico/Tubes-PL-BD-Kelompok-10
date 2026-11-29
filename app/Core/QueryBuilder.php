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

    private function buildWhere(): string
    {
        return $this->where ? ' WHERE ' . implode(' AND ', $this->where) : '';
    }
}
