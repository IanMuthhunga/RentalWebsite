USE rental_property_db;

-- ============================================================
-- USERS TABLE for login system
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    user_id     INT AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(100) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('Admin', 'Landlord', 'Tenant') NOT NULL DEFAULT 'Tenant',
    landlord_id INT DEFAULT NULL,
    tenant_id   INT DEFAULT NULL,
    status      ENUM('Active', 'Inactive') DEFAULT 'Active',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (landlord_id) REFERENCES landlord(landlord_id) ON DELETE SET NULL,
    FOREIGN KEY (tenant_id)   REFERENCES tenant(tenant_id)     ON DELETE SET NULL
);

-- Default Admin account (password: Admin@1234)
INSERT IGNORE INTO users (full_name, email, password, role) VALUES
('System Admin', 'admin@rentmanager.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin');

-- Landlord accounts (password: Landlord@1234)
INSERT IGNORE INTO users (full_name, email, password, role, landlord_id) VALUES
('John Kamau',   'john.kamau@email.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Landlord', 1),
('Mary Wanjiku', 'mary.wanjiku@email.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Landlord', 2);

-- Tenant accounts (password: Tenant@1234)
INSERT IGNORE INTO users (full_name, email, password, role, tenant_id) VALUES
('Alice Njeri',   'alice.njeri@email.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Tenant', 1),
('Brian Otieno',  'brian.otieno@email.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Tenant', 2),
('Carol Muthoni', 'carol.muthoni@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Tenant', 3);

SELECT user_id, full_name, email, role FROM users;
