# MySQL backup and restore

Run these commands from a terminal with MySQL client tools installed. Replace the
user/host values with the local MySQL account used by PHP and the notebooks.

```bat
mysqldump --host=127.0.0.1 --user=root --password --single-transaction --routines motor_condition > motor_condition.sql
mysql --host=127.0.0.1 --user=root --password -e "CREATE DATABASE IF NOT EXISTS motor_condition CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql --host=127.0.0.1 --user=root --password motor_condition < motor_condition.sql
```

Verify that schema and recent data are present:

```sql
USE motor_condition;
SELECT d.name, s.tag, COUNT(r.id) AS reading_count,
       AVG(r.value) AS average_value, MAX(r.ts_utc) AS newest_utc
FROM devices d
JOIN sensors s ON s.device_id = d.id
LEFT JOIN readings r ON r.sensor_id = s.id
GROUP BY d.id, d.name, s.id, s.tag
ORDER BY d.name, s.tag;
```

Keep backups access-controlled: they contain operational measurements and account
password hashes.
