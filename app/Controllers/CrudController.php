<?php
class CrudController
{
    public function handle(string $page, array $resource): void
    {
        $model = $resource['model'];
        $pk = $resource['pk'];
        $fields = $resource['fields'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            if (post('action') === 'delete') {
                $id = (int)post('id');
                if ($page === 'pengguna' && $id === Auth::user()['id_pengguna']) {
                    flash('Akun yang sedang digunakan tidak dapat dihapus.', 'error');
                } else {
                    $model->delete($id);
                    flash('Data berhasil dihapus.');
                }
                redirect('?page=' . $page);
            }

            $id = (int)post('id');
            $data = [];
            $validator = new Validator();
            foreach ($fields as $name => $meta) {
                if ($name === 'password') {
                    continue;
                }
                $data[$name] = !empty($meta['required'])
                    ? $validator->required($meta['label'], post($name))
                    : $validator->optional(post($name));
            }
            if ($validator->fails()) {
                flash($validator->firstError(), 'error');
                redirect('?page=' . $page);
            }
            if ($page === 'pengguna') {
                $password = trim((string)post('password'));
                if ($id === 0 && $password === '') {
                    flash('Password wajib diisi untuk pengguna baru.', 'error');
                    redirect('?page=' . $page);
                }
                if ($password !== '') {
                    $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                }
            }
            if ($page === 'stok') {
                $stokTerjual = 0;
                if ($id > 0) {
                    $existing = $model->find($id);
                    $stokTerjual = (int)($existing['stok_terjual'] ?? 0);
                } else {
                    $data['stok_terjual'] = 0;
                }
                $stokAkhir = (int)$data['stok_awal'] + (int)$data['stok_masuk'] - $stokTerjual;
                if ($stokAkhir < 0) {
                    flash('Stok awal + masuk tidak boleh kurang dari stok terjual (' . $stokTerjual . ').', 'error');
                    redirect('?page=' . $page . ($id > 0 ? '&edit=' . $id : ''));
                }
                $data['stok_akhir'] = $stokAkhir;
            }
            if ($page === 'produk') {
                $data['komisi_per_pcs'] = ($data['kategori'] ?? '') === 'Makanan Berat' ? 2000 : 1000;
                if (Auth::user()['peran'] === 'Penitip/Supplier') {
                    $data['id_penitip'] = Auth::user()['id_penitip'];
                }
            }
            if ($id > 0) {
                $model->update($id, $data);
                flash('Data berhasil diperbarui.');
            } else {
                $model->insert($data);
                flash('Data berhasil ditambahkan.');
            }
            redirect('?page=' . $page);
        }

        $edit = isset($_GET['edit']) ? $model->find((int)$_GET['edit']) : null;
        if ($page === 'produk' && Auth::user()['peran'] === 'Penitip/Supplier') {
            $rows = $model->milik((int)Auth::user()['id_penitip']);
        } else {
            $rows = $model->all();
        }
        $viewTitle = $resource['title'];
        require __DIR__ . '/../Views/layout.php';
    }
}
