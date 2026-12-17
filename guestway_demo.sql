-- Guestway portfolio database for local XAMPP use.
-- Import as a database administrator in phpMyAdmin.
-- The original application database is outside this script.
-- Keep the local credentials below private.
-- If the database user already exists, its existing password is retained.
--
-- db.php settings for the portfolio copy
--   host     = localhost
--   dbname   = guestway_demo
--   username = guestway_app
--   password = REPLACE_WITH_LOCAL_DB_PASSWORD
--
-- Demo sign-in credentials (created only when the username is new)
--   demo_admin / AdminDemo24
--   demo_security / GateDemo24
--   demo_host / HostDemo24

CREATE DATABASE IF NOT EXISTS guestway_demo CHARACTER SET utf8mb4;
CREATE USER IF NOT EXISTS 'guestway_app'@'localhost' IDENTIFIED BY 'REPLACE_WITH_LOCAL_DB_PASSWORD';
GRANT SELECT, INSERT, UPDATE ON guestway_demo.* TO 'guestway_app'@'localhost';
USE guestway_demo;
SET @guestway_previous_time_zone = @@session.time_zone;
SET SESSION time_zone = '+05:30';

CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL,
    full_name     VARCHAR(100) NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin','hradmin','security','host') NOT NULL DEFAULT 'admin',
    job_title     VARCHAR(100) NULL,
    department    VARCHAR(50)  NULL,
    email         VARCHAR(150) NULL,
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS visitors (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    visitor_name    VARCHAR(100) NOT NULL,
    mobile_number   VARCHAR(20)  NULL,
    id_number       VARCHAR(30)  NULL,
    company         VARCHAR(150) NULL,
    purpose         VARCHAR(255) NOT NULL,
    person_to_visit VARCHAR(100) NOT NULL,
    department      VARCHAR(50)  NOT NULL,
    arrival_time    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    departure_time  DATETIME     NULL,
    host_id         INT          NULL,
    visitor_code    VARCHAR(20)  NULL,
    photo_file      VARCHAR(64)  NULL,
    group_name      VARCHAR(150) NULL,
    INDEX idx_visitors_code (visitor_code),
    INDEX idx_visitors_host (host_id),
    INDEX idx_visitors_arrival (arrival_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    visitor_id INT NULL,
    message    VARCHAR(500) NOT NULL,
    is_read    TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notifications_user (user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS audit_log (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    action     VARCHAR(100) NOT NULL,
    details    TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pre_registrations (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    visitor_name    VARCHAR(100) NOT NULL,
    mobile_number   VARCHAR(20)  NULL,
    id_number       VARCHAR(30)  NULL,
    company         VARCHAR(150) NULL,
    purpose         VARCHAR(255) NOT NULL,
    host_id         INT          NOT NULL,
    group_name      VARCHAR(150) NULL,
    status          ENUM('pending','arrived','cancelled') NOT NULL DEFAULT 'pending',
    visitor_id      INT          NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Fictional staff and visitors. The first successful import sets the sample dates.
START TRANSACTION;
INSERT INTO users (username, full_name, password_hash, role, job_title, department)
VALUES
    ('demo_admin', 'Demo Administrator', '$2y$10$zT5XO0mAk2k0ynxG4.7jleg5lMwvLrF21CcW4FZWTeOg5PuepkTxO', 'admin', 'Administrator', 'Administration'),
    ('demo_security', 'Demo Security Officer', '$2y$10$4wZngOstgHTm0.LeTyLDC.Ll7nFg4.amzScuTZ.0OPTtUUirlZJXS', 'security', 'Security Officer', 'Security'),
    ('demo_host', 'Taylor Morgan', '$2y$10$9egdiH28AhLouifPb6CCGO80J4FhymwPmwbh099EkZ0DGYMUKyyEi', 'host', 'Operations Coordinator', 'Operations'),
    ('demo_engineering', 'Robin Park', '$2y$10$FwL/ulg9NODHmLCKOJQPJ.GI3H/sG80f989g75px7.wKoNQ561EYC', 'host', 'Engineering Coordinator', 'Engineering'),
    ('demo_facilities', 'Casey James', '$2y$10$Suma2ZeRv9CWncpKvFve5O4Mv3MPH3JbBatQBJt9iGrftZJiWROLG', 'host', 'Facilities Coordinator', 'Facilities')
ON DUPLICATE KEY UPDATE username = users.username;

SET @guestway_seed_time = NOW();
INSERT INTO visitors
    (visitor_name, company, purpose, person_to_visit, department, host_id,
     visitor_code, arrival_time, departure_time)
SELECT demo.visitor_name, demo.company, demo.purpose, u.full_name, u.department, u.id,
       demo.code, TIMESTAMPADD(MINUTE, -demo.minutes_ago, @guestway_seed_time),
       CASE WHEN demo.duration_minutes IS NOT NULL THEN
           TIMESTAMPADD(MINUTE, demo.duration_minutes - demo.minutes_ago, @guestway_seed_time)
       END
FROM (
    SELECT 'DEMO-001' AS code, 'Avery Chen' AS visitor_name, 'Evergreen Studio' AS company,
           'Project review' AS purpose, 'demo_engineering' AS host, 8640 AS minutes_ago, 55 AS duration_minutes
    UNION ALL SELECT 'DEMO-002', 'Samira Patel', 'Oakline Design', 'Supplier meeting', 'demo_host', 5760, 45
    UNION ALL SELECT 'DEMO-003', 'Jordan Hayes', NULL, 'Operations meeting', 'demo_host', 4320, 65
    UNION ALL SELECT 'DEMO-004', 'Noah Silva', 'Cedarworks', 'Site inspection', 'demo_facilities', 2880, 50
    UNION ALL SELECT 'DEMO-005', 'Maya Reed', 'Evergreen Studio', 'Design workshop', 'demo_engineering', 1440, 90
    UNION ALL SELECT 'DEMO-006', 'Alex Rivera', 'Cedarworks', 'Maintenance review', 'demo_facilities',
                     180, 45
    UNION ALL SELECT 'DEMO-007', 'Jamie Lin', 'Oakline Design', 'Planning meeting', 'demo_host', 12, NULL
    UNION ALL SELECT 'DEMO-008', 'Drew Quinn', NULL, 'Project handover', 'demo_engineering', 5, NULL
) AS demo
JOIN users AS u ON u.username = demo.host AND u.role = 'host'
WHERE NOT EXISTS (SELECT 1 FROM visitors AS v WHERE v.visitor_code = demo.code)
ORDER BY demo.code;

INSERT INTO notifications (user_id, visitor_id, message, created_at)
SELECT v.host_id, v.id, CONCAT(v.visitor_name, ' checked in. Purpose: ', v.purpose), v.arrival_time
FROM visitors AS v
WHERE v.visitor_code IN ('DEMO-007', 'DEMO-008')
  AND v.departure_time IS NULL
  AND NOT EXISTS (
      SELECT 1 FROM notifications AS n WHERE n.visitor_id = v.id AND n.user_id = v.host_id
  );
COMMIT;

SET SESSION time_zone = @guestway_previous_time_zone;
SELECT DATABASE() AS active_database,
       (SELECT COUNT(*) FROM users) AS user_count,
       (SELECT COUNT(*) FROM visitors) AS visitor_count;
