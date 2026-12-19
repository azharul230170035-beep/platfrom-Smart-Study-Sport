<?php
require 'config/database.php';
if (session_status() === PHP_SESSION_NONE) session_start();
$pageTitle = 'Masuk';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $s = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $s->execute([trim($_POST['username'] ?? '')]);
    $u = $s->fetch();

    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $u['id'], 'name' => $u['name'], 'role' => $u['role']];
        header('Location: index.php');
        exit;
    } else {
        $error = 'Username atau password tidak sesuai.';
    }
}
require 'includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-6 col-lg-5"><div class="detail-panel">
<h2>Selamat datang kembali</h2><p class="muted">Masuk ke akun Smart Study Spot.</p>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<form method="post" class="vstack gap-3">
<input class="form-control" name="username" placeholder="Username" autocomplete="username" required>
<input class="form-control" type="password" name="password" placeholder="Password" autocomplete="current-password" required>
<button class="btn btn-green">Masuk</button>
</form>
<p class="mt-3 mb-0 small">Belum punya akun? <a href="register.php">Daftar</a></p>
</div></div></div>
<?php require 'includes/footer.php'; ?>
