(() => {
  const MOTOR_TEMPERATURE_LIMIT_C = 60;
  const TELEMETRY_STALE_MS = 10000;
  let liveRefreshInProgress = false;
  let trendRefreshInProgress = false;
  let knownActiveAlarmIds = null;
  let visibleAlarmId = null;
  const stateClass = (label) => label === 'STABLE' ? 'stable' : label === 'DISTURBED' ? 'disturbed' : 'uncertain';
  const dateValue = (value) => value ? new Date(`${String(value).replace(' ', 'T')}Z`) : null;
  const motorFrameSources = [
    '../assets/motor-frames/frame-00.jpg',
    '../assets/motor-frames/frame-01.jpg',
    '../assets/motor-frames/frame-02.jpg'
  ];
  const motorMotionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
  let motorFrames = [];
  let motorFrameIndex = 0;
  let motorTimer = null;
  let motorCondition = 'UNCERTAIN';
  let motorStreaming = false;
  let motorPlaybackMode = null;

  async function prepareMotorFrames() {
    const frames = await Promise.all(motorFrameSources.map(async (source) => {
      const image = new Image();
      image.src = source;
      await image.decode();

      const canvas = document.createElement('canvas');
      canvas.width = 768;
      canvas.height = 512;
      const context = canvas.getContext('2d', { willReadFrequently: true });
      if (!context) throw new Error('Canvas 2D context is unavailable');
      context.drawImage(image, 0, 0, canvas.width, canvas.height);

      const imageData = context.getImageData(0, 0, canvas.width, canvas.height);
      const pixelCount = canvas.width * canvas.height;
      const background = new Uint8Array(pixelCount);
      const pending = new Int32Array(pixelCount);
      let pendingStart = 0;
      let pendingEnd = 0;
      const isBackgroundPixel = (index) => {
        const pixel = index * 4;
        const red = imageData.data[pixel];
        const green = imageData.data[pixel + 1];
        const blue = imageData.data[pixel + 2];
        return Math.max(red, green, blue) - Math.min(red, green, blue) < 38
          && (red + green + blue) / 3 > 125;
      };
      const enqueueBackgroundPixel = (index) => {
        if (background[index] || !isBackgroundPixel(index)) return;
        background[index] = 1;
        pending[pendingEnd] = index;
        pendingEnd += 1;
      };

      for (let x = 0; x < canvas.width; x += 1) {
        enqueueBackgroundPixel(x);
        enqueueBackgroundPixel((canvas.height - 1) * canvas.width + x);
      }
      for (let y = 0; y < canvas.height; y += 1) {
        enqueueBackgroundPixel(y * canvas.width);
        enqueueBackgroundPixel(y * canvas.width + canvas.width - 1);
      }
      while (pendingStart < pendingEnd) {
        const index = pending[pendingStart];
        pendingStart += 1;
        const x = index % canvas.width;
        const y = Math.floor(index / canvas.width);
        if (x > 0) enqueueBackgroundPixel(index - 1);
        if (x + 1 < canvas.width) enqueueBackgroundPixel(index + 1);
        if (y > 0) enqueueBackgroundPixel(index - canvas.width);
        if (y + 1 < canvas.height) enqueueBackgroundPixel(index + canvas.width);
      }
      for (let index = 0; index < pixelCount; index += 1) {
        if (!background[index]) continue;
        const pixel = index * 4;
        imageData.data[pixel] = 0;
        imageData.data[pixel + 1] = 0;
        imageData.data[pixel + 2] = 0;
        imageData.data[pixel + 3] = 0;
      }
      context.putImageData(imageData, 0, 0);
      return canvas.toDataURL('image/png');
    }));

    motorFrames = frames;
    setMotorCondition(motorCondition, motorStreaming);
  }

  function setMotorCondition(label, isStreaming = motorStreaming) {
    motorCondition = label;
    motorStreaming = isStreaming;
    if (!motorFrames.length) return;

    const playbackMode = motorMotionPreference.matches || !isStreaming
      ? 'STATIC'
      : label === 'DISTURBED' ? 'DISTURBED' : 'STABLE';
    if (playbackMode === motorPlaybackMode) return;
    motorPlaybackMode = playbackMode;
    if (motorTimer !== null) {
      window.clearInterval(motorTimer);
      motorTimer = null;
    }

    const image = document.getElementById('motor-animation');
    motorFrameIndex = 0;
    image.src = motorFrames[motorFrameIndex];
    image.classList.add('is-ready');
    if (playbackMode === 'STATIC') return;

    const frameDelay = playbackMode === 'DISTURBED' ? 110 : 180;
    motorTimer = window.setInterval(() => {
      motorFrameIndex = (motorFrameIndex + 1) % motorFrames.length;
      image.src = motorFrames[motorFrameIndex];
    }, frameDelay);
  }

  function updatePredictionAlarmBanner(activeAlarms) {
    const banner = document.getElementById('prediction-alarm-banner');
    const activeIds = new Set(activeAlarms.map((alarm) => String(alarm.id)));
    if (visibleAlarmId && !activeIds.has(visibleAlarmId)) {
      banner.hidden = true;
      visibleAlarmId = null;
    }

    const nextAlarm = knownActiveAlarmIds === null
      ? activeAlarms[0]
      : activeAlarms.find((alarm) => !knownActiveAlarmIds.has(String(alarm.id)));
    knownActiveAlarmIds = activeIds;
    if (!nextAlarm) return;

    visibleAlarmId = String(nextAlarm.id);
    const severity = String(nextAlarm.severity || 'WARNING').toUpperCase();
    banner.classList.toggle('critical', severity === 'CRITICAL');
    document.getElementById('prediction-alarm-severity').textContent = severity;
    document.getElementById('prediction-alarm-message').textContent = nextAlarm.message || 'A predicted motor condition alarm is active.';
    banner.hidden = false;
  }

  document.getElementById('dismiss-prediction-alarm').addEventListener('click', () => {
    document.getElementById('prediction-alarm-banner').hidden = true;
    visibleAlarmId = null;
  });

  prepareMotorFrames().catch((error) => {
    console.error('Unable to prepare the motor rotation frames.', error);
  });
  const setQuality = (element, value) => {
    const quality = ['GOOD', 'BAD', 'STALE'].includes(value) ? value : 'STALE';
    element.textContent = quality;
    element.className = `quality-badge ${quality.toLowerCase()}`;
    return quality;
  };
  const setHealth = (labelId, dotId, text, quality) => {
    const label = document.getElementById(labelId);
    label.textContent = text;
    label.className = `equipment-state ${quality.toLowerCase()}`;
    document.getElementById(dotId).className = `equipment-dot ${quality.toLowerCase()}`;
  };
  const updateSampleTime = (element, timestamp) => {
    const date = dateValue(timestamp);
    element.textContent = date && !Number.isNaN(date.getTime()) ? date.toLocaleTimeString() : 'No sample';
  };
  const renderSparkline = (containerId, samples, color, fillId) => {
    const host = document.getElementById(containerId);
    const rawValues = samples.map((sample) => Number(sample.value)).filter(Number.isFinite);
    const values = rawValues.length > 80
      ? Array.from({ length: 80 }, (_, index) => rawValues[Math.round(index * (rawValues.length - 1) / 79)])
      : rawValues;
    if (!values.length) {
      host.innerHTML = '<span class="sparkline-empty">Waiting for samples</span>';
      return;
    }
    const width = 300;
    const height = 58;
    const low = Math.min(...values);
    const high = Math.max(...values);
    const range = high - low || 1;
    const points = values.map((value, index) => {
      const x = values.length === 1 ? width : index * width / (values.length - 1);
      const y = height - 6 - ((value - low) / range) * (height - 14);
      return `${x.toFixed(1)},${y.toFixed(1)}`;
    }).join(' ');
    const firstX = values.length === 1 ? width : 0;
    const lastX = width;
    const fillPoints = `${firstX},${height} ${points} ${lastX},${height}`;
    host.innerHTML = `<svg viewBox="0 0 ${width} ${height}" preserveAspectRatio="none" aria-hidden="true"><defs><linearGradient id="${fillId}" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="${color}" stop-opacity=".28"/><stop offset="1" stop-color="${color}" stop-opacity="0"/></linearGradient></defs><path d="M${fillPoints.replace(/ /g, ' L')} Z" fill="url(#${fillId})"></path><polyline points="${points}" fill="none" stroke="${color}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"></polyline></svg>`;
  };

  async function refreshLive() {
    if (liveRefreshInProgress) return;
    liveRefreshInProgress = true;
    const note = document.getElementById('dashboard-connection-note');
    try {
      const [data, alarms] = await Promise.all([
        apiGet('../api/latest.php'),
        apiGet('../api/alarms.php')
      ]);
      const temperature = data.temp_c === null ? null : Number(data.temp_c);
      const vibration = data.vib_count === null ? null : Number(data.vib_count);
      document.getElementById('temperature').textContent = temperature === null ? '--.-' : temperature.toFixed(1);
      document.getElementById('vibration').textContent = vibration === null ? '--' : vibration.toFixed(0);
      document.getElementById('rail-temp-value').textContent = temperature === null ? '--.-' : temperature.toFixed(1);
      document.getElementById('rail-vib-value').textContent = vibration === null ? '--' : vibration.toFixed(0);
      document.getElementById('process-temperature').textContent = temperature === null ? '--.- °C' : `${temperature.toFixed(1)} °C`;
      document.getElementById('process-vibration').textContent = vibration === null ? '-- / window' : `${vibration.toFixed(0)} / window`;
      updateSampleTime(document.getElementById('temp-updated'), data.temp_ts);
      updateSampleTime(document.getElementById('vib-updated'), data.vib_ts);

      const tempQuality = setQuality(document.getElementById('temp-quality'), data.temp_quality);
      const vibQuality = setQuality(document.getElementById('vib-quality'), data.vib_quality);
      const temperatureLimitReached = tempQuality === 'GOOD'
        && temperature !== null
        && temperature >= MOTOR_TEMPERATURE_LIMIT_C;
      document.getElementById('temperature-card').classList.toggle('temperature-limit', temperatureLimitReached);
      const signalQuality = tempQuality === 'GOOD' && vibQuality === 'GOOD' ? 'GOOD'
        : tempQuality === 'BAD' || vibQuality === 'BAD' ? 'BAD' : 'STALE';
      for (const [prefix, quality] of [['temp', tempQuality], ['vib', vibQuality]]) {
        const railQuality = document.getElementById(`rail-${prefix}-quality`);
        railQuality.textContent = quality;
        railQuality.className = `tag-quality ${quality.toLowerCase()}`;
      }
      setQuality(document.getElementById('signal-quality'), signalQuality);
      document.getElementById('signal-status').textContent = signalQuality === 'GOOD' ? 'ONLINE' : signalQuality;
      document.getElementById('signal-status').className = signalQuality === 'GOOD' ? 'signal-online' : 'signal-degraded';
      document.getElementById('live-status-label').textContent = signalQuality === 'GOOD' ? 'LIVE MONITORING' : `DATA ${signalQuality}`;
      const livePill = document.querySelector('.live-pill');
      livePill.classList.remove('good', 'bad', 'stale');
      livePill.classList.add(signalQuality.toLowerCase());
      const timestamps = [dateValue(data.temp_ts), dateValue(data.vib_ts)].filter((date) => date && !Number.isNaN(date.getTime()));
      const newest = timestamps.length ? Math.max(...timestamps.map((date) => date.getTime())) : null;
      const nowMs = Date.now();
      const age = newest === null ? null : Math.max(0, Math.floor((nowMs - newest) / 1000));
      const telemetryStreaming = timestamps.length === 2
        && tempQuality !== 'STALE'
        && vibQuality !== 'STALE'
        && timestamps.every((timestamp) => {
          const elapsed = nowMs - timestamp.getTime();
          return elapsed >= 0 && elapsed <= TELEMETRY_STALE_MS;
        });
      document.getElementById('signal-age').textContent = age === null ? 'No data' : age < 2 ? 'Just now' : `${age}s ago`;
      document.getElementById('signal-bar').style.width = signalQuality === 'GOOD' ? '100%' : signalQuality === 'BAD' ? '54%' : '12%';
      document.getElementById('signal-bar').className = `signal-fill ${signalQuality.toLowerCase()}`;

      const tempDot = document.getElementById('process-temp-dot');
      const vibDot = document.getElementById('process-vib-dot');
      tempDot.className = `quality-dot quality-dot-${tempQuality.toLowerCase()}`;
      vibDot.className = `quality-dot quality-dot-${vibQuality.toLowerCase()}`;

      const label = ['STABLE', 'DISTURBED', 'UNCERTAIN'].includes(data.predicted_label) ? data.predicted_label : 'UNCERTAIN';
      const colorState = stateClass(label);
      setMotorCondition(label, telemetryStreaming);
      document.getElementById('prediction').textContent = label;
      document.getElementById('prediction-detail').textContent = label === 'UNCERTAIN'
        ? 'Awaiting reliable sensor data'
        : label === 'DISTURBED' ? 'Elevated disturbance indicated' : 'Operating within learned stable profile';
      document.getElementById('confidence').textContent = data.confidence === null ? '--' : `${(Number(data.confidence) * 100).toFixed(0)}%`;
      const confidence = data.confidence === null ? 0 : Math.max(0, Math.min(1, Number(data.confidence)));
      const circumference = 2 * Math.PI * 48;
      document.getElementById('confidence-ring').style.strokeDasharray = `${circumference * confidence} ${circumference}`;
      document.getElementById('confidence-bar').style.width = `${confidence * 100}%`;
      document.getElementById('faceplate').className = `panel prediction-card ${colorState}`;
      document.getElementById('condition-chip').className = `chip ${colorState}`;
      document.getElementById('condition-chip').textContent = label;
      document.getElementById('motor-stage').className = `motor-stage ${colorState}${temperatureLimitReached ? ' temperature-high' : ''}`;
      document.getElementById('stage-state').textContent = temperatureLimitReached ? 'TEMPERATURE LIMIT REACHED'
        : !telemetryStreaming ? 'AWAITING SIGNAL'
          : label === 'STABLE' ? 'STABLE PROFILE'
            : label === 'DISTURBED' ? 'DISTURBANCE DETECTED'
              : data.model_version ? 'STREAMING · UNCERTAIN' : 'STREAMING · MODEL NOT TRAINED';
      document.getElementById('model-version').textContent = data.model_version || 'Not reported';
      updateSampleTime(document.getElementById('prediction-time'), data.prediction_ts);
      document.getElementById('model-indicator-text').textContent = data.model_version ? 'MODEL ACTIVE' : 'MODEL NOT TRAINED';
      document.getElementById('model-indicator-badge').classList.toggle('inactive', !data.model_version);
      setHealth('device-health', 'device-health-dot', signalQuality === 'GOOD' ? 'Streaming' : 'No recent data', signalQuality);
      setHealth('temp-health', 'temp-health-dot', tempQuality === 'GOOD' ? 'Reporting' : tempQuality, tempQuality);
      setHealth('vib-health', 'vib-health-dot', vibQuality === 'GOOD' ? 'Reporting' : vibQuality, vibQuality);
      const predictionFresh = Boolean(data.model_version && data.prediction_ts && data.predicted_label);
      setHealth('model-health', 'model-health-dot', predictionFresh ? 'Available' : 'No recent output', predictionFresh ? 'GOOD' : 'STALE');
      document.getElementById('last-refresh').textContent = `Updated ${new Date().toLocaleTimeString()}`;
      note.hidden = true;

      const active = alarms.filter((alarm) => !alarm.acknowledged_at);
      updatePredictionAlarmBanner(active);
      document.getElementById('active-alarm-count').textContent = `${active.length} active`;
      const alarmHost = document.getElementById('alarm-bar');
      alarmHost.replaceChildren();
      if (!alarms.length) {
        const row = document.createElement('tr');
        const cell = document.createElement('td');
        cell.colSpan = 5;
        cell.innerHTML = '<div class="alarm-empty"><span class="alarm-clear-icon">✓</span><span>No active alarms. System is monitoring.</span></div>';
        row.append(cell);
        alarmHost.append(row);
      } else {
        alarms.slice(0, 6).forEach((alarm) => {
          const row = document.createElement('tr');
          const time = document.createElement('td');
          time.textContent = localTime(alarm.ts_utc);
          const priorityCell = document.createElement('td');
          const severity = document.createElement('span');
          severity.className = `alarm-severity ${String(alarm.severity).toLowerCase()}`;
          severity.textContent = alarm.severity;
          priorityCell.append(severity);
          const message = document.createElement('td');
          message.textContent = alarm.message;
          const object = document.createElement('td');
          object.textContent = 'ESP32-01';
          const status = document.createElement('td');
          status.textContent = alarm.acknowledged_at ? `Acknowledged${alarm.acknowledged_by ? ` by ${alarm.acknowledged_by}` : ''}` : 'Active';
          status.className = alarm.acknowledged_at ? 'event-status acknowledged' : 'event-status active';
          row.append(time, priorityCell, message, object, status);
          alarmHost.append(row);
        });
      }
    } catch (error) {
      note.hidden = false;
      note.textContent = `Live data unavailable: ${error.message}`;
    } finally {
      liveRefreshInProgress = false;
    }
  }

  async function refreshTrends() {
    if (trendRefreshInProgress) return;
    trendRefreshInProgress = true;
    try {
      const trend = await apiGet('../api/trend.php?range=15m');
      renderSparkline('temp-sparkline', trend.temperature, '#35d88d', 'temp-fill');
      renderSparkline('vib-sparkline', trend.vibration, '#b5ed70', 'vib-fill');
      for (const [type, elementId] of [['temperature', 'temp-stats'], ['vibration', 'vib-stats']]) {
        const stats = trend.stats[type];
        document.getElementById(elementId).textContent = stats
          ? `15m · min ${Number(stats.min).toFixed(1)} / avg ${Number(stats.avg).toFixed(1)} / max ${Number(stats.max).toFixed(1)}`
          : '15m range unavailable';
      }
    } catch (error) {
      document.getElementById('temp-sparkline').innerHTML = '<span class="sparkline-empty">Trend unavailable</span>';
      document.getElementById('vib-sparkline').innerHTML = '<span class="sparkline-empty">Trend unavailable</span>';
    } finally {
      trendRefreshInProgress = false;
    }
  }

  refreshLive();
  refreshTrends();
  window.setInterval(refreshLive, 700);
  window.setInterval(refreshTrends, 5000);
})();
