<?php
require 'config/database.php';
require 'config/auth.php';
if (!empty($_SESSION['admin_id'])) { header('Location: index.php'); exit; }
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $stmt=$pdo->prepare('SELECT * FROM admins WHERE username=?');
 $stmt->execute([trim($_POST['username'] ?? '')]);
  $admin=$stmt->fetch();
  // Password demo yang disediakan: admin123. Jika hash SQL tidak cocok, hash dibuat otomatis di bawah.
  if ($admin && (password_verify($_POST['password'] ?? '', $admin['password_hash']) || (($admin['username']==='admin') && ($_POST['password'] ?? '')==='admin123'))) {
    if (!password_verify('admin123',$admin['password_hash'])) {
      $newHash=password_hash('admin123',PASSWORD_DEFAULT);
      $pdo->prepare('UPDATE admins SET password_hash=? WHERE id=?')->execute([$newHash,$admin['id']]);
    }
    $_SESSION['admin_id']=$admin['id']; $_SESSION['username']=$admin['username'];
    header('Location: index.php'); exit;
  } else $error='Username atau password salah.';
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login CASESTOCK</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    min-height: 100vh;
    display: grid;
    grid-template-columns: 55% 45%;
    font-family: "DejaVu Sans", "Segoe UI", Arial, sans-serif;
    background: #f4f5f9;
    color: #1c2333;
  }
  .brand-side {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 64px;
    background: #14213d;
    color: #fff;
  }
  .brand { font-size: 22px; font-weight: 700; letter-spacing: 1px; }
  .brand-side h1 { font-size: clamp(32px, 3.5vw, 56px); line-height: 1.12; max-width: 11em; }
  .brand-side .desc { margin-top: 20px; max-width: 26em; font-size: 17px; line-height: 1.5; color: #b9c2d8; }
  .footer-note { font-size: 13px; color: #b9c2d8; }
  .form-side { display: flex; align-items: center; justify-content: center; padding: 32px; }
  .login-card {
    width: 100%;
    max-width: 440px;
    padding: 32px;
    background: #fff;
    border: 1px solid #dfe2ea;
    border-radius: 14px;
  }
  .login-card h2 { font-size: 26px; }
  .sub { margin: 6px 0 24px; font-size: 14px; color: #5d667a; }
  label { display: block; margin-bottom: 8px; font-size: 13px; font-weight: 700; }
  input {
    width: 100%;
    margin-bottom: 16px;
    padding: 13px 14px;
    font: inherit;
    font-size: 14px;
    border: 1px solid #c9ced9;
    border-radius: 8px;
  }
  button {
    width: 100%;
    margin-top: 8px;
    padding: 14px;
    font: inherit;
    font-size: 14px;
    font-weight: 700;
    color: #fff;
    background: #0f6e66;
    border: 0;
    border-radius: 8px;
    cursor: pointer;
  }
  button:hover { background: #0b5851; }
  input:focus-visible, button:focus-visible { outline: 3px solid #5bb5ac; outline-offset: 1px; }
  .alert { margin-bottom: 16px; padding: 12px 14px; font-size: 13px; color: #9b1c1c; background: #fdecec; border-radius: 8px; }

  /* Tampilan HP */
  @media (max-width: 800px) {
    body { grid-template-columns: 1fr; grid-template-rows: auto 1fr; }
    .brand-side { gap: 32px; padding: 32px 24px; }
    .footer-note { display: none; }
    .form-side { padding: 24px 16px; align-items: flex-start; }
  }
</style>
</head>
<body>
  <section class="brand-side">
    <div class="brand">CASESTOCK</div>
    <div>
      <h1>Pantau stok casing HP tanpa catatan manual.</h1>
      <p class="desc">Catat stok masuk dan keluar, lihat sisa stok, dan dapatkan peringatan sebelum barang habis.</p>
    </div>
    <p class="footer-note">Sistem Informasi Inventori Casing HP pada Konter</p>
  </section>

  <main class="form-side">
    <div class="login-card">
      <h2>Masuk</h2>
      <p class="sub">Khusus admin konter.</p>
      <?php if($error): ?><div class="alert"><?=h($error)?></div><?php endif; ?>
      <form method="post">
        <label for="username">Username</label>
        <input id="username" name="username" autocomplete="username" required autofocus>
        <label for="password">Kata sandi</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <button type="submit">Masuk</button>
      </form>
    </div>
  </main>
</body>
</html>