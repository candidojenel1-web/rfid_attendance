<?php
require_once __DIR__ . '/config/auth.php';
require_admin_page();
require_once __DIR__ . '/config/db.php';

$dateFilter = $_GET['date'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter)) {
    $dateFilter = date('Y-m-d');
}
$deptFilter = trim($_GET['department'] ?? '');

$sql = "SELECT l.log_date, u.student_or_emp_no, u.full_name, u.department,
               u.custom_start_time, u.custom_end_time,
               COALESCE(s.name, 'Default') AS shift_name,
               l.time_in, l.time_out, l.late_status
        FROM attendance_logs l
        JOIN users u ON u.id = l.user_id
        LEFT JOIN shifts s ON s.id = u.shift_id
        WHERE l.log_date = ?";
$params = [$dateFilter];
$types = 's';

if ($deptFilter !== '') {
    $sql .= " AND u.department LIKE ?";
    $params[] = "%{$deptFilter}%";
    $types .= 's';
}
$sql .= " ORDER BY l.time_in ASC";

$stmt = $mysqli->prepare($sql);
if (!$stmt) {
    error_log('logs prepare failed: ' . $mysqli->error);
    http_response_code(500);
    die('Database query failed.');
}
$stmt->bind_param($types, ...$params);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

foreach ($rows as &$r) {
    $hasCustom = !empty($r['custom_start_time']) && !empty($r['custom_end_time']);
    $r['shift_display'] = $hasCustom
        ? 'Custom (' . substr($r['custom_start_time'], 0, 5) . '-' . substr($r['custom_end_time'], 0, 5) . ')'
        : $r['shift_name'];
}
unset($r);

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendance_' . $dateFilter . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");

    $csvSafe = static function ($val): string {
        $s = (string)($val ?? '');
        if ($s !== '' && preg_match('/^[=+\-@\t\r]/', $s)) {
            return "'" . $s;
        }
        return $s;
    };

    fputcsv($out, ['Date', 'ID No.', 'Full Name', 'Department', 'Shift', 'Time In', 'Time Out', 'Status']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $csvSafe($r['log_date']),
            $csvSafe($r['student_or_emp_no']),
            $csvSafe($r['full_name']),
            $csvSafe($r['department']),
            $csvSafe($r['shift_display']),
            $csvSafe($r['time_in']),
            $csvSafe($r['time_out']),
            $csvSafe($r['late_status']),
        ]);
    }
    fclose($out);
    exit;
}

$totalCount   = count($rows);
$onTimeCount  = 0;
$lateCount    = 0;
$openOutCount = 0;

