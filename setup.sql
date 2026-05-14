-- ============================================================
-- setup.sql — MeToAI | MySQL Database Setup
-- Run this once before starting the application
-- ============================================================

-- Create database
CREATE DATABASE IF NOT EXISTS metoai_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE metoai_db;

-- Users table (stores registration credentials)
CREATE TABLE IF NOT EXISTS users (
    id         INT          AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(120) NOT NULL,
    email      VARCHAR(180) NOT NULL UNIQUE,
    username   VARCHAR(60)  NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    created_at DATETIME     DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Index for fast login lookups
CREATE INDEX IF NOT EXISTS idx_email    ON users(email);
CREATE INDEX IF NOT EXISTS idx_username ON users(username);

-- Verify
SELECT 'Database and tables created successfully.' AS status;
