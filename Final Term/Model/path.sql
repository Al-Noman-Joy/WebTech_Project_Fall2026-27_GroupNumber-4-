CREATE DATABASE IF NOT EXISTS foodloop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE foodloop;

-- Each account belongs to one of the four portals.
CREATE TABLE IF NOT EXISTS roles (
    role_name VARCHAR(20) PRIMARY KEY,
    display_name VARCHAR(30) NOT NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO roles (role_name, display_name) VALUES
    ('admin', 'Admin'),
    ('donor', 'Donor'),
    ('receiver', 'Receiver'),
    ('volunteer', 'Volunteer');

-- All four roles share this one account table and one unique username list.
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(70) NOT NULL,
    phone VARCHAR(16) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    username VARCHAR(20) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL,
    status ENUM('pending','approved','rejected','suspended') NOT NULL DEFAULT 'pending',
    area VARCHAR(35) NOT NULL DEFAULT '',
    address VARCHAR(200) NOT NULL DEFAULT '',
    gender VARCHAR(20) NOT NULL DEFAULT '',
    extra VARCHAR(100) NOT NULL DEFAULT '',
    session_version INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_user_role FOREIGN KEY (role) REFERENCES roles(role_name),
    INDEX (status,role)
) ENGINE=InnoDB;

-- Remove the old single-admin limit without deleting any user records.
SET @old_admin_slot = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'admin_slot'
);
SET @admin_upgrade = IF(@old_admin_slot > 0,
    'ALTER TABLE users DROP COLUMN admin_slot',
    'SET @old_admin_slot = 0');
PREPARE upgrade_admin FROM @admin_upgrade;
EXECUTE upgrade_admin;
DEALLOCATE PREPARE upgrade_admin;

-- Earlier FoodLoop versions stored the same role names in an ENUM.
-- Upgrade that column only if the role foreign key is missing.
SET @role_link = (
    SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'role' AND REFERENCED_TABLE_NAME = 'roles'
);
SET @upgrade = IF(@role_link = 0,
    'ALTER TABLE users MODIFY role VARCHAR(20) NOT NULL, ADD CONSTRAINT fk_user_role FOREIGN KEY (role) REFERENCES roles(role_name)',
    'SET @role_link = 1');
PREPARE upgrade_foodloop FROM @upgrade;
EXECUTE upgrade_foodloop;
DEALLOCATE PREPARE upgrade_foodloop;

-- A donation always has a donor. A receiver and volunteer join later.
CREATE TABLE IF NOT EXISTS donations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    donor_id INT UNSIGNED NOT NULL,
    title VARCHAR(90) NOT NULL,
    category VARCHAR(30) NOT NULL,
    quantity SMALLINT UNSIGNED NOT NULL,
    area VARCHAR(35) NOT NULL,
    pickup_address VARCHAR(200) NOT NULL,
    deadline DATETIME NOT NULL,
    notes VARCHAR(400) NOT NULL DEFAULT '',
    status ENUM('available','requested','approved','assigned','in_transit','completed','cancelled') NOT NULL DEFAULT 'available',
    receiver_id INT UNSIGNED NULL,
    delivery_address VARCHAR(200) NULL,
    volunteer_id INT UNSIGNED NULL,
    method ENUM('pickup','delivery') NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME NULL,
    CONSTRAINT fk_donation_donor FOREIGN KEY (donor_id) REFERENCES users(id),
    CONSTRAINT fk_donation_receiver FOREIGN KEY (receiver_id) REFERENCES users(id),
    CONSTRAINT fk_donation_volunteer FOREIGN KEY (volunteer_id) REFERENCES users(id),
    INDEX (status,deadline,area)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    event VARCHAR(50) NOT NULL,
    donation_id INT UNSIGNED NULL,
    member_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_activity_member FOREIGN KEY (member_id) REFERENCES users(id),
    CONSTRAINT fk_activity_donation FOREIGN KEY (donation_id) REFERENCES donations(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS remember_tokens (
    digest CHAR(64) PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    expires_at DATETIME NOT NULL,
    CONSTRAINT fk_token_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    attempt_key CHAR(64) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (attempt_key,created_at)
) ENGINE=InnoDB;
