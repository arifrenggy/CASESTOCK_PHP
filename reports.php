<?php
require 'config/database.php'; require 'config/auth.php'; require_login();
$rows  = $pdo->query("SELECT m.*,p.sku,p.name,p.phone_model FROM stock_movements m JOIN products p ON p.id=m.product_id ORDER BY m.created_at DESC, m.id DESC")->fetchAll();
$stock = $pdo->query('SELECT * FROM products ORDER BY stock ASC')->fetchAll();

$page_title = 'Laporan';
$page_subtitle = 'Riwayat pergerakan stok dan posisi inventori.';
// Tombol cetak di kanan atas, sejajar label Admin Konter.
$page_action = '<button type="button" class="button primary no-print" onclick="window.print()">Cetak laporan</button>';
include 'partials/header.php';
?>
<section class="panel">
  <h2>Riwayat Barang Masuk &amp; Keluar</h2>
  <div class="table-wrap"><table>
    <thead><tr><th>Tanggal</th><th>SKU</th><th>Produk</th><th>Jenis</th><th>Jumlah</th><th>Catatan</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td><?=h($r['created_at'])?></td><td><?=h($r['sku'])?></td><td><?=h($r['name'].' / '.$r['phone_model'])?></td><td><?=$r['type']==='IN'?'Masuk':'Keluar'?></td><td><?=(int)$r['quantity']?></td><td><?=h($r['note'])?></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="empty">Belum ada riwayat pergerakan stok.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>

<section class="panel">
  <h2>Posisi Stok &amp; ROP</h2>
  <div class="table-wrap"><table>
    <thead><tr><th>SKU</th><th>Produk</th><th>Stok</th><th>D (per hari)</th><th>Lead time</th><th>SS</th><th>ROP</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($stock as $p): $rop = ceil($p['daily_demand']*$p['lead_time']+$p['safety_stock']); ?>
      <tr><td><?=h($p['sku'])?></td><td><?=h($p['name'])?></td><td><?=(int)$p['stock']?></td><td><?=number_format($p['daily_demand'],2)?></td><td><?=(int)$p['lead_time']?> hari</td><td><?=(int)$p['safety_stock']?></td><td><?=$rop?></td><td><?php if ((int)$p['stock'] <= 0): ?><span class="badge danger">Habis</span><?php elseif ((int)$p['stock'] <= $rop): ?><span class="badge warning">Hampir habis</span><?php else: ?><span class="badge success">Aman</span><?php endif; ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$stock): ?><tr><td colspan="8" class="empty">Belum ada data casing.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
<?php include 'partials/footer.php'; ?>
