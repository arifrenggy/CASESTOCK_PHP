<?php
require_once __DIR__.'/../config/auth.php';
require_login();
$current = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$nav = [
    'index.php'    => 'Dashboard',
    'products.php' => 'Data Casing',
    'stock.php'    => 'Catat Stok',
    'reports.php'  => 'Riwayat &amp; Laporan',
];
// Halaman lama stok masuk/keluar masuk menu Catat Stok.
if (in_array($current, ['stock_in.php', 'sales.php'], true)) {
    $current = 'stock.php';
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=h($page_title ?? 'CASESTOCK')?> · CASESTOCK</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="layout">
<aside class="sidebar">
  <div class="brand">CASESTOCK</div>
  <small>Inventori Casing HP</small>
  <nav>
    <?php foreach ($nav as $file => $label): ?>
    <a href="<?=$file?>"<?= $current === $file ? ' class="active"' : '' ?>><?=$label?></a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-bottom"><form method="post" action="logout.php"><?=csrf_field()?><button type="submit" class="logout-link">Keluar</button></form></div>
</aside>
<main class="main">
  <header class="page-head">
    <div>
      <h1><?=h($page_title ?? 'CASESTOCK')?></h1>
      <?php if (!empty($page_subtitle)): ?><p class="muted"><?=h($page_subtitle)?></p><?php endif; ?>
    </div>
    <div class="page-actions">
      <span class="admin-pill">Admin Konter</span>
      <?=$page_action ?? ''?>
    </div>
  </header>