foreach ($rows as $r) {
    if ($r['late_status'] === 'late') {
        $lateCount++;
    } else {
        $onTimeCount++;
    }
    if (empty($r['time_out'])) {
        $openOutCount++;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Attendance Logs</title>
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
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 20px;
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

    .stats {
      display: grid;
      grid-template-columns: repeat(4, minmax(130px, 1fr));
      gap: 12px;
      margin-bottom: 20px;
    }

    .stat {
      background: var(--surface-soft);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 14px 16px;
    }

    .stat__label {
      font-size: 0.75rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: var(--text-muted);
    }

    .stat__value {
      margin-top: 4px;
      font-size: 1.6rem;
      font-weight: 800;
      font-variant-numeric: tabular-nums;
    }

    .toolbar {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
      margin-bottom: 18px;
    }

    input[type="date"],
    input[type="text"] {
      padding: 11px 13px;
      font-size: 0.95rem;
      color: var(--text-primary);
      background: var(--surface);
      border: 1px solid var(--border-strong);
      border-radius: var(--radius-sm);
      outline: none;
      transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .toolbar input {
      width: auto;
      flex: 1 1 200px;
    }

    input:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3.5px var(--ring);
    }

    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 10px 16px;
      border-radius: var(--radius-sm);
      border: 1px solid transparent;
      font-size: 0.92rem;
      font-weight: 650;
      text-decoration: none;
      cursor: pointer;
      white-space: nowrap;
      transition: background 0.15s ease, transform 0.12s ease;
    }

    .btn:hover { transform: translateY(-1px); }

    .btn--primary {
      background: var(--primary);
      color: #ffffff;
      box-shadow: 0 6px 16px -6px rgba(37, 99, 235, 0.7);
    }

    .btn--primary:hover { background: var(--primary-hover); }

    .btn--success {
      background: var(--success-bg);
      color: var(--success-fg);
      border-color: var(--success-bd);
      margin-left: auto;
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
      min-width: 760px;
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

    .badge--on_time { background: var(--success-bg); color: var(--success-fg); }
    .badge--late { background: var(--danger-bg); color: var(--danger-fg); }
    .badge--info { background: var(--info-bg); color: var(--info-fg); text-transform: none; }

    .empty-cell {
      text-align: center;
      color: var(--text-muted);
      padding: 28px 16px;
    }

    @media (max-width: 768px) {
      .stats { grid-template-columns: repeat(2, 1fr); }
      .panel { padding: 20px; border-radius: var(--radius-md); }
    }

    @media (max-width: 480px) {
      body { padding: 16px 12px 36px; }
      .btn--success { margin-left: 0; }
    }
  </style>
</head>
<body>
  <div class="container">
    <nav class="nav">
      <a href="index.php">Tap Kiosk</a>
      <a href="register.php">Register</a>
      <a href="manage_users.php">Manage Users / RFID</a>
      <a href="logs.php" class="is-active">Logs</a>
      <a href="logout.php">Logout</a>
    </nav>

    <main class="panel">
      <div class="page-header">
        <div>
          <h1 class="page-title">Attendance Logs</h1>
          <p class="page-subtitle">Daily time-in, time-out, shift, at late status records</p>
        </div>
      </div>

      <section class="stats">
        <div class="stat">
          <div class="stat__label">Total Logs</div>
          <div class="stat__value"><?= $totalCount ?></div>
        </div>
        <div class="stat">
          <div class="stat__label">On Time</div>
          <div class="stat__value"><?= $onTimeCount ?></div>
        </div>
        <div class="stat">
          <div class="stat__label">Late</div>
          <div class="stat__value"><?= $lateCount ?></div>
        </div>
        <div class="stat">
          <div class="stat__label">No Time Out</div>
          <div class="stat__value"><?= $openOutCount ?></div>
        </div>
      </section>

      <form class="toolbar" method="get">
        <input type="date" name="date" value="<?= htmlspecialchars($dateFilter) ?>">
        <input type="text" name="department" placeholder="Department" value="<?= htmlspecialchars($deptFilter) ?>">
        <button type="submit" class="btn btn--primary">Filter</button>
        <a
          class="btn btn--success"
          href="?date=<?= urlencode($dateFilter) ?>&department=<?= urlencode($deptFilter) ?>&export=csv"
        >Export CSV</a>
      </form>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Date</th><th>ID No.</th><th>Name</th><th>Department</th>
              <th>Shift</th><th>Time In</th><th>Time Out</th><th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$rows): ?>
              <tr><td class="empty-cell" colspan="8">Walang attendance logs para sa filter na ito.</td></tr>
            <?php else: ?>
              <?php foreach ($rows as $r): ?>
                <?php $status = $r['late_status'] === 'late' ? 'late' : 'on_time'; ?>
                <tr>
                  <td><?= htmlspecialchars($r['log_date']) ?></td>
                  <td><?= htmlspecialchars($r['student_or_emp_no']) ?></td>
                  <td><?= htmlspecialchars($r['full_name']) ?></td>
                  <td><?= htmlspecialchars($r['department']) ?></td>
                  <td><span class="badge badge--info"><?= htmlspecialchars($r['shift_display']) ?></span></td>
                  <td><?= htmlspecialchars($r['time_in'] ?? '-') ?></td>
                  <td><?= htmlspecialchars($r['time_out'] ?? '-') ?></td>
                  <td><span class="badge badge--<?= $status ?>"><?= htmlspecialchars($status) ?></span></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>
</body>
</html>
