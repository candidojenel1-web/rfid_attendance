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
  <title>Register RFID User</title>
  <style>
    body { font-family: system-ui, sans-serif; max-width: 520px; margin: 40px auto; padding: 0 16px; }
    label { display: block; margin-top: 12px; font-weight: 600; }
    input, select, button { width: 100%; padding: 10px; margin-top: 6px; box-sizing: border-box; }
    button { cursor: pointer; margin-top: 16px; font-weight: 600; }
    .msg { margin-top: 14px; padding: 12px; border-radius: 8px; }
    .ok { background: #dcfce7; color: #166534; }
    .err { background: #fee2e2; color: #991b1b; }
    nav { display: flex; gap: 12px; margin-bottom: 18px; }
  </style>
</head>
<body>
  <nav>
    <a href="index.php">Tap Kiosk</a>
    <a href="register.php">Register</a>
    
    <a href="logs.php">Logs</a>
    <a href="logout.php">Logout</a>
  </nav>

  <h1>Register RFID Card</h1>
  <form id="regForm">
    <label for="rfid_uid">RFID UID (i-tap ang card)</label>
    <input id="rfid_uid" type="text" name="rfid_uid" required autocomplete="off" autofocus>

    <label for="student_or_emp_no">Employee No.</label>
    <input id="student_or_emp_no" type="text" name="student_or_emp_no" required>

    <label for="full_name">Full Name</label>
    <input id="full_name" type="text" name="full_name" required>

    <label for="department">Department / Section</label>
    <input id="department" type="text" name="department" required>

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

    <button type="submit">Save User</button>
  </form>
  <div id="msg" class="msg" hidden></div>

  <script>
    const form = document.getElementById('regForm');
    const msg = document.getElementById('msg');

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

      const res = await fetch('api/register_user.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const data = await res.json();

      msg.hidden = false;
      msg.className = 'msg ' + (data.ok ? 'ok' : 'err');
      msg.textContent = data.message;

      if (data.ok) {
        form.reset();
        form.elements.rfid_uid.focus();
      }
    });
  </script>
</body>
</html>
