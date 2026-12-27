<?php
require_once __DIR__ . '/config/auth.php';
require_admin_page();
require_once __DIR__ . '/config/db.php';

$shifts = [];
$resShifts = $mysqli->query("SELECT id, name, start_time, end_time, grace_minutes FROM shifts ORDER BY start_time ASC");
if ($resShifts) {
    $shifts = $resShifts->fetch_all(MYSQLI_ASSOC);
}

$users = [];
$resUsers = $mysqli->query(
    "SELECT u.id, u.rfid_uid, u.student_or_emp_no, u.full_name, u.department,
            u.shift_id, u.custom_start_time, u.custom_end_time, u.custom_grace_minutes, u.status,
            COALESCE(s.name, 'Default') AS shift_name,
            COALESCE(s.start_time, '08:00:00') AS shift_start,
            COALESCE(s.end_time, '17:00:00') AS shift_end,
            COALESCE(s.grace_minutes, 15) AS shift_grace
     FROM users u
     LEFT JOIN shifts s ON s.id = u.shift_id
     ORDER BY u.id DESC"
);
if ($resUsers) {
    $users = $resUsers->fetch_all(MYSQLI_ASSOC);
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manage Users & RFID (Admin)</title>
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
      --info-bg: #e0f2fe;
      --info-fg: #075985;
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
      max-width: 1120px;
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

    .page-header {
      margin-bottom: 18px;
    }

    .page-title {
      margin: 0;
      font-size: clamp(1.45rem, 2.5vw, 1.85rem);
      font-weight: 800;
      letter-spacing: -0.025em;
    }

    .page-subtitle {
      margin: 4px 0 0;
      color: var(--text-muted);
      font-size: 0.95rem;
    }

    .toolbar {
      display: flex;
      gap: 12px;
      align-items: center;
      margin-bottom: 16px;
      flex-wrap: wrap;
    }

    .toolbar input {
      flex: 1 1 260px;
      padding: 11px 13px;
      font-size: 0.95rem;
      color: var(--text-primary);
      background: var(--surface);
      border: 1px solid var(--border-strong);
      border-radius: var(--radius-sm);
      outline: none;
      transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .toolbar input:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3.5px var(--ring);
    }

    #rowCount {
      font-size: 0.88rem;
      font-weight: 700;
      color: var(--text-muted);
      background: var(--surface-soft);
      border: 1px solid var(--border);
      padding: 8px 12px;
      border-radius: var(--radius-pill);
      font-variant-numeric: tabular-nums;
    }

    .table-wrap {
      overflow-x: auto;
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      background: var(--surface);
    }

    table {
      width: 100%;
      border-collapse: collapse;
      min-width: 820px;
    }

    th, td {
      padding: 11px 14px;
      text-align: left;
      border-bottom: 1px solid var(--border);
      font-size: 0.9rem;
      vertical-align: middle;
    }

    th {
      background: var(--surface-soft);
      color: var(--text-muted);
      font-size: 0.76rem;
      font-weight: 750;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      position: sticky;
      top: 0;
    }

    tbody tr:hover { background: var(--surface-soft); }
    tbody tr:last-child td { border-bottom: none; }

    code {
      font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
      font-size: 0.84rem;
      background: var(--surface-soft);
      border: 1px solid var(--border);
      padding: 2px 6px;
      border-radius: 6px;
    }

    .badge {
      display: inline-flex;
      align-items: center;
      padding: 3px 9px;
      border-radius: var(--radius-pill);
      font-size: 0.75rem;
      font-weight: 700;
      letter-spacing: 0.03em;
      text-transform: uppercase;
    }

    .badge-active { background: var(--success-bg); color: var(--success-fg); }
    .badge-inactive { background: var(--danger-bg); color: var(--danger-fg); }
    .badge-custom { background: var(--info-bg); color: var(--info-fg); margin-right: 4px; }

    .actions-cell {
      white-space: nowrap;
      display: flex;
      gap: 6px;
    }

    button {
      padding: 7px 12px;
      border-radius: var(--radius-sm);
      border: 1px solid var(--border-strong);
      background: var(--surface);
      color: var(--text-primary);
      cursor: pointer;
      font-size: 0.85rem;
      font-weight: 650;
      transition: background 0.15s ease, transform 0.12s ease, opacity 0.15s ease;
    }

    button:hover:not(:disabled) { transform: translateY(-1px); background: var(--surface-soft); }
    button:disabled { opacity: 0.6; cursor: not-allowed; }

    .btn-primary {
      background: var(--primary);
      border-color: transparent;
      color: #ffffff;
      box-shadow: 0 6px 16px -6px rgba(37, 99, 235, 0.7);
    }

    .btn-primary:hover:not(:disabled) { background: var(--primary-hover); }

    .btn-danger {
      background: var(--danger-bg);
      color: var(--danger-fg);
      border-color: var(--danger-bd);
    }

    .msg {
      margin-bottom: 14px;
      padding: 12px 14px;
      border-radius: var(--radius-sm);
      font-size: 0.92rem;
      font-weight: 600;
      border: 1px solid transparent;
    }

    .ok { background: var(--success-bg); color: var(--success-fg); border-color: var(--success-bd); }
    .err { background: var(--danger-bg); color: var(--danger-fg); border-color: var(--danger-bd); }

    .empty-row td {
      text-align: center;
      color: var(--text-muted);
      padding: 28px 16px;
    }

    /* Modal */
    .modal-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(2, 6, 23, 0.62);
      backdrop-filter: blur(4px);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 16px;
      z-index: 50;
    }

    .modal-backdrop[hidden] { display: none; }

    .modal {
      background: var(--surface);
      border-radius: var(--radius-lg);
      padding: 24px;
      width: 100%;
      max-width: 500px;
      box-shadow: var(--shadow-card);
      max-height: 92vh;
      overflow-y: auto;
    }

    .modal h2 {
      margin: 0 0 6px;
      font-size: 1.3rem;
      font-weight: 800;
      letter-spacing: -0.02em;
    }

    .modal label {
      display: block;
      margin-top: 12px;
      font-weight: 700;
      font-size: 0.86rem;
    }

    .modal input,
    .modal select {
      width: 100%;
      padding: 10px 12px;
      margin-top: 5px;
      border: 1px solid var(--border-strong);
      border-radius: var(--radius-sm);
      font-size: 0.93rem;
      outline: none;
    }

    .modal input:focus,
    .modal select:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3.5px var(--ring);
    }

    .inline-check {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-top: 14px;
      font-weight: 700;
      font-size: 0.88rem;
    }

    .inline-check input { width: auto; margin: 0; }

    .grid-3 {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 8px;
      margin-top: 6px;
    }

    .modal-actions {
      display: flex;
      gap: 8px;
      justify-content: flex-end;
      margin-top: 20px;
    }

    @media (max-width: 768px) {
      .panel { padding: 20px; border-radius: var(--radius-md); }
    }

    @media (max-width: 480px) {
      body { padding: 16px 12px 36px; }
      .grid-3 { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <div class="container">
    <nav class="nav">
      <a href="index.php">Tap Kiosk</a>
      <a href="register.php">Register</a>
      <a href="manage_users.php" class="is-active">Manage Users / RFID</a>
      <a href="logs.php">Logs</a>
      <a href="logout.php">Logout</a>
    </nav>

    <main class="panel">
      <div class="page-header">
        <h1 class="page-title">Manage Users & RFID</h1>
        <p class="page-subtitle">Maghanap, mag-edit ng RFID/schedule, o mag-delete ng user records</p>
      </div>

      <div id="pageMsg" class="msg" hidden></div>

      <div class="toolbar">
        <input
          type="text"
          id="searchInput"
          placeholder="Maghanap gamit ang RFID UID, ID No., o Pangalan..."
          autocomplete="off"
        >
        <span id="rowCount"></span>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>RFID UID</th>
              <th>ID No.</th>
              <th>Name</th>
              <th>Department</th>
              <th>Schedule / Oras</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody id="tableBody">
            <?php if (!$users): ?>
              <tr class="empty-row"><td colspan="7">Wala pang naka-register na user.</td></tr>
            <?php else: ?>
              <?php foreach ($users as $u): ?>
                <?php
                  $hasCustom = !empty($u['custom_start_time']) && !empty($u['custom_end_time']);
                  $schedLabel = $hasCustom
                    ? substr($u['custom_start_time'], 0, 5) . ' - ' . substr($u['custom_end_time'], 0, 5) . ' (Grace ' . (int)($u['custom_grace_minutes'] ?? 0) . 'm)'
                    : $u['shift_name'] . ' (' . substr($u['shift_start'], 0, 5) . ' - ' . substr($u['shift_end'], 0, 5) . ')';
                ?>
                <tr data-search="<?= htmlspecialchars(strtolower($u['rfid_uid'] . ' ' . $u['student_or_emp_no'] . ' ' . $u['full_name'] . ' ' . $u['department'])) ?>">
                  <td><code><?= htmlspecialchars($u['rfid_uid']) ?></code></td>
                  <td><?= htmlspecialchars($u['student_or_emp_no']) ?></td>
                  <td><?= htmlspecialchars($u['full_name']) ?></td>
                  <td><?= htmlspecialchars($u['department']) ?></td>
                  <td>
                    <?php if ($hasCustom): ?>
                      <span class="badge badge-custom">Custom</span>
                    <?php endif; ?>
                    <?= htmlspecialchars($schedLabel) ?>
                  </td>
                  <td>
                    <span class="badge <?= $u['status'] === 'active' ? 'badge-active' : 'badge-inactive' ?>">
                      <?= htmlspecialchars($u['status']) ?>
                    </span>
                  </td>
                  <td class="actions-cell">
                    <button
                      type="button"
                      class="edit-btn"
                      data-user='<?= htmlspecialchars(json_encode($u, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>'
                    >Edit</button>
                    <button
                      type="button"
                      class="btn-danger delete-btn"
                      data-id="<?= (int)$u['id'] ?>"
                      data-name="<?= htmlspecialchars($u['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                      data-uid="<?= htmlspecialchars($u['rfid_uid'], ENT_QUOTES, 'UTF-8') ?>"
                    >Delete</button>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>

  <!-- Edit Modal (Admin Only) -->
  <div id="editModal" class="modal-backdrop" hidden>
    <div class="modal">
      <h2>Edit RFID & Schedule</h2>
      <form id="editForm">
        <input type="hidden" name="id" id="edit_id">

        <label for="edit_rfid_uid">RFID UID (puwedeng i-tap ang bagong card)</label>
        <input id="edit_rfid_uid" type="text" name="rfid_uid" required autocomplete="off">

        <label for="edit_code">Student / Employee No.</label>
        <input id="edit_code" type="text" name="student_or_emp_no" required>

        <label for="edit_name">Full Name</label>
        <input id="edit_name" type="text" name="full_name" required>

        <label for="edit_dept">Department</label>
        <input id="edit_dept" type="text" name="department" required>

        <label for="edit_shift_id">Base Shift</label>
        <select id="edit_shift_id" name="shift_id" required>
          <?php foreach ($shifts as $s): ?>
            <option value="<?= (int)$s['id'] ?>">
              <?= htmlspecialchars($s['name']) ?> (<?= substr($s['start_time'], 0, 5) ?> - <?= substr($s['end_time'], 0, 5) ?>)
            </option>
          <?php endforeach; ?>
        </select>

        <label class="inline-check">
          <input type="checkbox" id="edit_use_custom" name="use_custom" value="1">
          Custom Oras (override base shift)
        </label>

        <div id="editCustomBox" class="grid-3" hidden>
          <div>
            <label for="edit_start">Start</label>
            <input id="edit_start" type="time" name="custom_start_time">
          </div>
          <div>
            <label for="edit_end">End</label>
            <input id="edit_end" type="time" name="custom_end_time">
          </div>
          <div>
            <label for="edit_grace">Grace (m)</label>
            <input id="edit_grace" type="number" name="custom_grace_minutes" min="0" value="15">
          </div>
        </div>

        <label for="edit_status">Status</label>
        <select id="edit_status" name="status">
          <option value="active">active</option>
          <option value="inactive">inactive</option>
        </select>

        <div class="modal-actions">
          <button type="button" id="cancelBtn">Cancel</button>
          <button type="submit" class="btn-primary">Save Changes</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    const searchInput = document.getElementById('searchInput');
    const rowCount = document.getElementById('rowCount');
    const rows = Array.from(document.querySelectorAll('#tableBody tr[data-search]'));
    const modal = document.getElementById('editModal');
    const form = document.getElementById('editForm');
    const useCustom = document.getElementById('edit_use_custom');
    const customBox = document.getElementById('editCustomBox');
    const pageMsg = document.getElementById('pageMsg');

    async function postJson(url, payload) {
      const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const text = await res.text();
      try {
        return JSON.parse(text);
      } catch {
        return { ok: false, message: 'Server error: ' + text.slice(0, 200) };
      }
    }

    function updateFilter() {
      const q = searchInput.value.trim().toLowerCase();
      let visible = 0;
      rows.forEach((tr) => {
        const match = tr.dataset.search.includes(q);
        tr.hidden = !match;
        if (match) visible++;
      });
      rowCount.textContent = `${visible} / ${rows.length} users`;
    }

    searchInput.addEventListener('input', updateFilter);
    updateFilter();

    function syncCustomBox() {
      customBox.hidden = !useCustom.checked;
    }
    useCustom.addEventListener('change', syncCustomBox);

    // Pigilan ang accidental Enter submit habang nagta-tap ng bagong RFID card sa modal
    document.getElementById('edit_rfid_uid').addEventListener('keydown', (e) => {
      if (e.key === 'Enter') e.preventDefault();
    });

    document.querySelectorAll('.edit-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const u = JSON.parse(btn.dataset.user);
        document.getElementById('edit_id').value = u.id;
        document.getElementById('edit_rfid_uid').value = u.rfid_uid;
        document.getElementById('edit_code').value = u.student_or_emp_no;
        document.getElementById('edit_name').value = u.full_name;
        document.getElementById('edit_dept').value = u.department;
        document.getElementById('edit_shift_id').value = u.shift_id;
        document.getElementById('edit_status').value = u.status;

        const hasCustom = Boolean(u.custom_start_time && u.custom_end_time);
        useCustom.checked = hasCustom;
        document.getElementById('edit_start').value = hasCustom ? u.custom_start_time.slice(0, 5) : '';
        document.getElementById('edit_end').value = hasCustom ? u.custom_end_time.slice(0, 5) : '';
        document.getElementById('edit_grace').value = u.custom_grace_minutes ?? 15;
        syncCustomBox();

        modal.hidden = false;
        document.getElementById('edit_rfid_uid').focus();
      });
    });

    document.querySelectorAll('.delete-btn').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const id = Number(btn.dataset.id);
        const name = btn.dataset.name;
        const uid = btn.dataset.uid;

        const okConfirm = confirm(
          `Burahin si ${name} (RFID: ${uid})?\nKasamang mabubura ang attendance logs niya.`
        );
        if (!okConfirm) return;

        btn.disabled = true;
        try {
          const data = await postJson('api/delete_user.php', { id });
          pageMsg.hidden = false;
          pageMsg.className = 'msg ' + (data.ok ? 'ok' : 'err');
          pageMsg.textContent = data.message;

          if (data.ok) {
            const tr = btn.closest('tr');
            if (tr) {
              const idx = rows.indexOf(tr);
              if (idx !== -1) rows.splice(idx, 1);
              tr.remove();
            }
            updateFilter();
          } else {
            btn.disabled = false;
          }
        } catch {
          pageMsg.hidden = false;
          pageMsg.className = 'msg err';
          pageMsg.textContent = 'Network error habang binubura ang user.';
          btn.disabled = false;
        }
      });
    });

    document.getElementById('cancelBtn').addEventListener('click', () => {
      modal.hidden = true;
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !modal.hidden) {
        modal.hidden = true;
      }
    });

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const payload = Object.fromEntries(new FormData(form).entries());
      payload.use_custom = useCustom.checked;

      if (payload.use_custom && (!payload.custom_start_time || !payload.custom_end_time)) {
        pageMsg.hidden = false;
        pageMsg.className = 'msg err';
        pageMsg.textContent = 'Ilagay ang Custom Start at End Time.';
        return;
      }

      const submitBtn = form.querySelector('button[type="submit"]');
      submitBtn.disabled = true;

      try {
        const data = await postJson('api/update_user.php', payload);
        pageMsg.hidden = false;
        pageMsg.className = 'msg ' + (data.ok ? 'ok' : 'err');
        pageMsg.textContent = data.message;

        if (data.ok) {
          modal.hidden = true;
          setTimeout(() => location.reload(), 500);
        } else {
          submitBtn.disabled = false;
        }
      } catch {
        pageMsg.hidden = false;
        pageMsg.className = 'msg err';
        pageMsg.textContent = 'Network error habang sine-save ang changes.';
        submitBtn.disabled = false;
      }
    });
  </script>
</body>
</html>
