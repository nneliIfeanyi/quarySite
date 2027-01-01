-- SQL Schema for Event Registration Portal

CREATE TABLE IF NOT EXISTS events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    event_abbr VARCHAR(50) NULL DEFAULT NULL,
    event_year CHAR(4) NOT NULL,
    theme VARCHAR(255) NOT NULL DEFAULT '',
    description TEXT NULL,
    venue VARCHAR(255) NULL,
    start_date DATE NULL,
    end_date DATE NULL,
    registration_open DATE NULL,
    registration_close DATE NULL,
    status ENUM('draft', 'open', 'closed', 'archived') NOT NULL DEFAULT 'draft',
    is_current TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_events_current_status (is_current, status)
);

CREATE TABLE IF NOT EXISTS admin_users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(64) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login_at TIMESTAMP NULL DEFAULT NULL,
    UNIQUE KEY unique_admin_username (username)
);

SET @drop_legacy_event_abbr_unique = (
    SELECT IF(
        COUNT(*) > 0,
        'ALTER TABLE events DROP INDEX unique_event_abbr_year',
        'SELECT 1'
    )
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'events'
      AND INDEX_NAME = 'unique_event_abbr_year'
);
PREPARE drop_legacy_event_abbr_unique_stmt FROM @drop_legacy_event_abbr_unique;
EXECUTE drop_legacy_event_abbr_unique_stmt;
DEALLOCATE PREPARE drop_legacy_event_abbr_unique_stmt;

SET @allow_empty_event_abbr = (
    SELECT IF(
        IS_NULLABLE = 'NO',
        'ALTER TABLE events MODIFY event_abbr VARCHAR(50) NULL DEFAULT NULL',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'events'
      AND COLUMN_NAME = 'event_abbr'
);
PREPARE allow_empty_event_abbr_stmt FROM @allow_empty_event_abbr;
EXECUTE allow_empty_event_abbr_stmt;
DEALLOCATE PREPARE allow_empty_event_abbr_stmt;

-- Create the registrants table
CREATE TABLE IF NOT EXISTS registrants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(50),
    surname VARCHAR(255) NOT NULL,
    othernames VARCHAR(255) NOT NULL,
    gender VARCHAR(10) NOT NULL,
    email VARCHAR(255) NULL UNIQUE,
    phone VARCHAR(20),
    age VARCHAR(20) NOT NULL,
    marital_status VARCHAR(50) NOT NULL,
    residence VARCHAR(255) NOT NULL,
    lga VARCHAR(255) NOT NULL,
    state_of_residence VARCHAR(255) NOT NULL,
    occupation VARCHAR(255),
    trained_as VARCHAR(255),
    church_assembly VARCHAR(255) NOT NULL,
    registration_tag VARCHAR(255) UNIQUE,
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    event VARCHAR(255) NOT NULL,
    year VARCHAR(4) NOT NULL,
    event_id INT UNSIGNED NULL
);

