<?php
require 'config/database.php'; require 'config/auth.php'; require_login();
$msg = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='save') {
    $id = (int)($_POST['id'] ?? 0);
    $data = [trim($_POST['sku']), trim($_POST['name']), trim($_POST['phone_model']), trim($_POST['brand']), trim($_POST['color']), (float)$_POST['price'], (int)$_POST['stock'], (float)$_POST['daily_demand'], (int)$_POST['lead_time'], (int)$_POST['safety_stock']];
    if ($id) {
        $sql = 'UPDATE products SET sku=?,name=?,phone_model=?,brand=?,color=?,price=?,stock=?,daily_demand=?,lead_time=?,safety_stock=? WHERE id=?';
        $pdo->prepare($sql)->execute([...$data, $id]);
    } else {
        $pdo->prepare('INSERT INTO products(sku,name,phone_model,brand,color,price,stock,daily_demand,lead_time,safety_stock) VALUES(?,?,?,?,?,?,?,?,?,?)')->execute($data);
    }
    header('Location: products.php?success=1'); exit;
}
if (isset($_GET['delete'])) {
    $pdo->prepare('DELETE FROM products WHERE id=?')->execute([(int)$_GET['delete']]);
    header('Location: products.php'); exit;
}
$edit = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM products WHERE id=?');
    $s->execute([(int)$_GET['edit']]);
    $edit = $s->fetch();
}
$showForm = $edit || isset($_GET['tambah']);

// Pencarian dan filter status (Gambar 4.3).
$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$rows = $pdo->query('SELECT *, (daily_demand*lead_time+safety_stock) AS rop FROM products ORDER BY name')->fetchAll();
$rows = array_values(array_filter($rows, function ($r) use ($q, $status) {
    if ($q !== '') {
        $hay = mb_strtolower($r['sku'].' '.$r['name'].' '.$r['phone_model']);
        if (mb_strpos($hay, mb_strtolower($q)) === false) return false;
    }
    $st = (int)$r['stock'] <= 0 ? 'habis' : ((int)$r['stock'] <= $r['rop'] ? 'hampir' : 'aman');
    return $status === '' || $status === $st;
}));

$page_title = 'Data Casing';
$page_subtitle = 'Kelola data casing dan batas stok minimum.';
$page_action = '<a class="button primary" href="products.php?tambah=1">+ Tambah casing</a>';
include 'partials/header.php';
?>
<?php if (isset($_GET['success'])): ?><div class="alert success">Data casing berhasil disimpan.</div><?php endif; ?>

<?php if ($showForm): ?>
<section class="panel">
  <h2><?=$edit ? 'Ubah casing' : 'Tambah casing baru'?></h2>
  <form method="post" class="form-grid">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?=$edit['id'] ?? 0?>">
    <label>Kode casing<input name="sku" required value="<?=h($edit['sku'] ?? '')?>"></label>
    <label>Nama casing<input name="name" required value="<?=h($edit['name'] ?? '')?>"></label>
    <label>Tipe HP<input name="phone_model" required value="<?=h($edit['phone_model'] ?? '')?>"></label>
    <label>Varian / merek<input name="brand" value="<?=h($edit['brand'] ?? '')?>"></label>
    <label>Warna<input name="color" value="<?=h($edit['color'] ?? '')?>"></label>
    <label>Harga (Rp)<input type="number" min="0" name="price" value="<?=h($edit['price'] ?? 0)?>"></label>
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
        <td><?php if ((int)$r['stock'] <= 0): ?><span class="badge danger">Habis</span><?php elseif ((int)$r['stock'] <= $r['rop']): ?><span class="badge warning">Hampir habis</span><?php else: ?><span class="badge success">Aman</span><?php endif; ?></td>
        <td><a href="?edit=<?=$r['id']?>">Ubah</a> · <a class="danger-link" href="?delete=<?=$r['id']?>" onclick="return confirm('Hapus data casing ini?')">Hapus</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="empty">Tidak ada data casing yang cocok.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>
<?php include 'partials/footer.php'; ?>
