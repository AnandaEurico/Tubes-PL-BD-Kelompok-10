<?php
abstract class Model
{
    protected string $table;
    protected string $pk;

    public function query(): QueryBuilder
    {
        return qb($this->table);
    }

    public function all(): array
    {
        return $this->query()->orderBy($this->pk, 'DESC')->get();
    }

    public function find(int $id): ?array
    {
        return $this->query()->where($this->pk, '=', $id)->first();
    }

    public function insert(array $data): int
    {
        return $this->query()->insert($data);
    }

    public function update(int $id, array $data): int
    {
        return $this->query()->where($this->pk, '=', $id)->update($data);
    }

    public function delete(int $id): int
    {
        return $this->query()->where($this->pk, '=', $id)->delete();
    }
}
