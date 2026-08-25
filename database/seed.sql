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

-- ===========================================================================
--  !! DEMO ACCOUNTS - DO NOT LEAVE THESE ON A LIVE SYSTEM !!
--
--  All three users below share the password: password
--  The hash is public in this file, so anyone can read it and log in.
--
--  If you ran install.php, it already created your real admin account and
--  you should DELETE these three rows:
--      DELETE FROM users WHERE username IN ('admin','cajero','supervisor');
--
--  If you loaded this file directly, change all three passwords before the
--  system is reachable by anyone else.
-- ===========================================================================
-- Hash produced with password_hash('password', PASSWORD_DEFAULT)
INSERT INTO `users` (`username`, `password_hash`, `full_name`, `role`, `active`, `default_cash_register_id`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrador del Sistema', 'admin', 1, 1),
('cajero', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Cajero Ventanilla', 'cobranza', 1, 2),
('supervisor', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Supervisor General', 'supervisor', 1, 1);

-- Initial Receipt Sequence for current year
INSERT INTO `receipt_sequences` (`year`, `last_number`) VALUES
(2026, 0);

COMMIT;
