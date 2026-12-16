<?php
require 'config/database.php'; require 'config/auth.php'; require_login();
$msg = '';
$formError = '';
$formValues = null;
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='save') {
    require_csrf();
    $id = (int)($_POST['id'] ?? 0);
    // Ambil nilai mentah agar form tetap terisi bila validasi gagal.
    $formValues = [
        'id' => $id,
        'sku' => trim($_POST['sku'] ?? ''),
        'name' => trim($_POST['name'] ?? ''),
        'phone_model' => trim($_POST['phone_model'] ?? ''),
        'brand' => trim($_POST['brand'] ?? ''),
        'color' => trim($_POST['color'] ?? ''),
        'price' => trim($_POST['price'] ?? ''),
        'stock' => trim($_POST['stock'] ?? ''),
        'daily_demand' => trim($_POST['daily_demand'] ?? ''),
        'lead_time' => trim($_POST['lead_time'] ?? ''),
        'safety_stock' => trim($_POST['safety_stock'] ?? ''),
    ];

    // Validasi server: field wajib, panjang sesuai kolom, angka tidak negatif.
    $errors = [];
    if ($formValues['sku'] === '') $errors[] = 'Kode casing wajib diisi.';
    if ($formValues['name'] === '') $errors[] = 'Nama casing wajib diisi.';
    if ($formValues['phone_model'] === '') $errors[] = 'Tipe HP wajib diisi.';
    foreach (['sku' => ['Kode casing', 40], 'name' => ['Nama casing', 120],
              'phone_model' => ['Tipe HP', 100], 'brand' => ['Varian / merek', 60],
              'color' => ['Warna', 40]] as $field => [$label, $max]) {
        if (mb_strlen($formValues[$field]) > $max) {
            $errors[] = "$label maksimal $max karakter.";
        }
    }
    // Harga dan penjualan rata-rata boleh desimal; stok dan kawan-kawan bilangan bulat.
    $numbers = [];
    foreach (['price' => ['Harga', true, 0], 'daily_demand' => ['Penjualan rata-rata/hari', true, 0],
              'stock' => ['Stok', false, 0], 'lead_time' => ['Lead time', false, 1],
              'safety_stock' => ['Safety stock', false, 0]] as $field => [$label, $decimal, $min]) {
        $raw = $formValues[$field];
        if ($raw === '') $raw = (string)$min; // kosong dianggap nilai minimum
        $valid = $decimal ? is_numeric($raw) : preg_match('/^-?\d+$/', $raw);
        if (!$valid) {
            $errors[] = "$label harus berupa angka" . ($decimal ? '.' : ' bulat.');
            continue;
        }
        $value = $decimal ? (float)$raw : (int)$raw;
        if ($value < $min) {
            $errors[] = "$label tidak boleh kurang dari $min.";
            continue;
        }
        $max = ['price' => 9999999999.99, 'daily_demand' => 99999999.99][$field] ?? 2147483647;
        if ($value > $max) {
            $errors[] = "$label terlalu besar (maksimal " . number_format($max, 0, ',', '.') . ").";
            continue;
        }
        $numbers[$field] = $value;
    }

    if ($errors) {
        $formError = implode(' ', $errors);
    } else {
        $data = [$formValues['sku'], $formValues['name'], $formValues['phone_model'],
                 $formValues['brand'], $formValues['color'], $numbers['price'],
                 $numbers['stock'], $numbers['daily_demand'], $numbers['lead_time'],
                 $numbers['safety_stock']];
        try {
            if ($id) {
                $cek = $pdo->prepare('SELECT COUNT(*) FROM products WHERE id=?');
                $cek->execute([$id]);
                if ((int)$cek->fetchColumn() === 0) {
                    $formError = 'Data casing yang diubah tidak ditemukan. Muat ulang halaman lalu coba lagi.';
                } else {
                    $sql = 'UPDATE products SET sku=?,name=?,phone_model=?,brand=?,color=?,price=?,stock=?,daily_demand=?,lead_time=?,safety_stock=? WHERE id=?';
                    $pdo->prepare($sql)->execute([...$data, $id]);
                    header('Location: products.php?success=1'); exit;
                }
            } else {
                $pdo->prepare('INSERT INTO products(sku,name,phone_model,brand,color,price,stock,daily_demand,lead_time,safety_stock) VALUES(?,?,?,?,?,?,?,?,?,?)')->execute($data);
                header('Location: products.php?success=1'); exit;
            }
        } catch (PDOException $e) {
            // Kode duplikat: SQLSTATE 23000 (SQLite & MySQL), MySQL error 1062.
            $isDuplicate = $e->getCode() === '23000'
                || (isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1062)
                || stripos($e->getMessage(), 'UNIQUE') !== false
                || stripos($e->getMessage(), 'Duplicate entry') !== false;
            $formError = $isDuplicate
                ? 'Kode casing "' . $formValues['sku'] . '" sudah dipakai casing lain. Gunakan kode yang berbeda.'
                : 'Data casing gagal disimpan. Periksa kembali isian form, lalu coba lagi.';
            error_log('CASESTOCK simpan produk gagal: ' . $e->getMessage());
        }
    }
}
$deleteError = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete') {
    require_csrf();
    $delId = (int)($_POST['id'] ?? 0);
    try {
        $cek = $pdo->prepare('SELECT COUNT(*) FROM stock_movements WHERE product_id=?');
        $cek->execute([$delId]);
        if ((int)$cek->fetchColumn() > 0) {
            // Riwayat stok adalah catatan laporan; menghapus casingnya
            // akan menghilangkan riwayat itu, jadi ditolak.
            $deleteError = 'Casing tidak bisa dihapus karena sudah punya riwayat stok masuk/keluar. Riwayat itu bagian dari laporan.';
        } else {
            $del = $pdo->prepare('DELETE FROM products WHERE id=?');
            $del->execute([$delId]);
            if ($del->rowCount() === 0) {
                $deleteError = 'Data casing yang dihapus tidak ditemukan.';
            } else {
                header('Location: products.php?deleted=1'); exit;
            }
        }
    } catch (PDOException $e) {
        error_log('CASESTOCK hapus produk gagal: ' . $e->getMessage());
        $deleteError = 'Data casing gagal dihapus. Coba lagi.';
    }
}
$edit = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM products WHERE id=?');
    $s->execute([(int)$_GET['edit']]);
    $edit = $s->fetch();
    if (!$edit) $deleteError = 'Data casing yang diubah tidak ditemukan.';
}
// Bila simpan gagal, tampilkan lagi form dengan isian yang tadi diketik.
if ($formError !== '') {
    $edit = $formValues;
}
$showForm = $edit || isset($_GET['tambah']);

