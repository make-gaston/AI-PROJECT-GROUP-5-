(() => {
  const clock = document.getElementById('clock');
  const connection = document.getElementById('connection');
  const toast = document.getElementById('toast');
  const setClock = () => { if (clock) clock.textContent = new Date().toLocaleString(); };
  setClock(); setInterval(setClock, 1000);
  window.showToast = (message, error = false) => {
    if (!toast) return;
    toast.textContent = message;
    toast.classList.toggle('error', error);
    toast.classList.add('show');
    setTimeout(() => toast.classList.remove('show'), 3200);
  };
  window.apiGet = async (url) => {
    const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    if (connection) {
      connection.classList.toggle('online', response.ok);
      connection.classList.toggle('offline', !response.ok);
      connection.querySelector('span').textContent = response.ok ? 'Connected' : 'Offline';
    }
    if (!response.ok) throw new Error(`Request failed (${response.status})`);
    return response.json();
  };
  window.apiPost = async (url, body) => {
    const response = await fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.MOTOR_CSRF }, body: JSON.stringify(body) });
    const result = await response.json();
    if (!response.ok) throw new Error(result.error || `Request failed (${response.status})`);
    return result;
  };
  window.localTime = (utc) => utc ? new Date(`${utc.replace(' ', 'T')}Z`).toLocaleString() : '—';
})();
