-- Run after importing bilpims_original_2024.sql (or bilpims_schema.sql for an empty setup).
-- Adds what the current code needs that the 2024 database did not have.

-- Repair status (Completed / On going / Pending)
ALTER TABLE repair_records
    ADD COLUMN IF NOT EXISTS status VARCHAR(20) NOT NULL DEFAULT 'Pending';

-- Admin and committee accounts (these used to be stored in Firebase)
CREATE TABLE IF NOT EXISTS users (
    uid            CHAR(32)     NOT NULL PRIMARY KEY,
    email          VARCHAR(255) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    first_name     VARCHAR(100) NOT NULL DEFAULT '',
    last_name      VARCHAR(100) NOT NULL DEFAULT '',
    role           VARCHAR(50)  NOT NULL DEFAULT '',
    contact_number VARCHAR(50)  NOT NULL DEFAULT '',
    email_verified VARCHAR(20)  NOT NULL DEFAULT 'not yet verified',
    photo_url      VARCHAR(255) NOT NULL DEFAULT '',
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
