(() => {
  const body = document.getElementById('history-rows');
  const type = document.getElementById('history-type');
  const sort = document.getElementById('history-sort');
  const escapeHtml = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
  async function refresh() {
    try {
      const query = `type=${encodeURIComponent(type.value)}&sort=${encodeURIComponent(sort.value)}&limit=200`;
      const rows = await apiGet(`../api/history.php?${query}`);
      body.innerHTML = rows.map((r) => `<tr><td>${escapeHtml(localTime(r.ts_utc))}</td><td>${escapeHtml(r.kind)}</td><td>${escapeHtml(r.tag)}</td><td>${r.kind === 'prediction' ? `${(Number(r.value)*100).toFixed(1)}%` : Number(r.value).toFixed(2)}</td><td>${escapeHtml(r.detail)}</td></tr>`).join('');
    } catch (error) { showToast(error.message, true); }
  }
  type.addEventListener('change', refresh);
  sort.addEventListener('change', refresh);
  document.getElementById('export-csv').addEventListener('click', () => {
    window.location.href = `../api/history.php?format=csv&type=${encodeURIComponent(type.value)}&sort=${encodeURIComponent(sort.value)}&limit=500`;
  });
  refresh(); setInterval(refresh, 2000);
})();
