# Motor Condition Prediction System

An observation-only classroom demo: ESP32 JSON windows enter MySQL, labeled
database sessions train a small explainable classifier, and a PHP dashboard
shows measurements and predictions. It has no motor, relay, or mains-control
path. It is not a certified fault detector.

## 1. Database

Start MySQL in XAMPP, then from Command Prompt import the schema:

```bat
cd C:\xampp\htdocs\GROUPPROJECT\motor-condition-system
mysql --host=127.0.0.1 --user=root --password < database\schema.sql
```

If the local XAMPP root account has no password, omit `--password`. The schema
creates `motor_condition`, the normalized tables, the indexes, seed device and
sensors, and two demo users. The demo password for both `admin` and `operator`
is `password`; sign in only on a local classroom machine and replace or disable
these accounts before exposing the site to a network.

To add the four extra demo accounts (`admin2`, `operator1`, `operator2`,
`operator3`) with randomly generated passwords, set the MySQL credentials in
PowerShell and run once from the project directory:

```powershell
$env:MOTOR_DB_HOST = "127.0.0.1"
$env:MOTOR_DB_PORT = "3306"
$env:MOTOR_DB_NAME = "motor_condition"
$env:MOTOR_DB_USER = "root"
$env:MOTOR_DB_PASSWORD = "your actual MySQL password"
Set-Location C:\xampp\htdocs\GROUPPROJECT\motor-condition-system
& C:\xampp\php\php.exe .\database\create_demo_users.php
```

The script requires the schema to be imported and the DB account to have
permission to create users. It prints each generated password once; save them
securely. To use passwords you have already generated, set
`MOTOR_DEMO_ADMIN2_PASSWORD`, `MOTOR_DEMO_OPERATOR1_PASSWORD`,
`MOTOR_DEMO_OPERATOR2_PASSWORD`, and `MOTOR_DEMO_OPERATOR3_PASSWORD` in the
PowerShell environment before running it. It refuses to run if any of the four
usernames already exists.

The notebooks and PHP use `MOTOR_DB_HOST`, `MOTOR_DB_PORT`, `MOTOR_DB_NAME`,
`MOTOR_DB_USER`, and `MOTOR_DB_PASSWORD`; defaults are `127.0.0.1`, `3306`,
`motor_condition`, `root`, and an empty password. Set these variables to the
credentials actually configured for your MySQL server; the PHP app cannot
change or discover the MySQL root password. Do not put database passwords in
committed PHP files.

For notebook processes, set them in the PowerShell window that launches
Jupyter:

```powershell
$env:MOTOR_DB_HOST = "127.0.0.1"
$env:MOTOR_DB_PORT = "3306"
$env:MOTOR_DB_NAME = "motor_condition"
$env:MOTOR_DB_USER = "root"
$env:MOTOR_DB_PASSWORD = "your actual MySQL password"
```

Apache/PHP runs as a separate process and does not inherit variables set in a
Jupyter terminal. Configure the same `SetEnv` values for the Apache
virtual host/directory (or the Windows service environment), then restart
Apache. For example, in the local Apache configuration (not a committed
project file):

```apache
SetEnv MOTOR_DB_HOST "127.0.0.1"
SetEnv MOTOR_DB_PORT "3306"
SetEnv MOTOR_DB_NAME "motor_condition"
SetEnv MOTOR_DB_USER "root"
SetEnv MOTOR_DB_PASSWORD "your actual MySQL password"
```

Keep the password in local server configuration, not in this repository. If
the `root` account has no password, set `MOTOR_DB_PASSWORD` to an empty value;
if it has one, use the actual current MySQL password.

To diagnose error 1045, first try logging in with the same host, username, and
password from a terminal using `mysql --host=127.0.0.1 --user=root --password`.
If that fails too, reset/adjust the MySQL account in the local XAMPP MySQL
configuration or use a dedicated MySQL account with access to `motor_condition`.
If terminal login works but the website does not, Apache has different
environment values or MySQL does not permit that account from Apache's host.
The password included in the reported error context should be treated as
exposed; rotate it in MySQL and update Apache's local environment configuration.

