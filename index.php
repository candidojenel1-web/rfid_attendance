<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>RFID Attendance Kiosk</title>
  <style>
    :root {
      --bg-1: #0f172a;
      --bg-2: #1e293b;
      --card: rgba(255, 255, 255, 0.97);
      --text: #0f172a;
      --muted: #64748b;
      --accent: #2563eb;
      --accent-soft: rgba(37, 99, 235, 0.14);
      --border: #e2e8f0;
    }

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      min-height: 100vh;
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
      color: var(--text);
      background:
        radial-gradient(circle at top right, #1d4ed8 0%, transparent 42%),
        radial-gradient(circle at bottom left, #0ea5e9 0%, transparent 38%),
        linear-gradient(135deg, var(--bg-1), var(--bg-2));
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 24px 16px;
    }

    nav {
      display: flex;
      justify-content: center;
      gap: 10px;
      flex-wrap: wrap;
      margin-bottom: 20px;
    }

    nav a {
      text-decoration: none;
      color: #e2e8f0;
      background: rgba(255, 255, 255, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.18);
      padding: 8px 16px;
      border-radius: 999px;
      font-size: 0.9rem;
      font-weight: 600;
      backdrop-filter: blur(8px);
      transition: background 0.2s ease, transform 0.15s ease;
    }

    nav a:hover {
      background: rgba(255, 255, 255, 0.22);
      transform: translateY(-1px);
    }

    .kiosk-card {
      width: 100%;
      max-width: 540px;
      background: var(--card);
      border-radius: 24px;
      padding: 36px 32px;
      text-align: center;
      box-shadow:
        0 25px 50px -12px rgba(0, 0, 0, 0.45),
        0 0 0 1px rgba(255, 255, 255, 0.35);
    }

    .badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: var(--accent-soft);
      color: var(--accent);
      font-size: 0.8rem;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      padding: 6px 14px;
      border-radius: 999px;
      margin-bottom: 14px;
    }

    .badge-dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: #22c55e;
      box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.22);
      animation: pulse 1.8s infinite;
    }

    #clock {
      margin: 4px 0 8px;
      font-size: clamp(2.8rem, 8vw, 4rem);
      font-weight: 800;
      letter-spacing: 0.04em;
      font-variant-numeric: tabular-nums;
      color: var(--text);
      line-height: 1.1;
    }

    .subtitle {
      margin: 0 0 26px;
      color: var(--muted);
      font-size: 0.98rem;
    }

    #tapForm {
      position: relative;
    }

    #rfidInput {
      width: 100%;
      font-size: 1.25rem;
      font-weight: 600;
      letter-spacing: 0.06em;
      text-align: center;
      padding: 16px 20px;
      border-radius: 14px;
      border: 2px solid var(--border);
      background: #f8fafc;
      color: var(--text);
      outline: none;
      transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    }

    #rfidInput::placeholder {
      font-weight: 500;
      letter-spacing: normal;
      color: #94a3b8;
    }

    #rfidInput:focus {
      border-color: var(--accent);
      background: #ffffff;
      box-shadow: 0 0 0 4px var(--accent-soft);
    }

    .banner {
      margin-top: 22px;
      padding: 18px 20px;
      border-radius: 14px;
      font-size: 1.08rem;
      font-weight: 600;
      line-height: 1.45;
      border: 1px solid transparent;
      animation: popIn 0.22s ease;
    }

    .ok {
      background: #dcfce7;
      color: #166534;
      border-color: #86efac;
    }

    .err {
      background: #fee2e2;
      color: #991b1b;
      border-color: #fca5a5;
    }

    .cool {
      background: #fef9c3;
      color: #854d0e;
      border-color: #fde047;
    }

    @keyframes pulse {
      0%, 100% { opacity: 1; transform: scale(1); }
      50% { opacity: 0.55; transform: scale(0.9); }
    }

    @keyframes popIn {
      from { opacity: 0; transform: translateY(6px) scale(0.98); }
      to { opacity: 1; transform: translateY(0) scale(1); }
    }

    @media (max-width: 480px) {
      .kiosk-card {
        padding: 28px 20px;
        border-radius: 20px;
      }

      #rfidInput {
        font-size: 1.1rem;
        padding: 14px 16px;
      }
    }
  </style>
</head>
<body>
  <nav>
    <a href="index.php">Tap Kiosk</a>
  </nav>

  <main class="kiosk-card">
    <div class="badge">
      <span class="badge-dot"></span>
      Ready to Scan
    </div>
    <h1 id="clock">--:--:--</h1>
    <p class="subtitle">I-tap ang iyong RFID card para mag-Time In o Time Out</p>

    <form id="tapForm">
      <input id="rfidInput" type="text" autocomplete="off" autofocus placeholder="I-tap ang RFID card dito...">
    </form>

    <div id="statusBanner" class="banner" hidden></div>
  </main>

  <script src="assets/app.js"></script>
</body>
</html>
