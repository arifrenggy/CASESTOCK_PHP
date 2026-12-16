<?php
require 'config/database.php'; require 'config/auth.php'; require_login();
$error = '';
$ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $kind = $_POST['kind'] ?? '';
    $pid  = (int)($_POST['product_id'] ?? 0);
    $qtyRaw = trim($_POST['quantity'] ?? '');
    $note = trim($_POST['note'] ?? '');
    // Jumlah harus bilangan bulat murni: "2.9" dan "3abc" ditolak,
    // bukan diam-diam dipotong menjadi 2 dan 3.
    if (!preg_match('/^\d+$/', $qtyRaw) || (int)$qtyRaw <= 0 || (float)$qtyRaw > 2147483647) {
        $error = 'Jumlah harus bilangan bulat lebih dari 0.';
    } elseif (mb_strlen($note) > 240) {
        $error = 'Keterangan maksimal 240 karakter.';
    } elseif ($kind !== 'in' && $kind !== 'out') {
        $error = 'Jenis catatan stok tidak valid.';
    } else {
        $qty = (int)$qtyRaw;
        $s = $pdo->prepare('SELECT stock FROM products WHERE id=?');
        $s->execute([$pid]);
        $stockNow = $s->fetchColumn();
        if ($stockNow === false) {
            $error = 'Casing yang dipilih tidak ditemukan. Muat ulang halaman lalu coba lagi.';
        } else {
            try {
                $pdo->beginTransaction();
                if ($kind === 'in') {
                    $upd = $pdo->prepare('UPDATE products SET stock=stock+? WHERE id=?');
                    $upd->execute([$qty, $pid]);
                    $catatan = $note;
                    $type = 'IN';
                } else {
                    // Kurangi stok hanya bila mencukupi, dalam satu query,
                    // agar dua catatan bersamaan tidak membuat stok negatif.
                    $upd = $pdo->prepare('UPDATE products SET stock=stock-? WHERE id=? AND stock>=?');
                    $upd->execute([$qty, $pid, $qty]);
                    if ($upd->rowCount() === 0) {
                        $pdo->rollBack();
                        $error = 'Stok tidak mencukupi. Sisa stok saat ini ' . (int)$stockNow . '.';
                    }
                    $jenis = $_POST['jenis'] ?? 'Terjual';
                    if (!in_array($jenis, ['Terjual', 'Rusak', 'Hilang', 'Lainnya'], true)) {
                        $jenis = 'Lainnya';
                    }
                    $catatan = $note !== '' ? $jenis . ' — ' . $note : $jenis;
                    $type = 'OUT';
                }
                if ($error === '') {
                    $pdo->prepare('INSERT INTO stock_movements(product_id,type,quantity,note) VALUES(?,?,?,?)')
                        ->execute([$pid, $type, $qty, $catatan]);
                    $pdo->commit();
                    header('Location: stock.php?ok=' . $kind); exit;
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('CASESTOCK catat stok gagal: ' . $e->getMessage());
                $error = 'Catatan stok gagal disimpan. Periksa kembali isian form, lalu coba lagi.';
            }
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
// Tombol pencatat stok di kanan atas, sejajar label Admin Konter.
$page_action = '<a class="button primary" href="#stok-masuk">+ Stok masuk</a>'
             . '<a class="button" href="#stok-keluar">Stok keluar</a>';
include 'partials/header.php';
?>
<?php if ($error): ?><div class="toast danger" role="alert"><?=h($error)?></div><?php endif; ?>
<?php if ($ok): ?><div class="toast success" role="status"><?=h($ok)?></div><?php endif; ?>

<div class="stock-cards">
  <section class="panel" id="stok-masuk">
    <h2>Stok masuk</h2>
    <form method="post" class="form-stack">
      <input type="hidden" name="kind" value="in">
      <?=csrf_field()?>
      <label>Casing<select name="product_id" required><?php $options(); ?></select></label>
      <label>Jumlah<input name="quantity" type="number" min="1" required></label>
      <label>Keterangan<input name="note" maxlength="255" placeholder="Opsional"></label>
      <div class="form-actions"><button class="primary">Simpan stok masuk</button></div>
    </form>
  </section>

  <section class="panel" id="stok-keluar">
    <h2>Stok keluar</h2>
    <form method="post" class="form-stack">
      <input type="hidden" name="kind" value="out">
      <?=csrf_field()?>
      <label>Casing<select name="product_id" required><?php $options(); ?></select></label>
      <label>Jumlah<input name="quantity" type="number" min="1" required></label>
      <label>Jenis<select name="jenis">
        <option>Terjual</option>
        <option>Rusak</option>
        <option>Hilang</option>
        <option>Lainnya</option>
      </select></label>
      <label>Keterangan<input name="note" maxlength="255" placeholder="Opsional"></label>
      <div class="form-actions"><button class="primary">Simpan stok keluar</button></div>
    </form>
  </section>
</div>
<?php include 'partials/footer.php'; ?>
