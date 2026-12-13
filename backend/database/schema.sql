CREATE DATABASE IF NOT EXISTS finmanager_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE finmanager_db;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(120) NOT NULL,
 username VARCHAR(60) NOT NULL UNIQUE,
 email VARCHAR(190) NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 auth_version INT UNSIGNED NOT NULL DEFAULT 0,
 role ENUM('Admin','Staff') NOT NULL DEFAULT 'Staff',
 status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS password_reset_tokens (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 ip_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 expires_at DATETIME NOT NULL,
 used_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_password_reset_user_created(user_id,created_at),
 INDEX idx_password_reset_ip_created(ip_hash,created_at),
 INDEX idx_password_reset_expiry(expires_at),
 CONSTRAINT fk_password_reset_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS password_reset_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NULL,
 ip_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_password_reset_request_ip(ip_hash,created_at),
 INDEX idx_password_reset_request_user(user_id,created_at),
 CONSTRAINT fk_password_reset_request_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS business_settings (
 id TINYINT UNSIGNED PRIMARY KEY DEFAULT 1,
 business_name VARCHAR(150) NOT NULL DEFAULT 'Mr X Business Store', phone_number VARCHAR(40) NULL,
 address VARCHAR(255) NULL, currency CHAR(3) NOT NULL DEFAULT 'TZS', updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS customers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, customer_name VARCHAR(120) NOT NULL,
 phone_number VARCHAR(40) NOT NULL, address VARCHAR(255) NULL, status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_customers_name(customer_name), INDEX idx_customers_status(status)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS suppliers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, supplier_name VARCHAR(120) NOT NULL,
 phone_number VARCHAR(40) NOT NULL, address VARCHAR(255) NULL, description VARCHAR(500) NULL,
 status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active', created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_suppliers_name(supplier_name), INDEX idx_suppliers_status(status)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS sales (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, sale_number VARCHAR(40) NOT NULL UNIQUE,
 customer_id BIGINT UNSIGNED NULL, sale_date DATE NOT NULL, payment_type ENUM('Cash','Credit','Partial') NOT NULL,
 subtotal DECIMAL(15,2) NOT NULL, discount DECIMAL(15,2) NOT NULL DEFAULT 0, grand_total DECIMAL(15,2) NOT NULL,
 notes VARCHAR(500) NULL, created_by BIGINT UNSIGNED NOT NULL, idempotency_key VARCHAR(100) NULL UNIQUE,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_sales_date(sale_date), INDEX idx_sales_customer(customer_id),
 CONSTRAINT fk_sales_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
 CONSTRAINT fk_sales_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS sale_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, sale_id BIGINT UNSIGNED NOT NULL, item_name VARCHAR(180) NOT NULL,
 quantity DECIMAL(12,3) NOT NULL, unit_price DECIMAL(15,2) NOT NULL, subtotal DECIMAL(15,2) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_sale_items_sale(sale_id),
 CONSTRAINT fk_sale_items_sale FOREIGN KEY(sale_id) REFERENCES sales(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS customer_debts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, customer_id BIGINT UNSIGNED NOT NULL, sale_id BIGINT UNSIGNED NOT NULL UNIQUE,
 original_amount DECIMAL(15,2) NOT NULL, due_date DATE NULL, notes VARCHAR(500) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_customer_debts_customer(customer_id), INDEX idx_customer_debts_due(due_date),
 CONSTRAINT fk_customer_debts_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
 CONSTRAINT fk_customer_debts_sale FOREIGN KEY(sale_id) REFERENCES sales(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS customer_debt_payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, customer_debt_id BIGINT UNSIGNED NOT NULL, amount_paid DECIMAL(15,2) NOT NULL,
 payment_date DATE NOT NULL, payment_method ENUM('Cash','Bank Transfer','Mobile Money') NOT NULL,
 reference_number VARCHAR(100) NULL, notes VARCHAR(500) NULL, received_by BIGINT UNSIGNED NOT NULL,
 idempotency_key VARCHAR(100) NULL UNIQUE, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_cdp_debt_date(customer_debt_id,payment_date),
 CONSTRAINT fk_cdp_debt FOREIGN KEY(customer_debt_id) REFERENCES customer_debts(id) ON DELETE RESTRICT,
 CONSTRAINT fk_cdp_user FOREIGN KEY(received_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS supplier_debts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, supplier_id BIGINT UNSIGNED NOT NULL,
 reference_number VARCHAR(100) NULL, description VARCHAR(255) NOT NULL, original_amount DECIMAL(15,2) NOT NULL,
 debt_date DATE NOT NULL, due_date DATE NULL, notes VARCHAR(500) NULL, created_by BIGINT UNSIGNED NOT NULL, idempotency_key VARCHAR(100) NULL UNIQUE,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_supplier_debts_supplier(supplier_id), INDEX idx_supplier_debts_due(due_date),
 CONSTRAINT fk_supplier_debts_supplier FOREIGN KEY(supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT,
 CONSTRAINT fk_supplier_debts_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS supplier_debt_payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, supplier_debt_id BIGINT UNSIGNED NOT NULL, amount_paid DECIMAL(15,2) NOT NULL,
 payment_date DATE NOT NULL, payment_method ENUM('Cash','Bank Transfer','Mobile Money') NOT NULL,
 reference_number VARCHAR(100) NULL, notes VARCHAR(500) NULL, paid_by BIGINT UNSIGNED NOT NULL,
 idempotency_key VARCHAR(100) NULL UNIQUE, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_sdp_debt_date(supplier_debt_id,payment_date),
 CONSTRAINT fk_sdp_debt FOREIGN KEY(supplier_debt_id) REFERENCES supplier_debts(id) ON DELETE RESTRICT,
 CONSTRAINT fk_sdp_user FOREIGN KEY(paid_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS audit_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NULL, action VARCHAR(80) NOT NULL,
 module VARCHAR(50) NOT NULL, record_id BIGINT UNSIGNED NULL, description VARCHAR(500) NOT NULL,
 ip_address VARCHAR(45) NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_audit_module_date(module,created_at), INDEX idx_audit_user_date(user_id,created_at),
 CONSTRAINT fk_audit_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS login_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, identity_hash CHAR(64) NOT NULL, attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_login_attempts_identity_time(identity_hash,attempted_at)
) ENGINE=InnoDB;
INSERT INTO business_settings(id,business_name,currency) VALUES(1,'Mr X Business Store','TZS') ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id);
