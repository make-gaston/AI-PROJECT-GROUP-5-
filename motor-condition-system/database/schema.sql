CREATE DATABASE IF NOT EXISTS motor_condition
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE motor_condition;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(80) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('operator','admin') NOT NULL,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS devices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  location VARCHAR(160) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sensors (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  device_id BIGINT UNSIGNED NOT NULL,
  tag VARCHAR(80) NOT NULL UNIQUE,
  type ENUM('temperature','vibration') NOT NULL,
  unit VARCHAR(16) NOT NULL,
  CONSTRAINT fk_sensors_device FOREIGN KEY (device_id) REFERENCES devices(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sessions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  device_id BIGINT UNSIGNED NOT NULL,
  label ENUM('STABLE','DISTURBED') NOT NULL,
  started_at DATETIME(3) NOT NULL,
  ended_at DATETIME(3) NULL,
  note VARCHAR(500) NULL,
  CONSTRAINT fk_sessions_device FOREIGN KEY (device_id) REFERENCES devices(id),
  INDEX idx_sessions_device_time (device_id, started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS readings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sensor_id BIGINT UNSIGNED NOT NULL,
  session_id BIGINT UNSIGNED NULL,
  ts_utc DATETIME(3) NOT NULL,
  value DOUBLE NOT NULL,
  quality ENUM('GOOD','BAD','STALE') NOT NULL DEFAULT 'GOOD',
  CONSTRAINT fk_readings_sensor FOREIGN KEY (sensor_id) REFERENCES sensors(id),
  CONSTRAINT fk_readings_session FOREIGN KEY (session_id) REFERENCES sessions(id),
  UNIQUE KEY uq_readings_sensor_time (sensor_id, ts_utc),
  INDEX idx_readings_session_time (session_id, ts_utc)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @readings_unique_index_exists = (
  SELECT COUNT(*)
  FROM information_schema.statistics
  WHERE table_schema = DATABASE()
    AND table_name = 'readings'
    AND index_name = 'uq_readings_sensor_time'
);
SET @readings_unique_index_sql = IF(
  @readings_unique_index_exists = 0,
  'ALTER TABLE readings ADD UNIQUE KEY uq_readings_sensor_time (sensor_id, ts_utc)',
  'SELECT 1'
);
PREPARE readings_unique_index_stmt FROM @readings_unique_index_sql;
EXECUTE readings_unique_index_stmt;
DEALLOCATE PREPARE readings_unique_index_stmt;

CREATE TABLE IF NOT EXISTS predictions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  device_id BIGINT UNSIGNED NOT NULL,
  ts_utc DATETIME(3) NOT NULL,
  predicted_label ENUM('STABLE','DISTURBED','UNCERTAIN') NOT NULL,
  confidence DOUBLE NOT NULL,
  model_version VARCHAR(80) NOT NULL,
  CONSTRAINT fk_predictions_device FOREIGN KEY (device_id) REFERENCES devices(id),
  UNIQUE KEY uq_predictions_device_time (device_id, ts_utc)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS alarms (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  device_id BIGINT UNSIGNED NOT NULL,
  ts_utc DATETIME(3) NOT NULL,
  severity ENUM('INFO','WARNING','CRITICAL') NOT NULL,
  message VARCHAR(500) NOT NULL,
  acknowledged_by BIGINT UNSIGNED NULL,
  acknowledged_at DATETIME(3) NULL,
  CONSTRAINT fk_alarms_device FOREIGN KEY (device_id) REFERENCES devices(id),
  CONSTRAINT fk_alarms_user FOREIGN KEY (acknowledged_by) REFERENCES users(id),
  INDEX idx_alarms_device_time (device_id, ts_utc),
  INDEX idx_alarms_ack (acknowledged_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS audit_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  action VARCHAR(100) NOT NULL,
  detail VARCHAR(1000) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  ts_utc DATETIME(3) NOT NULL,
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id),
  INDEX idx_audit_time (ts_utc),
  INDEX idx_audit_login_limit (ip, action, ts_utc)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO users (username, password_hash, role)
VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/qi', 'admin'),
('operator', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/qi', 'operator')
ON DUPLICATE KEY UPDATE username = VALUES(username);

INSERT INTO devices (name, location) VALUES ('ESP32-01', 'Motor test bench')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO sensors (device_id, tag, type, unit)
SELECT d.id, 'MOT01.TEMP', 'temperature', 'degC'
FROM devices d WHERE d.name = 'ESP32-01'
ON DUPLICATE KEY UPDATE tag = VALUES(tag);

INSERT INTO sensors (device_id, tag, type, unit)
SELECT d.id, 'MOT01.VIB', 'vibration', 'triggers'
FROM devices d WHERE d.name = 'ESP32-01'
ON DUPLICATE KEY UPDATE tag = VALUES(tag);
