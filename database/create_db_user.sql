-- Least-privilege account for the application: data access only, no DROP / ALTER / GRANT.
-- Change the password here and in config/config.php.
CREATE USER IF NOT EXISTS 'courier_app'@'localhost' IDENTIFIED BY 'change-this-password';
GRANT SELECT, INSERT, UPDATE, DELETE ON courier_ledger.* TO 'courier_app'@'localhost';
