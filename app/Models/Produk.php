<?php
class Produk extends Model
{
    protected string $table = 'produk';
    protected string $pk = 'id_produk';

    public function milik(int $idPenitip): array
    {
        return $this->query()->where('id_penitip', '=', $idPenitip)->orderBy($this->pk, 'DESC')->get();
    }
}
