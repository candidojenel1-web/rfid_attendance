const input = document.getElementById('rfidInput');
const form = document.getElementById('tapForm');
const banner = document.getElementById('statusBanner');
const clock = document.getElementById('clock');

setInterval(() => {
  clock.textContent = new Date().toLocaleTimeString('en-PH', { hour12: true });
}, 1000);

// Panatilihing naka-focus ang scanner input
document.addEventListener('click', () => input.focus());

let busy = false;
form.addEventListener('submit', async (e) => {
  e.preventDefault();
  if (busy) return;

  const uid = input.value.trim();
  input.value = '';
  if (!uid) return;

  busy = true;
  try {
    const res = await fetch('api/tap.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ rfid_uid: uid })
    });
    const data = await res.json();

    banner.hidden = false;
    banner.className = 'banner ' + (data.ok ? 'ok' : (data.type === 'cooldown' ? 'cool' : 'err'));
    const name = data.user ? `${data.user.full_name} (${data.user.department}) — ` : '';
    banner.textContent = name + data.message;
  } catch {
    banner.hidden = false;
    banner.className = 'banner err';
    banner.textContent = 'Network/server error sa pag-record ng tap.';
  } finally {
    busy = false;
    input.focus();
  }
});
