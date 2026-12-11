<section class="dashboard-overview" aria-label="Live motor condition overview">
  <div class="dashboard-heading">
    <div>
      <p class="eyebrow">LIVE ASSET MONITORING</p>
      <h2 class="dashboard-title">Motor condition</h2>
      <p class="muted dashboard-subtitle">ESP32-01 <span class="separator">/</span> Motor test bench <span class="separator">/</span> USB serial</p>
    </div>
    <div class="live-pill"><span class="live-pulse"></span><span id="live-status-label">WAITING FOR DATA</span><span class="live-divider"></span><span id="last-refresh">Waiting for data</span></div>
  </div>

  <div id="dashboard-connection-note" class="dashboard-connection-note" role="status" hidden>
    Live data is temporarily unavailable. The displayed values may be out of date.
  </div>

  <div id="prediction-alarm-banner" class="prediction-alarm-banner" role="alert" aria-live="assertive" aria-atomic="true" hidden>
    <span class="prediction-alarm-icon" aria-hidden="true">!</span>
    <div class="prediction-alarm-copy">
      <p class="eyebrow">PREDICTED CONDITION ALARM</p>
      <strong id="prediction-alarm-message"></strong>
    </div>
    <span id="prediction-alarm-severity" class="prediction-alarm-severity">WARNING</span>
    <button id="dismiss-prediction-alarm" class="prediction-alarm-dismiss" type="button" aria-label="Dismiss alert">×</button>
  </div>

  <div class="dashboard-layout">
    <div class="dashboard-main">
      <div class="dashboard-hero-grid">
        <article class="panel process-card">
          <header class="card-heading">
            <div><p class="eyebrow">ASSET OVERVIEW</p><h3>Motor assembly</h3></div>
            <span id="condition-chip" class="chip uncertain">UNCERTAIN</span>
          </header>
          <div id="motor-stage" class="motor-stage uncertain">
            <div class="motor-grid"></div>
            <div class="motor-orbit orbit-one"></div>
            <div class="motor-orbit orbit-two"></div>
            <img id="motor-animation" class="motor-illustration" src="../assets/motor-frames/frame-00.jpg" alt="">
            <div class="motor-caption"><span class="signal-dot"></span><span>CONDITION STATUS</span><strong id="stage-state">AWAITING SIGNAL</strong></div>
          </div>
          <footer class="process-footer">
            <span><span id="process-temp-dot" class="quality-dot quality-dot-stale"></span> Temperature <strong id="process-temperature">--.- °C</strong></span>
            <span><span id="process-vib-dot" class="quality-dot quality-dot-stale"></span> Vibration <strong id="process-vibration">-- / window</strong></span>
            <span class="process-readonly">INDICATOR ONLY</span>
          </footer>
        </article>

        <article id="faceplate" class="panel prediction-card uncertain">
          <div class="prediction-card-top"><p class="eyebrow">PREDICTED CONDITION</p><span id="model-indicator-badge" class="model-badge inactive"><span class="model-badge-dot"></span><span id="model-indicator-text">MODEL NOT TRAINED</span></span></div>
          <div class="prediction-main">
            <div>
              <p id="prediction" class="prediction-label">UNCERTAIN</p>
              <p id="prediction-detail" class="prediction-detail">Waiting for a recent model output</p>
            </div>
            <div class="confidence-gauge" role="img" aria-label="Prediction confidence">
              <svg viewBox="0 0 120 120" aria-hidden="true">
                <circle class="gauge-track" cx="60" cy="60" r="48"></circle>
                <circle id="confidence-ring" class="gauge-value" cx="60" cy="60" r="48"></circle>
              </svg>
              <div class="gauge-copy"><strong id="confidence">--</strong><span>CONFIDENCE</span></div>
            </div>
          </div>
          <div class="confidence-track"><span id="confidence-bar"></span></div>
          <div class="prediction-meta">
            <div><span class="eyebrow">MODEL VERSION</span><strong id="model-version">—</strong></div>
            <div><span class="eyebrow">LAST INFERENCE</span><strong id="prediction-time">Waiting…</strong></div>
          </div>
          <p class="prediction-disclaimer">Classroom-grade indicator. Not a certified fault detector.</p>
        </article>
      </div>

      <section class="metric-grid" aria-label="Live sensor values">
        <article id="temperature-card" class="panel metric-card">
          <div class="metric-top"><span class="metric-icon temperature-icon">°</span><span id="temp-quality" class="quality-badge stale">STALE</span></div>
          <p class="eyebrow">WINDING TEMPERATURE</p>
          <div class="metric-reading"><strong id="temperature">--.-</strong><span>°C</span></div>
          <div class="metric-bottom"><span>DS18B20 <span class="separator">·</span> MOT01.TEMP</span><span id="temp-updated">No sample</span></div>
          <div id="temp-sparkline" class="metric-sparkline" aria-label="Recent temperature trend"></div>
        </article>
        <article class="panel metric-card">
          <div class="metric-top"><span class="metric-icon vibration-icon"><span></span><span></span><span></span></span><span id="vib-quality" class="quality-badge stale">STALE</span></div>
          <p class="eyebrow">VIBRATION TRIGGERS</p>
          <div class="metric-reading"><strong id="vibration">--</strong><span>count / window</span></div>
          <div class="metric-bottom"><span>SW-420 <span class="separator">·</span> MOT01.VIB</span><span id="vib-updated">No sample</span></div>
          <div id="vib-sparkline" class="metric-sparkline" aria-label="Recent vibration trend"></div>
        </article>
        <article class="panel metric-card signal-card">
          <div class="metric-top"><span class="metric-icon signal-icon"><i></i><i></i><i></i><i></i></span><span id="signal-quality" class="quality-badge stale">STALE</span></div>
          <p class="eyebrow">DATA LINK</p>
          <div class="metric-reading"><strong id="signal-status">WAITING</strong></div>
          <div class="metric-bottom"><span>Newest sensor window</span><span id="signal-age">No data</span></div>
          <div class="signal-track"><span id="signal-bar"></span></div>
        </article>
      </section>
    </div>

    <aside class="dashboard-rail" aria-label="Equipment and quick information">
      <article class="panel rail-card">
        <header class="rail-heading"><div><p class="eyebrow">INSTRUMENTATION</p><h3>Live tag values</h3></div><span class="rail-live">LIVE</span></header>
        <div class="tag-register">
          <div class="tag-row"><span class="tag-kind"><i class="tag-marker temp-marker"></i><span><strong>MOT01.TEMP</strong><small>Temperature · °C</small></span></span><span class="tag-value-wrap"><strong id="rail-temp-value">--.-</strong><small id="rail-temp-quality">STALE</small></span><small id="temp-stats" class="tag-stat">15m range unavailable</small></div>
          <div class="tag-row"><span class="tag-kind"><i class="tag-marker vib-marker"></i><span><strong>MOT01.VIB</strong><small>Trigger count / window</small></span></span><span class="tag-value-wrap"><strong id="rail-vib-value">--</strong><small id="rail-vib-quality">STALE</small></span><small id="vib-stats" class="tag-stat">15m range unavailable</small></div>
        </div>
      </article>

      <article class="panel rail-card">
        <header class="rail-heading"><div><p class="eyebrow">SYSTEM STATUS</p><h3>Equipment health</h3></div></header>
        <div class="equipment-list">
          <div class="equipment-row"><span><i class="equipment-dot" id="device-health-dot"></i>ESP32-01 telemetry</span><strong id="device-health">Waiting</strong></div>
          <div class="equipment-row"><span><i class="equipment-dot" id="temp-health-dot"></i>DS18B20 probe</span><strong id="temp-health">Waiting</strong></div>
          <div class="equipment-row"><span><i class="equipment-dot" id="vib-health-dot"></i>SW-420 input</span><strong id="vib-health">Waiting</strong></div>
          <div class="equipment-row"><span><i class="equipment-dot" id="model-health-dot"></i>Prediction model</span><strong id="model-health">Waiting</strong></div>
        </div>
      </article>

      <article class="panel rail-card quick-card">
        <header class="rail-heading"><div><p class="eyebrow">NAVIGATION</p><h3>Quick views</h3></div></header>
        <div class="quick-view-grid">
          <a href="trend.php"><span class="quick-view-icon trend-view-icon">⌁</span><span>Trends</span><b>↗</b></a>
          <a href="history.php"><span class="quick-view-icon history-view-icon">▤</span><span>History</span><b>↗</b></a>
          <a href="alarms.php"><span class="quick-view-icon alarm-view-icon">!</span><span>Alarms</span><b>↗</b></a>
          <a href="users.php" <?= ($_SESSION['role'] ?? '') !== 'admin' ? 'hidden' : '' ?>><span class="quick-view-icon users-view-icon">♙</span><span>Users</span><b>↗</b></a>
        </div>
      </article>
    </aside>
  </div>

  <section class="panel alarm-summary">
    <div class="alarm-summary-heading">
      <div class="alarm-heading-mark"><span></span><span></span><span></span></div>
      <div><p class="eyebrow">EVENT LOG</p><h3>Alarms & events <span id="active-alarm-count" class="alarm-count">0 active</span></h3></div>
      <a class="alarm-view-link" href="alarms.php">Open alarm list <span aria-hidden="true">↗</span></a>
    </div>
    <div class="event-table-wrap">
      <table class="event-table">
        <thead><tr><th>Time</th><th>Priority</th><th>Message</th><th>Object</th><th>Status</th></tr></thead>
        <tbody id="alarm-bar"><tr><td colspan="5"><div class="alarm-empty"><span class="alarm-clear-icon">✓</span><span>No active alarms. System is monitoring.</span></div></td></tr></tbody>
      </table>
    </div>
  </section>
</section>
