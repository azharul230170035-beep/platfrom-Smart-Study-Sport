<?php
require 'config/database.php';
$pageTitle = 'Daftar';
if (session_status() === PHP_SESSION_NONE) session_start();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'student';

    if (!in_array($role, ['student', 'owner'], true)) $role = 'student';

    if ($name === '' || $username === '' || !preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username) || strlen($pass) < 8) {
        $error = 'Lengkapi data dengan benar. Username 3–30 karakter (huruf, angka, atau _), password minimal 8 karakter.';
    } else {
        try {
            $s = $pdo->prepare('INSERT INTO users(name, username, password, role) VALUES(?,?,?,?)');
            $s->execute([$name, $username, password_hash($pass, PASSWORD_DEFAULT), $role]);
            $_SESSION['flash'] = 'Pendaftaran berhasil. Silakan masuk.';
            header('Location: login.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Username sudah digunakan. Silakan pilih username lain.';
        }
    }
}
require 'includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-6 col-lg-5"><div class="detail-panel">
<h2>Buat akun</h2><p class="muted">Mulai temukan tempat belajar yang sesuai.</p>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<form method="post" class="vstack gap-3">
<input class="form-control" name="name" placeholder="Nama lengkap" maxlength="100" required>
<input class="form-control" name="username" placeholder="Username (3–30 karakter)" minlength="3" maxlength="30" pattern="[A-Za-z0-9_]+" required>
<input class="form-control" type="password" name="password" placeholder="Password (min. 8 karakter)" minlength="8" required>
<select class="form-select" name="role"><option value="student">Mahasiswa</option><option value="owner">Pemilik tempat</option></select>
<button class="btn btn-green">Daftar</button>
</form>
<p class="mt-3 mb-0 small">Sudah punya akun? <a href="login.php">Masuk</a></p>
</div></div></div>
<?php require 'includes/footer.php'; ?>
