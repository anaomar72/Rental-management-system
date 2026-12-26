-- For a database that was made before the "Forgot password" pages existed.
-- It only adds one new table. It does not change or delete anything else, and is safe to run twice.
-- A new installation does not need this file: schema.sql already has the table.

USE rental_management;

CREATE TABLE IF NOT EXISTS password_resets (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NOT NULL,
    requested_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    code_hash       VARCHAR(255) NULL,                -- never the real code; NULL until an admin creates one
    code_expires_at DATETIME NULL,
    failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,

    PRIMARY KEY (id),
    UNIQUE KEY uq_resets_user (user_id),              -- one open request for each account
    CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;
