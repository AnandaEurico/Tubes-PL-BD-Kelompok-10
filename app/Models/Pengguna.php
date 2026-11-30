<?php
class Pengguna extends Model
{
    protected string $table = 'pengguna';
    protected string $pk = 'id_pengguna';

    public function findActive(string $username): ?array
    {
        return $this->query()
            ->where('username', '=', $username)
            ->where('status_akun', '=', 'Aktif')
            ->first();
    }
}
