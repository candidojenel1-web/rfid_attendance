<?php
require_once __DIR__ . '/config/auth.php';
require_admin_page();
require_once __DIR__ . '/config/db.php';

$shifts = [];
$res = $mysqli->query("SELECT id, name, start_time, end_time FROM shifts ORDER BY start_time ASC");
if ($res) {
    $shifts = $res->fetch_all(MYSQLI_ASSOC);
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register RFID User</title>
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
      --border: #e2e8f0;
      --border-strong: #cbd5e1;
      --ring: rgba(37, 99, 235, 0.18);
      --primary: #2563eb;
      --primary-hover: #1d4ed8;
      --success-bg: #dcfce7;
      --success-fg: #166534;
      --success-bd: #86efac;
      --danger-bg: #fee2e2;
      --danger-fg: #991b1b;
      --danger-bd: #fca5a5;
      --shadow-card: 0 24px 60px -15px rgba(2, 6, 23, 0.55), 0 0 0 1px rgba(255, 255, 255, 0.08);
      --radius-sm: 10px;
      --radius-md: 14px;
      --radius-lg: 20px;
      --radius-pill: 999px;
    }

    *, *::before, *::after { box-sizing: border-box; }

    body {
      margin: 0;
      min-height: 100vh;
      font-family: "Inter", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
      color: var(--text-primary);
      background:
        radial-gradient(ellipse 80% 55% at 85% 0%, rgba(37, 99, 235, 0.32), transparent 60%),
        radial-gradient(ellipse 70% 50% at 10% 100%, rgba(14, 165, 233, 0.22), transparent 55%),
        linear-gradient(160deg, var(--bg-deep) 0%, var(--bg-mid) 55%, var(--bg-elev) 100%);
      padding: 28px 16px 48px;
      -webkit-font-smoothing: antialiased;
    }

    .container {
      width: 100%;
      max-width: 560px;
      margin: 0 auto;
    }

    .nav {
      display: flex;
      align-items: center;
      justify-content: center;
      flex-wrap: wrap;
      gap: 8px;
      margin-bottom: 20px;
    }

    .nav a {
      text-decoration: none;
      color: var(--text-on-dark);
      background: rgba(255, 255, 255, 0.08);
      border: 1px solid rgba(255, 255, 255, 0.16);
      padding: 8px 16px;
      border-radius: var(--radius-pill);
      font-size: 0.88rem;
      font-weight: 600;
      backdrop-filter: blur(10px);
      transition: background 0.18s ease, transform 0.15s ease, border-color 0.18s ease;
    }

    .nav a:hover {
      background: rgba(255, 255, 255, 0.18);
      border-color: rgba(255, 255, 255, 0.3);
      transform: translateY(-1px);
    }

    .nav a.is-active {
      background: var(--primary);
      border-color: rgba(147, 197, 253, 0.55);
      color: #ffffff;
      box-shadow: 0 8px 20px -6px rgba(37, 99, 235, 0.75);
    }

    .panel {
      background: var(--surface);
      border-radius: var(--radius-lg);
      padding: 28px;
      box-shadow: var(--shadow-card);
    }

    .page-title {
      margin: 0;
      font-size: 1.65rem;
      font-weight: 800;
      letter-spacing: -0.025em;
    }

    .page-subtitle {
      margin: 5px 0 20px;
      color: var(--text-muted);
      font-size: 0.94rem;
    }

    .field { margin-top: 14px; }
    .field:first-child { margin-top: 0; }

    label {
      display: block;
      font-size: 0.88rem;
      font-weight: 700;
      color: var(--text-primary);
      margin-bottom: 6px;
    }

    input, select {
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

    input:focus, select:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3.5px var(--ring);
    }

    #rfid_uid {
      font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
      letter-spacing: 0.04em;
      background: var(--surface-soft);
    }

    .btn-submit {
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
      transition: background 0.15s ease, transform 0.12s ease, opacity 0.15s ease;
    }

    .btn-submit:hover:not(:disabled) {
      background: var(--primary-hover);
      transform: translateY(-1px);
    }

    .btn-submit:disabled {
      opacity: 0.65;
      cursor: not-allowed;
    }

    .msg {
      margin-top: 16px;
      padding: 12px 14px;
      border-radius: var(--radius-sm);
      font-size: 0.92rem;
      font-weight: 600;
      border: 1px solid transparent;
    }

    .ok {
      background: var(--success-bg);
      color: var(--success-fg);
      border-color: var(--success-bd);
    }

    .err {
      background: var(--danger-bg);
      color: var(--danger-fg);
      border-color: var(--danger-bd);
    }

    @media (max-width: 480px) {
      body { padding: 16px 12px 36px; }
      .panel { padding: 20px; border-radius: var(--radius-md); }
    }
  </style>
