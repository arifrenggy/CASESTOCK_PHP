<?php
require 'config/database.php';
require 'config/auth.php'; require_login();

$total  = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$units  = (int)$pdo->query('SELECT COALESCE(SUM(stock),0) FROM products')->fetchColumn();
// Stok minimum: masih ada stok tetapi sudah mencapai batas ROP.
$low    = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE stock > 0 AND stock <= CEIL(daily_demand*lead_time+safety_stock)')->fetchColumn();
// Stok habis: stok nol.
$empty  = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE stock <= 0')->fetchColumn();
$alerts = $pdo->query("SELECT *, (daily_demand*lead_time+safety_stock) AS rop FROM products WHERE stock <= CEIL(daily_demand*lead_time+safety_stock) ORDER BY stock ASC, name ASC")->fetchAll();
$recent = $pdo->query("SELECT m.*,p.name,p.sku FROM stock_movements m JOIN products p ON p.id=m.product_id ORDER BY m.created_at DESC, m.id DESC LIMIT 6")->fetchAll();

$page_title = 'Dashboard';
$page_subtitle = 'Ringkasan kondisi stok hari ini.';
// Tanpa tombol Catat stok di dashboard (permintaan Arif); label
// Admin Konter tetap tampil di kanan atas lewat header.
include 'partials/header.php';
?>
<div class="stats">
  <div class="stat"><span>Jenis casing</span><strong><?=$total?></strong></div>
  <div class="stat"><span>Total unit stok</span><strong><?=$units?></strong></div>
  <div class="stat"><span>Stok minimum</span><strong><?=$low?></strong><?php if($low): ?><span class="badge warning">Perlu tindakan</span><?php endif; ?></div>
  <div class="stat"><span>Stok habis</span><strong><?=$empty?></strong><?php if($empty): ?><span class="badge danger">Perlu tindakan</span><?php endif; ?></div>
</div>

<div class="panels-2">
  <section class="panel">
    <h2>Perlu dipesan ulang</h2>
    <?php if (!$alerts): ?><p class="empty">Semua stok aman, belum ada yang mencapai batas minimum.</p><?php endif; ?>
    <?php foreach ($alerts as $r): ?>
    <div class="list-row">
      <div><b><?=h($r['name'])?></b><small><?=h($r['phone_model'])?> · sisa <?=(int)$r['stock']?> / min <?=ceil($r['rop'])?></small></div>
      <?php if ((int)$r['stock'] <= 0): ?><span class="badge danger">Habis</span><?php else: ?><span class="badge warning">Hampir habis</span><?php endif; ?>
    </div>
    <?php endforeach; ?>
  </section>

  <section class="panel">
    <h2>Aktivitas stok terbaru</h2>
    <?php if (!$recent): ?><p class="empty">Belum ada aktivitas stok tercatat.</p><?php endif; ?>
    <?php foreach ($recent as $m): ?>
    <div class="list-row">
      <div><b><?=h($m['name'])?></b><small><?=h(date('d M', strtotime($m['created_at'])))?> · <?=$m['type']==='IN'?'Masuk':'Keluar'?></small></div>
      <span class="qty"><?=$m['type']==='IN'?'+':'−'?><?=(int)$m['quantity']?></span>
    </div>
    <?php endforeach; ?>
  </section>
</div>
<?php include 'partials/footer.php'; ?>
