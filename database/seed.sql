-- database/seed.sql

START TRANSACTION;

-- Default Settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('enable_billing_periods', '1'),
('enable_charges_module', '1'),
('enable_reports', '1'),
('enable_csv_import_export', '1'),
('enable_dashboard_charts', '1'),
('billing_period_mode', 'monthly');

-- Default Cash Registers
INSERT INTO `cash_registers` (`id`, `name`, `location`, `active`) VALUES
(1, 'Caja Principal', 'Oficina Central', 1),
(2, 'Caja 2', 'Ventanilla 2', 1);

-- Default Admin User (password: admin123)
-- Hash generated with password_hash('admin123', PASSWORD_DEFAULT)
INSERT INTO `users` (`username`, `password_hash`, `full_name`, `role`, `active`, `default_cash_register_id`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrador del Sistema', 'admin', 1, 1),
('cajero', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Cajero Ventanilla', 'cobranza', 1, 2),
('supervisor', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Supervisor General', 'supervisor', 1, 1);

-- Initial Receipt Sequence for current year
INSERT INTO `receipt_sequences` (`year`, `last_number`) VALUES
(2026, 0);

COMMIT;