</head>
<body>
  <div class="container">
    <nav class="nav">
      <a href="index.php">Tap Kiosk</a>
      <a href="register.php" class="is-active">Register</a>
      <a href="manage_users.php">Manage Users / RFID</a>
      <a href="logs.php">Logs</a>
      <a href="logout.php">Logout</a>
    </nav>

    <main class="panel">
      <h1 class="page-title">Register RFID Card</h1>
      <p class="page-subtitle">I-tap ang bagong card sa USB reader at itakda ang shift.</p>

      <form id="regForm">
        <div class="field">
          <label for="rfid_uid">RFID UID (i-tap ang card)</label>
          <input id="rfid_uid" type="text" name="rfid_uid" required autocomplete="off" autofocus>
        </div>

        <div class="field">
          <label for="student_or_emp_no">Employee No.</label>
          <input id="student_or_emp_no" type="text" name="student_or_emp_no" required>
        </div>

        <div class="field">
          <label for="full_name">Full Name</label>
          <input id="full_name" type="text" name="full_name" required>
        </div>

        <div class="field">
          <label for="department">Department / Section</label>
          <input id="department" type="text" name="department" required>
        </div>

        <div class="field">
          <label for="shift_id">Schedule / Shift</label>
          <select id="shift_id" name="shift_id" required>
            <?php if (!$shifts): ?>
              <option value="">Walang shift schedule sa DB</option>
            <?php else: ?>
              <?php foreach ($shifts as $s): ?>
                <option value="<?= (int)$s['id'] ?>">
                  <?= htmlspecialchars($s['name']) ?> (<?= substr($s['start_time'], 0, 5) ?> - <?= substr($s['end_time'], 0, 5) ?>)
                </option>
              <?php endforeach; ?>
            <?php endif; ?>
          </select>
        </div>

        <button type="submit" class="btn-submit">Save User</button>
      </form>

      <div id="msg" class="msg" hidden></div>
    </main>
  </div>

  <script>
    const form = document.getElementById('regForm');
    const msg = document.getElementById('msg');
    const submitBtn = form.querySelector('.btn-submit');

    // Para hindi mag-submit agad pag nag-Enter ang USB RFID reader
    form.elements.rfid_uid.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        form.elements.student_or_emp_no.focus();
      }
    });

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const payload = Object.fromEntries(new FormData(form).entries());

      submitBtn.disabled = true;
      try {
        const res = await fetch('api/register_user.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        const text = await res.text();
        let data;
        try {
          data = JSON.parse(text);
        } catch {
          data = { ok: false, message: 'Server error: ' + text.slice(0, 200) };
        }

        msg.hidden = false;
        msg.className = 'msg ' + (data.ok ? 'ok' : 'err');
        msg.textContent = data.message;

        if (data.ok) {
          form.reset();
          form.elements.rfid_uid.focus();
        }
      } catch {
        msg.hidden = false;
        msg.className = 'msg err';
        msg.textContent = 'Network error habang sine-save ang user.';
      } finally {
        submitBtn.disabled = false;
      }
    });
  </script>
</body>
</html>
