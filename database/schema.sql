-- ============================================================
--  CFNM — Asset Lifecycle & Management System
--  Database Schema  |  MariaDB 10.4+
-- ============================================================

CREATE DATABASE IF NOT EXISTS cfnm
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE cfnm;

-- ------------------------------------------------------------
-- rooms
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rooms (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)  NOT NULL,
    floor       VARCHAR(50)   NOT NULL,
    description TEXT,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- port_types
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS port_types (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(80)   NOT NULL UNIQUE,
    description TEXT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- equipment
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS equipment (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    unit_name     VARCHAR(150)  NOT NULL,
    brand         VARCHAR(100)  NOT NULL,
    description   TEXT,
    port_type_id  INT           NULL,
    qr_code_path  VARCHAR(500)  NULL,
    qr_hash       VARCHAR(64)   NOT NULL UNIQUE,
    is_active     TINYINT(1)    NOT NULL DEFAULT 1,
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (port_type_id) REFERENCES port_types(id) ON DELETE SET NULL,
    INDEX idx_equipment_active    (is_active),
    INDEX idx_equipment_unit_name (unit_name)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- rack_slots
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rack_slots (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    room_id      INT NOT NULL,
    rack_id      VARCHAR(20) NOT NULL,
    slot_number  TINYINT UNSIGNED NOT NULL,
    equipment_id INT NULL,
    assigned_at  DATETIME NULL,
    UNIQUE KEY uq_rack_slot (room_id, rack_id, slot_number),
    FOREIGN KEY (room_id)      REFERENCES rooms(id)     ON DELETE CASCADE,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE SET NULL,
    INDEX idx_rack_slots_equipment (equipment_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- inventory_log
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS inventory_log (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    quantity     SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    port_count   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    room_id      INT NULL,
    rack_slot    VARCHAR(30) NULL,
    logged_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    logged_by    VARCHAR(100) NULL,
    notes        TEXT NULL,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id)      REFERENCES rooms(id)     ON DELETE SET NULL,
    INDEX idx_inventory_equipment (equipment_id),
    INDEX idx_inventory_logged_at (logged_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- activity_log
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS activity_log (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id  INT NULL,
    action_type   ENUM('add','delete','rename','update') NOT NULL,
    old_value     JSON NULL,
    new_value     JSON NULL,
    performed_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    performed_by  VARCHAR(100) NULL,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE SET NULL,
    INDEX idx_activity_equipment (equipment_id),
    INDEX idx_activity_action    (action_type),
    INDEX idx_activity_performed (performed_at)
) ENGINE=InnoDB;

-- ============================================================
--  Seed Data
-- ============================================================

INSERT IGNORE INTO rooms (name, floor, description) VALUES
('Server Room A', 'Ground', 'Primary data center room'),
('Server Room B', 'Ground', 'Secondary / DR room'),
('NOC',           '1st',    'Network Operations Center');

INSERT IGNORE INTO port_types (name, description) VALUES
('RJ45',    'Standard Ethernet copper port'),
('SFP',     'Small Form-factor Pluggable (fiber/copper)'),
('SFP+',    '10G SFP+ port'),
('QSFP',    '40G quad small form-factor pluggable'),
('USB-A',   'USB Type-A'),
('Console', 'Serial/console management port');

-- Seed rack slots for Room 1, RACK-A (12 slots) and RACK-B (12 slots)
INSERT IGNORE INTO rack_slots (room_id, rack_id, slot_number) VALUES
(1,'RACK-A',1),(1,'RACK-A',2),(1,'RACK-A',3),(1,'RACK-A',4),
(1,'RACK-A',5),(1,'RACK-A',6),(1,'RACK-A',7),(1,'RACK-A',8),
(1,'RACK-A',9),(1,'RACK-A',10),(1,'RACK-A',11),(1,'RACK-A',12),
(1,'RACK-B',1),(1,'RACK-B',2),(1,'RACK-B',3),(1,'RACK-B',4),
(1,'RACK-B',5),(1,'RACK-B',6),(1,'RACK-B',7),(1,'RACK-B',8),
(1,'RACK-B',9),(1,'RACK-B',10),(1,'RACK-B',11),(1,'RACK-B',12),
(2,'RACK-A',1),(2,'RACK-A',2),(2,'RACK-A',3),(2,'RACK-A',4),
(2,'RACK-A',5),(2,'RACK-A',6),(2,'RACK-A',7),(2,'RACK-A',8);