// Pencarian dan filter status (Gambar 4.3).
$q = trim($_GET['q'] ?? '');
$status = in_array($_GET['status'] ?? '', ['aman', 'hampir', 'habis'], true) ? $_GET['status'] : '';
$rows = $pdo->query('SELECT *, (daily_demand*lead_time+safety_stock) AS rop FROM products ORDER BY name')->fetchAll();
$rows = array_values(array_filter($rows, function ($r) use ($q, $status) {
    if ($q !== '') {
        $hay = mb_strtolower($r['sku'].' '.$r['name'].' '.$r['phone_model']);
        if (mb_strpos($hay, mb_strtolower($q)) === false) return false;
    }
    $st = (int)$r['stock'] <= 0 ? 'habis' : ((int)$r['stock'] <= ceil($r['rop']) ? 'hampir' : 'aman');
    return $status === '' || $status === $st;
}));

$page_title = 'Data Casing';
$page_subtitle = 'Kelola data casing dan batas stok minimum.';
$page_action = '<a class="button primary" href="products.php?tambah=1">+ Tambah casing</a>';
include 'partials/header.php';
?>
<?php if (isset($_GET['success'])): ?><div class="toast success" role="status">Data casing berhasil disimpan.</div><?php endif; ?>
<?php if ($formError !== ''): ?><div class="toast danger" role="alert"><?=h($formError)?></div><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><div class="toast success" role="status">Data casing berhasil dihapus.</div><?php endif; ?>
<?php if ($deleteError !== ''): ?><div class="toast danger" role="alert"><?=h($deleteError)?></div><?php endif; ?>

