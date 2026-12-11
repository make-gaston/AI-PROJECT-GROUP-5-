(() => {
  const canvas = document.getElementById('trend-chart');
  if (!canvas || typeof Chart === 'undefined') return;
  const chart = new Chart(canvas, { type: 'line', data: { datasets: [
    { label: 'Temperature (°C)', data: [], borderColor: '#5eead4', yAxisID: 'y', pointRadius: 0, tension: .2 },
    { label: 'Vibration triggers', data: [], borderColor: '#fbbf24', yAxisID: 'y1', pointRadius: 0, tension: .2 }
  ]}, options: { responsive: true, maintainAspectRatio: false, parsing: false, scales: {
    x: { type: 'linear', ticks: { callback: (v) => new Date(v).toLocaleTimeString() }, grid: { color: '#26374c' } },
    y: { title: { display: true, text: '°C' }, grid: { color: '#26374c' } },
    y1: { position: 'right', title: { display: true, text: 'Count' }, grid: { drawOnChartArea: false } }
  }}});
  async function refresh() {
    try {
      const data = await apiGet(`../api/trend.php?range=${encodeURIComponent(document.getElementById('range').value)}`);
      chart.data.datasets[0].data = data.temperature.map((p) => ({ x: new Date(`${p.ts_utc.replace(' ', 'T')}Z`).getTime(), y: p.value }));
      chart.data.datasets[1].data = data.vibration.map((p) => ({ x: new Date(`${p.ts_utc.replace(' ', 'T')}Z`).getTime(), y: p.value }));
      chart.update();
      document.getElementById('trend-stats').innerHTML = ['temperature', 'vibration'].map((key) => {
        const s = data.stats[key];
        return `<div class="panel p-4"><p class="eyebrow">${key.toUpperCase()} MIN / MAX / AVG</p><p class="mt-2">${s ? `${Number(s.min).toFixed(2)} / ${Number(s.max).toFixed(2)} / ${Number(s.avg).toFixed(2)}` : 'No good-quality samples'}</p></div>`;
      }).join('');
    } catch (error) { showToast(error.message, true); }
  }
  document.getElementById('range').addEventListener('change', refresh);
  refresh(); setInterval(refresh, 2000);
})();