## 2. Python environment and dependencies

The virtual environment is created in the workspace folder above this project:

```powershell
cd C:\xampp\htdocs\GROUPPROJECT
.\.venv\Scripts\python.exe -m pip install -r .\motor-condition-system\requirements.txt
```

Open the notebooks below in VS Code and select
`C:\xampp\htdocs\GROUPPROJECT\.venv\Scripts\python.exe` as the Python kernel.
Run notebook cells top-to-bottom. Long-running reader and polling cells must be
started in separate notebook kernels so the downstream stages can run
concurrently. Keep the notebook working directory at
`C:\xampp\htdocs\GROUPPROJECT` (the workspace root), as used by the relative
project paths.

Set `PORT` and `BAUD` in `acquisition/01_serial_reader.ipynb` to match the USB
serial device. Close serial-monitor applications before opening the COM port.

## 3. Acquisition pipeline and stage checks

Run the stages in this order; the simulator can substitute for serial hardware:

1. **Database** — import `database/schema.sql`. Test with the verification SQL
   in `database/backup_restore.md`; it should return one device and two sensor
   tags even before readings exist.
2. **Serial reader** — run `acquisition/01_serial_reader.ipynb`. For hardware,
   verify decoded records include a UTC timestamp and append to
   `acquisition/data/raw_records.jsonl`. Malformed lines and reconnects are
   logged. The reader maps the observed `temperature_c` and
   `vib_rate_change` fields to `temp_c` and `vib_count`; the validator maps
   `ESP32_NODE_01` to the seeded `ESP32-01` device. Keep these mappings in the
   notebook configuration if the MCU's JSON field names change. This notebook
   does not access MySQL. The observed `vib_rate_change` stream contains
   negative values, which are rejected because a trigger count cannot be
   negative. Confirm that this field really is a nonnegative trigger count
   before using it for training; do not convert signed values with `abs()`.
3. **Validation** — run `acquisition/02_data_validation.ipynb`. Test a normal
   window (clean/GOOD), a temperature outside -10..125 C (clean/BAD), and a
   missing field or future timestamp (rejected with a reason). Rejections are
   retained in `acquisition/data/rejected_records.jsonl`. For continuous mode,
   start its final polling cell; it repeatedly processes the reader's raw JSONL
   handoff and writes clean/rejected queues.
4. **DB writer** — run `acquisition/03_db_writer.ipynb`. Its one-shot cell
   consumes validated JSONL and verifies one temperature and one vibration row
   per record with the JOIN / ORDER BY / AVG query. Then start its final
   polling cell to continuously insert new validated records into MySQL. Drain
   the validated queue with `SESSION_ID = None` before a labeled run. Then call
   `begin_session('STABLE', 'still board')` or
   `begin_session('DISTURBED', 'gently tapped board')`, assign its returned ID
   to `SESSION_ID`, and start the writer loop. After capture, stop the reader
   and validator, let the writer consume the remaining validated queue, then
   stop the writer and call `end_session(SESSION_ID)`. Records timestamped outside the session
   interval are stored without a label. Set `SESSION_ID` to `None` before
   restarting the writer for unlabeled live monitoring. The unique
   `(sensor_id, ts_utc)` key makes exact queue replays idempotent; if a replay
   conflicts with a stored value, quality, or session, the writer raises an
   error and keeps the batch for investigation.
5. **Simulator (optional)** — in `acquisition/04_simulator.ipynb`, choose
   `MODE = 'STABLE'` or `'DISTURBED'`. Create the corresponding session in the
   writer first, generate records, then pass them through validation and the
   normal writer. Never use both modes in a single labeled session.

The reader -> validation -> writer handoff files live under
`acquisition/data/`. For live acquisition, run the reader, validation polling
cell, and writer polling cell at the same time in separate notebook kernels.
Active queue files stay in place for new records; consumed batches are moved
into `acquisition/data/processed/raw/` and
`acquisition/data/processed/validated/` rather than deleted. The reader is the
only process that should own the USB serial port; close the Arduino Serial
Monitor first. After each labeled session, confirm the `sessions.label` and
`readings.session_id` associations in MySQL.