<?php if ($showForm): ?>
<section class="panel">
  <h2><?=$edit ? 'Ubah casing' : 'Tambah casing baru'?></h2>
  <form method="post" class="form-grid">
    <input type="hidden" name="action" value="save">
    <?=csrf_field()?>
    <input type="hidden" name="id" value="<?=$edit['id'] ?? 0?>">
    <label>Kode casing<input name="sku" required value="<?=h($edit['sku'] ?? '')?>"></label>
    <label>Nama casing<input name="name" required value="<?=h($edit['name'] ?? '')?>"></label>
    <label>Tipe HP<input name="phone_model" required value="<?=h($edit['phone_model'] ?? '')?>"></label>
    <label>Varian / merek<input name="brand" value="<?=h($edit['brand'] ?? '')?>"></label>
    <label>Warna<input name="color" value="<?=h($edit['color'] ?? '')?>"></label>
    <label>Harga (Rp)<input type="number" step="0.01" min="0" name="price" value="<?=h($edit['price'] ?? 0)?>"></label>
    <label>Stok<input type="number" min="0" name="stock" value="<?=h($edit['stock'] ?? 0)?>"></label>
    <label>Penjualan rata-rata/hari (D)<input type="number" step=".01" min="0" name="daily_demand" value="<?=h($edit['daily_demand'] ?? 0)?>"></label>
    <label>Lead time (hari)<input type="number" min="1" name="lead_time" value="<?=h($edit['lead_time'] ?? 1)?>"></label>
    <label>Safety stock (SS)<input type="number" min="0" name="safety_stock" value="<?=h($edit['safety_stock'] ?? 0)?>"></label>
    <div class="form-actions"><button class="primary">Simpan</button><?php if ($edit): ?><a class="button" href="products.php">Batal</a><?php endif; ?></div>
  </form>
</section>
<?php else: ?>
<form method="get" class="filter-bar">
  <input class="search" type="search" name="q" placeholder="Cari kode, nama, atau tipe HP" value="<?=h($q)?>">
  <select name="status" onchange="this.form.submit()">
    <option value=""<?=$status===''?' selected':''?>>Semua status</option>
    <option value="aman"<?=$status==='aman'?' selected':''?>>Aman</option>
    <option value="hampir"<?=$status==='hampir'?' selected':''?>>Hampir habis</option>
    <option value="habis"<?=$status==='habis'?' selected':''?>>Habis</option>
  </select>
</form>

<section class="panel">
  <div class="table-wrap"><table>
    <thead><tr><th>Kode</th><th>Nama casing</th><th>Tipe HP</th><th>Varian</th><th>Stok</th><th>Min.</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?=h($r['sku'])?></td>
        <td><b><?=h($r['name'])?></b></td>
        <td><?=h($r['phone_model'])?></td>
        <td><?=h($r['brand'])?></td>
        <td><?=(int)$r['stock']?></td>
        <td><?=ceil($r['rop'])?></td>
        <td><?php if ((int)$r['stock'] <= 0): ?><span class="badge danger">Habis</span><?php elseif ((int)$r['stock'] <= ceil($r['rop'])): ?><span class="badge warning">Hampir habis</span><?php else: ?><span class="badge success">Aman</span><?php endif; ?></td>
        <td class="actions-cell"><div class="row-actions"><a class="action-btn edit" href="?edit=<?=$r['id']?>">Ubah</a><form method="post" onsubmit="return confirm('Hapus data casing ini?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$r['id']?>"><?=csrf_field()?><button type="submit" class="action-btn delete">Hapus</button></form></div></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="empty">Tidak ada data casing yang cocok.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>
<?php include 'partials/footer.php'; ?>
