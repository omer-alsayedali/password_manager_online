-- ============================================================
-- Password Manager Database Schema
-- University Semester Project
-- ============================================================
-- Run this file in phpMyAdmin or MySQL CLI:
--   mysql -u root -p < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS password_manager
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE password_manager;

-- ============================================================
-- TABLE: users
-- Stores registered user accounts.
-- Master password is hashed with bcrypt (via PHP password_hash).
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,          -- bcrypt hash
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
                               ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_email    (email),
    INDEX idx_username (username)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: password_entries
-- Each row is one saved credential belonging to a user.
-- `encrypted_password` is AES-256-CBC ciphertext (base64).
-- `iv`                 is the random IV used for that entry.
-- ============================================================
CREATE TABLE IF NOT EXISTS password_entries (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id            INT UNSIGNED NOT NULL,
    site_name          VARCHAR(150) NOT NULL,
    site_url           VARCHAR(500)          DEFAULT NULL,
    username_field     VARCHAR(150)          DEFAULT NULL,  -- login username for that site
    encrypted_password TEXT         NOT NULL,               -- AES-256-CBC, base64-encoded
    iv                 VARCHAR(64)  NOT NULL,               -- base64-encoded IV
    notes              TEXT                  DEFAULT NULL,
    category           VARCHAR(50)           DEFAULT 'General',
    strength_score     TINYINT UNSIGNED      DEFAULT 0,     -- 0-4  (0=Very Weak … 4=Very Strong)
    created_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
                                    ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_pe_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,

    INDEX idx_pe_user     (user_id),
    INDEX idx_pe_site     (site_name),
    INDEX idx_pe_category (category)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: audit_log  (optional bonus – tracks key actions)
-- ============================================================
CREATE TABLE IF NOT EXISTS audit_log (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    action     VARCHAR(50)  NOT NULL,   -- e.g. LOGIN, ADD_ENTRY, DELETE_ENTRY
    detail     VARCHAR(255)             DEFAULT NULL,
    ip_address VARCHAR(45)              DEFAULT NULL,
    created_at TIMESTAMP    NOT NULL    DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_al_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,

    INDEX idx_al_user   (user_id),
    INDEX idx_al_action (action)
) ENGINE=InnoDB;

-- ============================================================
-- ERD Description (textual)
-- ============================================================
-- users (1) ──< (N) password_entries
--   users.id  PK
--   password_entries.user_id  FK → users.id
--
-- users (1) ──< (N) audit_log
--   audit_log.user_id  FK → users.id
--
-- Relationships:
--  • One user can own many password entries (cascade delete).
--  • One user can generate many audit log records (cascade delete).
-- ============================================================

-- ============================================================
-- UML Use-Case Summary (textual)
-- ============================================================
-- Actor: Guest
--   UC-01  Register account
--   UC-02  Log in
--
-- Actor: Authenticated User (extends Guest)
--   UC-03  View dashboard (password list + stats)
--   UC-04  Add password entry
--   UC-05  Edit password entry
--   UC-06  Delete password entry
--   UC-07  Search / filter entries
--   UC-08  Reveal / copy password
--   UC-09  Generate random password
--   UC-10  View password strength meter
--   UC-11  Log out
-- ============================================================