CREATE TABLE IF NOT EXISTS event_days (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id INT UNSIGNED NOT NULL,
    day_number SMALLINT UNSIGNED NOT NULL,
    day_date DATE NOT NULL,
    label VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_event_day_number (event_id, day_number),
    UNIQUE KEY unique_event_day_date (event_id, day_date),
    CONSTRAINT fk_event_days_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS event_attendance (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    registrant_id INT NOT NULL,
    event_day_id INT UNSIGNED NOT NULL,
    checked_in_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_registrant_event_day (registrant_id, event_day_id),
    CONSTRAINT fk_event_attendance_registrant FOREIGN KEY (registrant_id) REFERENCES registrants(id) ON DELETE CASCADE,
    CONSTRAINT fk_event_attendance_day FOREIGN KEY (event_day_id) REFERENCES event_days(id) ON DELETE CASCADE
);

SET @add_event_column = (
    SELECT IF(
        COUNT(*) = 0,
        CONCAT('ALTER TABLE registrants ADD COLUMN event VARCHAR(255) NOT NULL DEFAULT ', QUOTE('')),
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'registrants'
      AND COLUMN_NAME = 'event'
);
PREPARE event_column_stmt FROM @add_event_column;
EXECUTE event_column_stmt;
DEALLOCATE PREPARE event_column_stmt;

SET @expand_registrant_event_name = (
    SELECT IF(
        CHARACTER_MAXIMUM_LENGTH < 255,
        'ALTER TABLE registrants MODIFY event VARCHAR(255) NOT NULL',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'registrants'
      AND COLUMN_NAME = 'event'
);
PREPARE expand_registrant_event_name_stmt FROM @expand_registrant_event_name;
EXECUTE expand_registrant_event_name_stmt;
DEALLOCATE PREPARE expand_registrant_event_name_stmt;

SET @add_year_column = (
    SELECT IF(
        COUNT(*) = 0,
        CONCAT('ALTER TABLE registrants ADD COLUMN year VARCHAR(4) NOT NULL DEFAULT ', QUOTE('')),
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'registrants'
      AND COLUMN_NAME = 'year'
);
PREPARE year_column_stmt FROM @add_year_column;
EXECUTE year_column_stmt;
DEALLOCATE PREPARE year_column_stmt;

CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reg_id VARCHAR(255) NOT NULL,
    event VARCHAR(255) NOT NULL,
    year VARCHAR(4) NOT NULL,
    attendance_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_attendance (reg_id, event, year)
);

CREATE TABLE IF NOT EXISTS event_settings (
    id TINYINT UNSIGNED PRIMARY KEY,
    event_name VARCHAR(255) NOT NULL,
    event_year CHAR(4) NOT NULL,
    event_theme VARCHAR(255) NOT NULL,
    event_abbr VARCHAR(50) NOT NULL
);

INSERT INTO event_settings (id, event_name, event_year, event_theme, event_abbr)
VALUES (1, 'Youth On A Mission Congress (YOMCON)', '2026', 'A GENERATION ON FIRE FOR GOD', 'YOMCON')
ON DUPLICATE KEY UPDATE id = VALUES(id);

INSERT INTO events (name, event_abbr, event_year, theme, status, is_current)
SELECT s.event_name, s.event_abbr, s.event_year, s.event_theme, 'open', 1
FROM event_settings s
WHERE s.id = 1
  AND NOT EXISTS (SELECT 1 FROM events);

SET @add_event_id_column = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE registrants ADD COLUMN event_id INT UNSIGNED NULL',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'registrants'
      AND COLUMN_NAME = 'event_id'
);
PREPARE event_id_column_stmt FROM @add_event_id_column;
EXECUTE event_id_column_stmt;
DEALLOCATE PREPARE event_id_column_stmt;

INSERT IGNORE INTO events (name, event_abbr, event_year, theme, status, is_current)
SELECT DISTINCT
    CASE LOWER(COALESCE(NULLIF(r.event, ''), 'LEGACY'))
        WHEN 'yomcon' THEN 'Youth On A Mission Congress (YOMCON)'
        WHEN 'quarrysite' THEN 'Quarry Site'
        WHEN 'ccr' THEN 'Christian Couples Retreat (CCR)'
        ELSE COALESCE(NULLIF(r.event, ''), 'Legacy event')
    END AS name,
    COALESCE(NULLIF(r.event, ''), 'LEGACY') AS event_abbr,
    COALESCE(NULLIF(r.year, ''), '0000') AS event_year,
    '',
    'archived',
    0
FROM registrants r
WHERE r.event_id IS NULL
  AND NOT EXISTS (
      SELECT 1
      FROM events existing
      WHERE CONVERT(existing.event_abbr USING utf8mb4) COLLATE utf8mb4_general_ci
              = CONVERT(COALESCE(NULLIF(r.event, ''), 'LEGACY') USING utf8mb4) COLLATE utf8mb4_general_ci
        AND CONVERT(existing.event_year USING utf8mb4) COLLATE utf8mb4_general_ci
              = CONVERT(COALESCE(NULLIF(r.year, ''), '0000') USING utf8mb4) COLLATE utf8mb4_general_ci
  );

SET @drop_legacy_email_unique = (
    SELECT IF(
        COUNT(*) > 0,
        CONCAT('ALTER TABLE registrants DROP INDEX `', MAX(INDEX_NAME), '`'),
        'SELECT 1'
    )
    FROM (
        SELECT INDEX_NAME
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'registrants'
          AND NON_UNIQUE = 0
        GROUP BY INDEX_NAME
        HAVING COUNT(*) = 1 AND MAX(COLUMN_NAME = 'email') = 1
    ) email_indexes
);
PREPARE drop_email_index_stmt FROM @drop_legacy_email_unique;
EXECUTE drop_email_index_stmt;
DEALLOCATE PREPARE drop_email_index_stmt;

SET @add_event_email_unique = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE registrants ADD UNIQUE KEY unique_event_email (event_id, email)',
        'SELECT 1'
    )
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'registrants'
      AND INDEX_NAME = 'unique_event_email'
);
PREPARE add_event_email_index_stmt FROM @add_event_email_unique;
EXECUTE add_event_email_index_stmt;
DEALLOCATE PREPARE add_event_email_index_stmt;

UPDATE registrants r
JOIN events e
  ON CONVERT(e.event_abbr USING utf8mb4) COLLATE utf8mb4_general_ci
       = CONVERT(COALESCE(NULLIF(r.event, ''), 'LEGACY') USING utf8mb4) COLLATE utf8mb4_general_ci
 AND CONVERT(e.event_year USING utf8mb4) COLLATE utf8mb4_general_ci
       = CONVERT(COALESCE(NULLIF(r.year, ''), '0000') USING utf8mb4) COLLATE utf8mb4_general_ci
SET r.event_id = e.id
WHERE r.event_id IS NULL;

SET @add_registrant_event_fk = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE registrants ADD CONSTRAINT fk_registrants_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE SET NULL',
        'SELECT 1'
    )
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'registrants'
      AND CONSTRAINT_NAME = 'fk_registrants_event'
      AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
PREPARE registrant_event_fk_stmt FROM @add_registrant_event_fk;
EXECUTE registrant_event_fk_stmt;
DEALLOCATE PREPARE registrant_event_fk_stmt;
