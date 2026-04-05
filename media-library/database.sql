-- ============================================================
-- Media Library Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS media_library CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE media_library;

-- ============================================================
-- Admin Users Table
-- ============================================================
CREATE TABLE IF NOT EXISTS admin_users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(100) NOT NULL UNIQUE,
    email       VARCHAR(255) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,         -- bcrypt hash
    full_name   VARCHAR(255) NOT NULL,
    role        ENUM('super_admin', 'admin') NOT NULL DEFAULT 'admin',
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    last_login  DATETIME DEFAULT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- Folders Table (supports unlimited nesting via parent_id)
-- ============================================================
CREATE TABLE IF NOT EXISTS folders (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(255) NOT NULL,
    slug        VARCHAR(255) NOT NULL,
    parent_id   INT DEFAULT NULL,              -- NULL = root folder
    description TEXT DEFAULT NULL,
    sort_order  INT NOT NULL DEFAULT 0,
    created_by  INT NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id)  REFERENCES folders(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE RESTRICT,
    INDEX idx_parent_id (parent_id),
    INDEX idx_slug (slug)
) ENGINE=InnoDB;

-- ============================================================
-- Files Table
-- ============================================================
CREATE TABLE IF NOT EXISTS files (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    folder_id       INT NOT NULL,
    original_name   VARCHAR(500) NOT NULL,
    stored_name     VARCHAR(500) NOT NULL,     -- UUID-based filename on disk
    file_path       VARCHAR(1000) NOT NULL,    -- relative path from uploads root
    file_type       ENUM('video', 'image', 'pdf', 'document', 'other') NOT NULL,
    mime_type       VARCHAR(255) NOT NULL,
    file_size       BIGINT NOT NULL DEFAULT 0, -- bytes
    duration        INT DEFAULT NULL,          -- seconds (for videos)
    thumbnail       VARCHAR(500) DEFAULT NULL, -- optional thumbnail path
    title           VARCHAR(500) DEFAULT NULL, -- optional display title
    description     TEXT DEFAULT NULL,
    download_count  INT NOT NULL DEFAULT 0,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    uploaded_by     INT NOT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (folder_id)   REFERENCES folders(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES admin_users(id) ON DELETE RESTRICT,
    INDEX idx_folder_id (folder_id),
    INDEX idx_file_type (file_type),
    INDEX idx_original_name (original_name(191))
) ENGINE=InnoDB;

-- ============================================================
-- Activity Log (optional audit trail)
-- ============================================================
CREATE TABLE IF NOT EXISTS activity_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    admin_id    INT DEFAULT NULL,
    action      VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50) DEFAULT NULL,
    entity_id   INT DEFAULT NULL,
    details     TEXT DEFAULT NULL,
    ip_address  VARCHAR(45) DEFAULT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- Default Admin User
-- Password: Admin@1234  (bcrypt hash below)
-- CHANGE THIS IMMEDIATELY after setup!
-- ============================================================
INSERT INTO admin_users (username, email, password, full_name, role)
VALUES (
    'admin',
    'admin@medialibrary.com',
    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- Admin@1234
    'System Administrator',
    'super_admin'
);

-- ============================================================
-- Sample Folder Structure
-- ============================================================
INSERT INTO folders (name, slug, parent_id, created_by) VALUES
('PPE', 'ppe', NULL, 1),
('Mathematics', 'mathematics', NULL, 1),
('Science', 'science', NULL, 1);

INSERT INTO folders (name, slug, parent_id, created_by) VALUES
('PPE Module 1', 'ppe-module-1', 1, 1),
('PPE Module 2', 'ppe-module-2', 1, 1),
('Algebra', 'algebra', 2, 1),
('Geometry', 'geometry', 2, 1);