## 4. Dataset export, training, and live prediction

1. **Export** — run `ml/01_export_dataset.ipynb`. It exports database readings
   into `ml/data/dataset.csv` using aligned 5-second windows and writes
   `ml/data/quality_report.csv` for bad, incomplete, or unlabeled windows.
   Training reads only this CSV. Check the three feature columns, `session_id`,
   `label`, and `quality`; every excluded window should have a reason in the
   quality report.
2. **Train** — run `ml/02_train_evaluate.ipynb`. Record at least four complete
   sessions per label so train, validation, and test can each contain both
   labels. All windows from one session stay in one split. Validation selects
   the model; the test set is evaluated once. The notebook creates
   `ml/models/motor_model.joblib` and `model_meta.json`. Check all three session
   lists are disjoint, both labels are present in every split, and final test
   confusion matrix, precision, recall and F1 are reported.
3. **Predict** — after training has created the saved model, run
   `ml/03_live_prediction.ipynb` in its own kernel. Its polling cell queries the
   newest completed 5-second MySQL window, creates the same three features, stores
   predictions, marks stale/poor-quality/low-confidence input UNCERTAIN, and
   creates a warning alarm after three consecutive DISTURBED outputs. Check
   one prediction is stored per window; pause acquisition and verify the
   dashboard/API shows STALE readings and an UNCERTAIN prediction; then use a
   labeled disturbed simulation to exercise the alarm path.

For real-time operation, keep the serial reader, validation poller, database
writer poller, and (once trained) live-prediction poller running in separate
notebook kernels. The dashboard refreshes its APIs every two seconds; newly
inserted readings appear automatically, and predictions appear after the
five-second inference window completes. Stop each polling cell with the
notebook's stop control when finished. Do not train from unlabeled live
readings: create labeled sessions, export the database to CSV, and train before
starting live prediction.

The current `ml/data/dataset.csv` contains raw reading columns rather than
windowed model features, so the trainer intentionally skips it. Run the
database exporter to regenerate the required windowed CSV. The latest export
contains no eligible labeled windows because the recorded sessions are
unlabeled or have bad/incomplete quality; no model artifact is provided or
fabricated. Record real labeled sessions before training or live prediction.

## 5. Dashboard

Start Apache and MySQL from the XAMPP control panel. Browse to:

```text
http://localhost:82/GROUPPROJECT/motor-condition-system/web/
```

Apache is currently listening on port `82` in this XAMPP setup. If its port or
the document-root path changes, use the matching URL. Public operator
registration is at `/signup.php`; it creates
only `operator` accounts, requires a 12-character password, and is limited to
five attempts per IP per 15 minutes. The web app uses PDO/MySQL and a Tailwind
CDN for styling. It polls the read-only API every two seconds for latest values;
charts and event tables refresh on their own intervals. PHP sessions time out after 30 minutes.
Five failed login attempts from one IP within 15 minutes are rate-limited.

Dashboard acceptance checks:

- sign in as operator and confirm process/trend/history/alarms render;
- register a new account at `web/signup.php`; confirm it is created as an
  operator and cannot select or assign an admin role;
- attempt `web/pages/users.php` as operator and confirm access is denied;
- acknowledge an active alarm and verify the user/time are recorded;
- sign in as admin, create an operator with a 12-character password, and verify
  the create/status change appears in `audit_log`;
- as admin, edit a user's username or role, or set a new password of at least
  12 characters; leave the password blank to keep it unchanged. The event is
  written to `audit_log`, and the last active admin cannot be demoted or
  deactivated;
- stop acquisition and confirm the readings display STALE and an old prediction
  displays UNCERTAIN;
- confirm the motor tint and temperature card highlight at 60 C; the wide alert
  appears only for an active predicted-condition alarm, not from temperature
  alone;
- export filtered/sorted history as CSV.

All shown database times are UTC values converted to the browser's local time.
The disclaimer remains visible: **Classroom-grade condition indicator, not a
certified fault detector.**

## Backup

Use the commands and verification query in `database/backup_restore.md`.
Protect dump files because they contain operational measurements and account
password hashes.
