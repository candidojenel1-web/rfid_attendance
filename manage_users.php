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
  <title>Manage Users & RFID (Admin)</title>
  <style>
    body { font-family: system-ui, sans-serif; max-width: 1040px; margin: 40px auto; padding: 0 16px; color: #111; }
    nav { display: flex; gap: 14px; margin-bottom: 20px; flex-wrap: wrap; }
    .toolbar { display: flex; gap: 10px; align-items: center; margin-bottom: 16px; flex-wrap: wrap; }
    .toolbar input { flex: 1; min-width: 240px; padding: 10px; font-size: 0.95rem; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #ddd; padding: 10px; text-align: left; font-size: 0.9rem; }
    th { background: #f8fafc; }
    .badge { padding: 3px 8px; border-radius: 6px; font-size: 0.8rem; font-weight: 600; }
    .badge-active { background: #dcfce7; color: #166534; }
    .badge-inactive { background: #fee2e2; color: #991b1b; }
    .badge-custom { background: #e0f2fe; color: #075985; }
    button { padding: 7px 12px; cursor: pointer; font-weight: 600; }
    .btn-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
    .actions-cell { white-space: nowrap; display: flex; gap: 6px; }
    .msg { margin-bottom: 14px; padding: 10px 12px; border-radius: 8px; }
    .ok { background: #dcfce7; color: #166534; }
    .err { background: #fee2e2; color: #991b1b; }

    /* Modal */
    .modal-backdrop {
      position: fixed; inset: 0; background: rgba(0,0,0,0.45);
      display: flex; align-items: center; justify-content: center; padding: 16px;
    }
    .modal-backdrop[hidden] { display: none; }
    .modal {
      background: #fff; border-radius: 12px; padding: 20px; width: 100%; max-width: 480px;
      box-shadow: 0 20px 40px rgba(0,0,0,0.2);
    }
    .modal label { display: block; margin-top: 10px; font-weight: 600; font-size: 0.9rem; }
    .modal input, .modal select { width: 100%; padding: 9px; margin-top: 4px; box-sizing: border-box; }
    .inline-check { display: flex; align-items: center; gap: 8px; margin-top: 12px; font-weight: 600; }
    .inline-check input { width: auto; margin: 0; }
    .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 6px; }
    .modal-actions { display: flex; gap: 8px; justify-content: flex-end; margin-top: 16px; }
  </style>
</head>
<body>
  <nav>
    <a href="index.php">Tap Kiosk</a>
    <a href="register.php">Register</a>
    <a href="manage_users.php"><strong>Manage Users / RFID</strong></a>
    <a href="logs.php">Logs</a>
    <a href="logout.php">Logout</a>
  </nav>

  <h1>Manage Users & RFID</h1>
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
          <button type="submit">Save Changes</button>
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
