<?php
require 'config/database.php'; require 'config/auth.php'; require_login();
$error = '';
$ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kind = $_POST['kind'] ?? '';
    $pid  = (int)($_POST['product_id'] ?? 0);
    $qty  = (int)($_POST['quantity'] ?? 0);
    $note = trim($_POST['note'] ?? '');
    if ($qty <= 0) {
        $error = 'Jumlah harus lebih dari 0.';
    } elseif ($kind === 'in') {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE products SET stock=stock+? WHERE id=?')->execute([$qty, $pid]);
        $pdo->prepare("INSERT INTO stock_movements(product_id,type,quantity,note) VALUES(?,'IN',?,?)")->execute([$pid, $qty, $note]);
        $pdo->commit();
        header('Location: stock.php?ok=in'); exit;
    } elseif ($kind === 'out') {
        $s = $pdo->prepare('SELECT stock FROM products WHERE id=?');
        $s->execute([$pid]);
        $stock = (int)$s->fetchColumn();
        if ($qty > $stock) {
            $error = 'Stok tidak mencukupi.';
        } else {
            $jenis = trim($_POST['jenis'] ?? 'Terjual');
            $catatan = $note !== '' ? $jenis . ' — ' . $note : $jenis;
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE products SET stock=stock-? WHERE id=?')->execute([$qty, $pid]);
            $pdo->prepare("INSERT INTO stock_movements(product_id,type,quantity,note) VALUES(?,'OUT',?,?)")->execute([$pid, $qty, $catatan]);
            $pdo->commit();
            header('Location: stock.php?ok=out'); exit;
        }
    }
}
if (($_GET['ok'] ?? '') === 'in')  $ok = 'Stok masuk dicatat, stok bertambah.';
if (($_GET['ok'] ?? '') === 'out') $ok = 'Stok keluar tercatat. Stok telah diperbarui.';

$products = $pdo->query('SELECT id,sku,name,phone_model,stock FROM products ORDER BY name')->fetchAll();
$options = function () use ($products) {
    foreach ($products as $p) {
        echo '<option value="' . (int)$p['id'] . '">' . h($p['sku'] . ' · ' . $p['name'] . ' · ' . $p['phone_model'] . ' (stok ' . (int)$p['stock'] . ')') . '</option>';
    }
};

$page_title = 'Catat Stok';
$page_subtitle = 'Catat stok masuk dari pemasok dan stok keluar karena penjualan.';
include 'partials/header.php';
?>
<?php if ($error): ?><div class="alert danger"><?=h($error)?></div><?php endif; ?>
<?php if ($ok): ?><div class="alert success"><?=h($ok)?></div><?php endif; ?>

<div class="stock-cards">
  <section class="panel" id="stok-masuk">
    <h2>Stok masuk</h2>
    <form method="post" class="form-stack">
      <input type="hidden" name="kind" value="in">
      <label>Casing<select name="product_id" required><?php $options(); ?></select></label>
      <label>Jumlah<input name="quantity" type="number" min="1" required></label>
      <label>Keterangan<input name="note" placeholder="Opsional"></label>
      <div class="form-actions"><button class="primary">Simpan stok masuk</button></div>
    </form>
  </section>

  <section class="panel" id="stok-keluar">
    <h2>Stok keluar</h2>
    <form method="post" class="form-stack">
      <input type="hidden" name="kind" value="out">
      <label>Casing<select name="product_id" required><?php $options(); ?></select></label>
      <label>Jumlah<input name="quantity" type="number" min="1" required></label>
      <label>Jenis<select name="jenis">
        <option>Terjual</option>
        <option>Rusak</option>
        <option>Hilang</option>
        <option>Lainnya</option>
      </select></label>
      <label>Keterangan<input name="note" placeholder="Opsional"></label>
      <div class="form-actions"><button class="primary">Simpan stok keluar</button></div>
    </form>
  </section>
</div>
<?php include 'partials/footer.php'; ?>
