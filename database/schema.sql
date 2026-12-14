-- Courier Ledger database (MySQL / MariaDB).
-- Importing this file DROPS and recreates the tables.
CREATE DATABASE IF NOT EXISTS courier_ledger CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE courier_ledger;

DROP TABLE IF EXISTS costs;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS cost_categories;
DROP TABLE IF EXISTS platforms;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(80)  NOT NULL,
    email         VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('courier', 'manager') NOT NULL DEFAULT 'courier',
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE platforms (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(30) NOT NULL UNIQUE,
    bonus_label VARCHAR(40) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE orders (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    platform_id  INT UNSIGNED NOT NULL,
    delivered_at DATETIME     NOT NULL,
    duration_min SMALLINT UNSIGNED NOT NULL,
    distance_km  DECIMAL(5,2) NOT NULL,
    area         VARCHAR(60)  NOT NULL,
    base_pay     DECIMAL(7,2) NOT NULL,
    bonus        DECIMAL(7,2) NOT NULL DEFAULT 0,
    tip          DECIMAL(7,2) NOT NULL DEFAULT 0,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_orders_platform FOREIGN KEY (platform_id) REFERENCES platforms(id) ON DELETE RESTRICT,
    CONSTRAINT chk_orders_duration CHECK (duration_min BETWEEN 1 AND 600),
    CONSTRAINT chk_orders_money CHECK (distance_km >= 0 AND base_pay >= 0 AND bonus >= 0 AND tip >= 0),
    INDEX idx_orders_user_date (user_id, delivered_at)
) ENGINE=InnoDB;

CREATE TABLE cost_categories (
    id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(40) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE costs (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    spent_on    DATE         NOT NULL,
    amount      DECIMAL(7,2) NOT NULL,
    note        VARCHAR(120) NOT NULL DEFAULT '',
    CONSTRAINT fk_costs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_costs_category FOREIGN KEY (category_id) REFERENCES cost_categories(id) ON DELETE RESTRICT,
    CONSTRAINT chk_costs_amount CHECK (amount > 0),
    INDEX idx_costs_user_date (user_id, spent_on)
) ENGINE=InnoDB;

INSERT INTO platforms (name, bonus_label) VALUES ('Wolt', 'Distance bonus'), ('Bolt', 'Surge bonus');
INSERT INTO cost_categories (name) VALUES ('Bike rental'), ('Phone and data'), ('Repairs'), ('Other');
