CREATE DATABASE IF NOT EXISTS satit_it_borrow
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE satit_it_borrow;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(150) NOT NULL,
    username VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO admins (fullname, username, password_hash, role)
SELECT 'ผู้ดูแลระบบ', 'admin', '$2y$10$1sglzsvJaRSKOBAoEZbVkeqz8eaJuW1AMSkan5gmRv0My2QawoNDi', 'admin'
WHERE NOT EXISTS (SELECT 1 FROM admins WHERE username = 'admin');

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(150) NOT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS equipment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_name VARCHAR(200) NOT NULL,
    category_id INT NULL,
    total_qty INT NOT NULL DEFAULT 0,
    available_qty INT NOT NULL DEFAULT 0,
    borrowed_qty INT NOT NULL DEFAULT 0,
    damaged_qty INT NOT NULL DEFAULT 0,
    unit VARCHAR(50) NOT NULL DEFAULT 'ชิ้น',
    image_path VARCHAR(255) NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    note TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    INDEX idx_equipment_status (status),
    CONSTRAINT fk_equipment_category
        FOREIGN KEY (category_id) REFERENCES categories(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS borrow_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_no VARCHAR(50) NOT NULL UNIQUE,
    borrower_name VARCHAR(150) NOT NULL,
    borrower_phone VARCHAR(50) NOT NULL,
    borrower_department VARCHAR(150) NULL,
    borrow_date DATE NOT NULL,
    due_date DATE NOT NULL,
    use_location VARCHAR(200) NULL,
    purpose TEXT NOT NULL,
    status ENUM('pending','approved','rejected','borrowed','returned','cancelled') NOT NULL DEFAULT 'pending',
    approved_by INT NULL,
    approved_at DATETIME NULL,
    rejected_by INT NULL,
    rejected_at DATETIME NULL,
    reject_reason TEXT NULL,
    issued_by INT NULL,
    issued_at DATETIME NULL,
    returned_by INT NULL,
    returned_at DATETIME NULL,
    return_note TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    INDEX idx_request_lookup (request_no, borrower_phone),
    INDEX idx_request_status (status),
    CONSTRAINT fk_request_approved_by FOREIGN KEY (approved_by) REFERENCES admins(id) ON DELETE SET NULL,
    CONSTRAINT fk_request_rejected_by FOREIGN KEY (rejected_by) REFERENCES admins(id) ON DELETE SET NULL,
    CONSTRAINT fk_request_issued_by FOREIGN KEY (issued_by) REFERENCES admins(id) ON DELETE SET NULL,
    CONSTRAINT fk_request_returned_by FOREIGN KEY (returned_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS borrow_departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    option_name VARCHAR(150) NOT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    UNIQUE KEY uq_borrow_departments_name (option_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS borrow_locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    option_name VARCHAR(200) NOT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    UNIQUE KEY uq_borrow_locations_name (option_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS borrow_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    borrow_request_id INT NOT NULL,
    equipment_id INT NOT NULL,
    qty INT NOT NULL DEFAULT 1,
    returned_qty INT NOT NULL DEFAULT 0,
    note TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_borrow_items_request (borrow_request_id),
    CONSTRAINT fk_borrow_items_request
        FOREIGN KEY (borrow_request_id) REFERENCES borrow_requests(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_borrow_items_equipment
        FOREIGN KEY (equipment_id) REFERENCES equipment(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    borrow_request_id INT NULL,
    action ENUM('issue','return','adjust','damage','repair') NOT NULL,
    qty INT NOT NULL,
    before_available_qty INT NOT NULL,
    after_available_qty INT NOT NULL,
    note TEXT NULL,
    created_by INT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_stock_logs_equipment (equipment_id),
    CONSTRAINT fk_stock_logs_equipment FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE RESTRICT,
    CONSTRAINT fk_stock_logs_request FOREIGN KEY (borrow_request_id) REFERENCES borrow_requests(id) ON DELETE SET NULL,
    CONSTRAINT fk_stock_logs_admin FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NULL,
    borrow_request_id INT NULL,
    equipment_id INT NULL,
    action VARCHAR(100) NOT NULL,
    detail TEXT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_action (action),
    INDEX idx_audit_created_at (created_at),
    CONSTRAINT fk_audit_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL,
    CONSTRAINT fk_audit_request FOREIGN KEY (borrow_request_id) REFERENCES borrow_requests(id) ON DELETE SET NULL,
    CONSTRAINT fk_audit_equipment FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS request_checklists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    borrow_request_id INT NOT NULL,
    checklist_type ENUM('issue','return') NOT NULL,
    item_key VARCHAR(100) NOT NULL,
    item_label VARCHAR(200) NOT NULL,
    is_checked TINYINT(1) NOT NULL DEFAULT 0,
    checked_by INT NULL,
    checked_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_request_checklist (borrow_request_id, checklist_type, item_key),
    CONSTRAINT fk_checklist_request FOREIGN KEY (borrow_request_id) REFERENCES borrow_requests(id) ON DELETE CASCADE,
    CONSTRAINT fk_checklist_admin FOREIGN KEY (checked_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS request_signatures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    borrow_request_id INT NOT NULL,
    signature_type ENUM('issue','return') NOT NULL,
    signature_data MEDIUMTEXT NOT NULL,
    signed_by_name VARCHAR(150) NULL,
    created_by INT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_request_signature (borrow_request_id, signature_type),
    CONSTRAINT fk_signature_request FOREIGN KEY (borrow_request_id) REFERENCES borrow_requests(id) ON DELETE CASCADE,
    CONSTRAINT fk_signature_admin FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notification_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    channel VARCHAR(50) NOT NULL DEFAULT 'telegram',
    event_type VARCHAR(100) NOT NULL,
    borrow_request_id INT NULL,
    recipient VARCHAR(150) NULL,
    message TEXT NOT NULL,
    status ENUM('success','failed','skipped') NOT NULL DEFAULT 'skipped',
    response TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notification_event (event_type),
    INDEX idx_notification_status (status),
    CONSTRAINT fk_notification_request FOREIGN KEY (borrow_request_id) REFERENCES borrow_requests(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO categories (category_name)
SELECT 'Projector' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE category_name = 'Projector');
INSERT INTO categories (category_name)
SELECT 'Cable' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE category_name = 'Cable');
INSERT INTO categories (category_name)
SELECT 'Audio' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE category_name = 'Audio');

INSERT INTO equipment (equipment_name, category_id, total_qty, available_qty, unit)
SELECT 'Projector', (SELECT id FROM categories WHERE category_name = 'Projector' LIMIT 1), 3, 3, 'เครื่อง'
WHERE NOT EXISTS (SELECT 1 FROM equipment WHERE equipment_name = 'Projector');

INSERT INTO equipment (equipment_name, category_id, total_qty, available_qty, unit)
SELECT 'สาย HDMI', (SELECT id FROM categories WHERE category_name = 'Cable' LIMIT 1), 10, 10, 'เส้น'
WHERE NOT EXISTS (SELECT 1 FROM equipment WHERE equipment_name = 'สาย HDMI');

INSERT INTO equipment (equipment_name, category_id, total_qty, available_qty, unit)
SELECT 'ไมค์ลอย', (SELECT id FROM categories WHERE category_name = 'Audio' LIMIT 1), 6, 6, 'ชุด'
WHERE NOT EXISTS (SELECT 1 FROM equipment WHERE equipment_name = 'ไมค์ลอย');
