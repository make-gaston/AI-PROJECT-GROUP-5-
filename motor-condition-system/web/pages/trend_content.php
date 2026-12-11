<section class="panel p-5">
  <div class="flex flex-wrap items-end justify-between gap-4"><div><p class="eyebrow">HISTORICAL MEASUREMENTS</p><h2 class="text-lg font-semibold mt-1">Temperature & vibration</h2></div>
    <label class="muted text-sm">Time range<select id="range" class="field mt-1"><option value="15m">Last 15 minutes</option><option value="1h">Last hour</option><option value="24h">Last 24 hours</option></select></label>
  </div>
  <div class="chart-wrap mt-5"><canvas id="trend-chart" aria-label="Temperature and vibration trend chart"></canvas></div>
  <div id="trend-stats" class="grid gap-3 md:grid-cols-2 mt-4"></div>
</section>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
