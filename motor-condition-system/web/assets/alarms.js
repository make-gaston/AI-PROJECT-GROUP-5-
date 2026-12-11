(() => {
  const body = document.getElementById('alarm-rows');
  let previousActive = new Set();
  let initialized = false;
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
  async function refresh() {
    try {
      const rows = await apiGet('../api/alarms.php');
      const active = rows.filter((a) => !a.acknowledged_at);
      if (initialized && active.some((a) => !previousActive.has(String(a.id)))) {
        showToast('New active alarm');
        try { const audio = new AudioContext(); const oscillator = audio.createOscillator(); oscillator.frequency.value = 740; oscillator.connect(audio.destination); oscillator.start(); oscillator.stop(audio.currentTime + 0.12); oscillator.onended = () => audio.close(); } catch (_) { /* Browser audio may require a user gesture. */ }
      }
      previousActive = new Set(active.map((a) => String(a.id)));
      initialized = true;
      body.innerHTML = rows.map((a) => `<tr><td>${esc(localTime(a.ts_utc))}</td><td>${esc(a.severity)}</td><td>${esc(a.message)}</td><td>${a.acknowledged_at ? `Acknowledged by ${esc(a.acknowledged_by || 'user')}` : 'Active'}</td><td>${a.acknowledged_at ? '' : `<button class="button button-muted" data-ack="${Number(a.id)}">Acknowledge</button>`}</td></tr>`).join('');
      body.querySelectorAll('[data-ack]').forEach((button) => button.addEventListener('click', async () => {
        try { await apiPost('../api/acknowledge.php', { id: Number(button.dataset.ack) }); showToast('Alarm acknowledged'); refresh(); }
        catch (error) { showToast(error.message, true); }
      }));
    } catch (error) { showToast(error.message, true); }
  }
  refresh(); setInterval(refresh, 2000);
})();
