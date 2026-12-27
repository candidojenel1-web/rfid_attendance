<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';

if (is_admin_logged_in()) {
    header('Location: logs.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $mysqli->prepare("SELECT id, username, password_hash, full_name FROM admins WHERE username = ? LIMIT 1");
    if (!$stmt) {
        error_log('login prepare failed: ' . $mysqli->error);
        $error = 'Hindi ma-verify ang login ngayon.';
    } else {
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_name'] = $admin['full_name'];
            header('Location: logs.php');
            exit;
        } else {
            $error = 'Mali ang username o password.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Login</title>
  <style>
    :root {
      --bg-deep: #070d1a;
      --bg-mid: #0f172a;
      --bg-elev: #1e293b;
      --surface: #ffffff;
      --surface-soft: #f8fafc;
      --text-primary: #0f172a;
      --text-muted: #64748b;
      --text-on-dark: #f1f5f9;
      --border-strong: #cbd5e1;
      --ring: rgba(37, 99, 235, 0.18);
      --primary: #2563eb;
      --primary-hover: #1d4ed8;
      --danger-bg: #fee2e2;
      --danger-fg: #991b1b;
      --danger-bd: #fca5a5;
      --shadow-card: 0 24px 60px -15px rgba(2, 6, 23, 0.55), 0 0 0 1px rgba(255, 255, 255, 0.08);
      --radius-sm: 10px;
      --radius-md: 14px;
      --radius-lg: 20px;
    }

    *, *::before, *::after { box-sizing: border-box; }

    body {
      margin: 0;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: "Inter", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
      color: var(--text-primary);
      background:
        radial-gradient(ellipse 80% 55% at 85% 0%, rgba(37, 99, 235, 0.32), transparent 60%),
        radial-gradient(ellipse 70% 50% at 10% 100%, rgba(14, 165, 233, 0.22), transparent 55%),
        linear-gradient(160deg, var(--bg-deep) 0%, var(--bg-mid) 55%, var(--bg-elev) 100%);
      padding: 24px 16px;
      -webkit-font-smoothing: antialiased;
    }

    .card {
      width: 100%;
      max-width: 420px;
      background: var(--surface);
      border-radius: var(--radius-lg);
      padding: 32px 28px;
      box-shadow: var(--shadow-card);
    }

    .title {
      margin: 0;
      font-size: 1.65rem;
      font-weight: 800;
      letter-spacing: -0.025em;
    }

    .subtitle {
      margin: 5px 0 22px;
      color: var(--text-muted);
      font-size: 0.93rem;
    }

    .err {
      background: var(--danger-bg);
      color: var(--danger-fg);
      border: 1px solid var(--danger-bd);
      padding: 11px 14px;
      border-radius: var(--radius-sm);
      font-size: 0.9rem;
      font-weight: 600;
      margin-bottom: 16px;
    }

    .field { margin-top: 14px; }
    .field:first-child { margin-top: 0; }

    label {
      display: block;
      font-size: 0.88rem;
      font-weight: 700;
      margin-bottom: 6px;
    }

    input {
      width: 100%;
      padding: 11px 13px;
      font-size: 0.95rem;
      color: var(--text-primary);
      background: var(--surface);
      border: 1px solid var(--border-strong);
      border-radius: var(--radius-sm);
      outline: none;
      transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    input:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3.5px var(--ring);
    }

    .btn-login {
      width: 100%;
      margin-top: 20px;
      padding: 12px 18px;
      border-radius: var(--radius-sm);
      border: 1px solid transparent;
      background: var(--primary);
      color: #ffffff;
      font-size: 0.98rem;
      font-weight: 700;
      cursor: pointer;
      box-shadow: 0 8px 20px -6px rgba(37, 99, 235, 0.75);
      transition: background 0.15s ease, transform 0.12s ease;
    }

    .btn-login:hover {
      background: var(--primary-hover);
      transform: translateY(-1px);
    }

    .footer-link {
      margin: 18px 0 0;
      text-align: center;
      font-size: 0.9rem;
    }

    .footer-link a {
      color: var(--primary);
      text-decoration: none;
      font-weight: 650;
    }

    .footer-link a:hover { text-decoration: underline; }

    @media (max-width: 480px) {
      .card { padding: 24px 20px; border-radius: var(--radius-md); }
    }
  </style>
</head>
<body>
  <main class="card">
    <h1 class="title">Admin Login</h1>
    <p class="subtitle">Mag-sign in para ma-access ang users at attendance logs.</p>

    <?php if ($error): ?>
      <div class="err"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="on">
      <div class="field">
        <label for="username">Username</label>
        <input id="username" type="text" name="username" required autofocus>
      </div>

      <div class="field">
        <label for="password">Password</label>
        <input id="password" type="password" name="password" required>
      </div>

      <button type="submit" class="btn-login">Log In</button>
    </form>

    <p class="footer-link"><a href="index.php">Balik sa Tap Kiosk</a></p>
  </main>
</body>
</html>
