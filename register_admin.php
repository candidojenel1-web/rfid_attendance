<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($fullName === '' || $username === '' || $password === '') {
        $error = 'Kumpletuhin lahat ng fields.';
    } elseif ($password !== $confirm) {
        $error = 'Hindi tugma ang password at confirm password.';
    } elseif (strlen($password) < 6) {
        $error = 'Dapat at least 6 characters ang password.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $mysqli->prepare(
            "INSERT INTO admins (username, password_hash, full_name) VALUES (?, ?, ?)"
        );
        $stmt->bind_param('sss', $username, $hash, $fullName);

        if ($stmt->execute()) {
            $success = 'Nag-register na ang admin account. Puwede ka nang mag-login.';
        } elseif ($mysqli->errno === 1062) {
            $error = 'Gamit na ang username na iyan.';
        } else {
            $error = 'Hindi na-save ang admin account.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Register Admin</title>
  <style>
    body { font-family: system-ui, sans-serif; max-width: 420px; margin: 60px auto; padding: 0 16px; }
    label { display: block; margin-top: 12px; font-weight: 600; }
    input, button { width: 100%; padding: 10px; margin-top: 6px; box-sizing: border-box; }
    button { margin-top: 16px; cursor: pointer; font-weight: 600; }
    .err { background: #fee2e2; color: #991b1b; padding: 10px; border-radius: 8px; margin-top: 12px; }
    .ok { background: #dcfce7; color: #166534; padding: 10px; border-radius: 8px; margin-top: 12px; }
  </style>
</head>
<body>
  <h1>Register Admin</h1>

  <?php if ($error): ?>
    <div class="err"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <?php if ($success): ?>
    <div class="ok"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <form method="post">
    <label>Full Name</label>
    <input type="text" name="full_name" required autofocus>

    <label>Username</label>
    <input type="text" name="username" required>

    <label>Password</label>
    <input type="password" name="password" required>

    <label>Confirm Password</label>
    <input type="password" name="confirm_password" required>

    <button type="submit">Create Admin</button>
  </form>

  <p>
    <a href="login.php">Pumunta sa Admin Login</a> |
    <a href="index.php">Tap Kiosk</a>
  </p>
</body>
</html>
