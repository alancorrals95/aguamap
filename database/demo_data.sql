-- Demo Data for AguaMap - Realistic Scenarios

-- Insert 15 varied clients
INSERT INTO `clients` (`name`, `phone`, `email`, `street`, `number`, `neighborhood`, `municipality`, `state`, `postal_code`, `notes`) VALUES
('Juan Pérez García', '5551234567', 'juan.perez@email.com', 'Av. Reforma', '101', 'Centro', 'Ciudad Ejemplo', 'Estado Demo', '12345', 'Cliente preferencial, siempre paga a tiempo'),
('María López Hernández', '5559876543', 'maria.lopez@email.com', 'Calle 5 de Mayo', '20', 'Colonia Obrera', 'Ciudad Ejemplo', 'Estado Demo', '12346', NULL),
('Carlos Sánchez Torres', '5551112222', 'carlos.sanchez@email.com', 'Blvd. Hidalgo', '500', 'Lomas Verdes', 'Ciudad Ejemplo', 'Estado Demo', '12347', 'Tiene dos contratos: casa y negocio'),
('Ana García Martínez', '5553334444', NULL, 'Calle Madero', '12', 'Centro', 'Ciudad Ejemplo', 'Estado Demo', '12345', 'Morosa habitual, requiere seguimiento'),
('Pedro Ramírez Cruz', '5555556666', 'pedro.ramirez@email.com', 'Av. Juárez', '88', 'Colonia Roma', 'Ciudad Ejemplo', 'Estado Demo', '12348', NULL),
('Lucía Fernández Díaz', '5557778888', 'lucia.fernandez@email.com', 'Calle Aldama', '45', 'San Felipe', 'Ciudad Ejemplo', 'Estado Demo', '12349', 'Solicitar medidor nuevo'),
('Miguel Torres Ruiz', '5559990000', 'miguel.torres@email.com', 'Calle Victoria', '7', 'Centro', 'Ciudad Ejemplo', 'Estado Demo', '12345', NULL),
('Sofía Martínez Gómez', '5552223333', 'sofia.martinez@email.com', 'Av. Universidad', '1020', 'Universitaria', 'Ciudad Ejemplo', 'Estado Demo', '12350', NULL),
('Jorge Hernández Vega', '5554445555', NULL, 'Calle 16 de Septiembre', '30', 'Colonia Independencia', 'Ciudad Ejemplo', 'Estado Demo', '12351', '3+ meses atrasado'),
('Elena Díaz Morales', '5556667777', 'elena.diaz@email.com', 'Calle Bravo', '15', 'Centro', 'Ciudad Ejemplo', 'Estado Demo', '12345', NULL),
('Ricardo Ruiz Castro', '5558889999', 'ricardo.ruiz@email.com', 'Av. Las Palmas', '200', 'Residencial Palmas', 'Ciudad Ejemplo', 'Estado Demo', '12352', 'Empresa - Facturación mensual'),
('Carmen Morales Ortiz', '5550001111', 'carmen.morales@email.com', 'Calle Allende', '9', 'San Pedro', 'Ciudad Ejemplo', 'Estado Demo', '12353', NULL),
('Roberto Castro Vargas', '5551231234', 'roberto.castro@email.com', 'Blvd. Aeropuerto', '55', 'Industrial', 'Ciudad Ejemplo', 'Estado Demo', '12354', 'Uso industrial - Alto consumo'),
('Patricia Ortiz Salas', '5554564567', 'patricia.ortiz@email.com', 'Calle Matamoros', '3', 'Centro', 'Ciudad Ejemplo', 'Estado Demo', '12345', NULL),
('Fernando Vargas Luna', '5557897890', 'fernando.vargas@email.com', 'Av. Tecnológico', '77', 'Tecnológico', 'Ciudad Ejemplo', 'Estado Demo', '12355', 'Contrato suspendido temporalmente');

-- Create varied contracts (some clients with multiple contracts)
INSERT INTO `contracts` (`client_id`, `contract_number`, `street`, `neighborhood`, `municipality`, `state`, `postal_code`, `service_type`, `billing_type`, `sector`, `status`) VALUES
-- Client 1: Al corriente, Doméstico
(1, '2024-0001', 'Av. Reforma', 'Centro', 'Ciudad Ejemplo', 'Estado Demo', '12345', 'Doméstico', 'Medido', 'Sector A', 'activo'),
-- Client 2: 1 mes atrasado, Doméstico
(2, '2024-0002', 'Calle 5 de Mayo', 'Colonia Obrera', 'Ciudad Ejemplo', 'Estado Demo', '12346', 'Doméstico', 'Medido', 'Sector B', 'activo'),
-- Client 3: DOS contratos (casa y negocio)
(3, '2024-0003', 'Blvd. Hidalgo', 'Lomas Verdes', 'Ciudad Ejemplo', 'Estado Demo', '12347', 'Doméstico', 'Medido', 'Sector A', 'activo'),
(3, '2024-0004', 'Blvd. Hidalgo 502', 'Lomas Verdes', 'Ciudad Ejemplo', 'Estado Demo', '12347', 'Comercial', 'Medido', 'Sector A', 'activo'),
-- Client 4: Morosa, múltiples meses atrasados
(4, '2024-0005', 'Calle Madero', 'Centro', 'Ciudad Ejemplo', 'Estado Demo', '12345', 'Doméstico', 'Cuota Fija', 'Sector C', 'activo'),
-- Client 5: Al corriente
(5, '2024-0006', 'Av. Juárez', 'Colonia Roma', 'Ciudad Ejemplo', 'Estado Demo', '12348', 'Doméstico', 'Medido', 'Sector B', 'activo'),
-- Client 6: Dos meses atrasado
(6, '2024-0007', 'Calle Aldama', 'San Felipe', 'Ciudad Ejemplo', 'Estado Demo', '12349', 'Doméstico', 'Medido', 'Sector A', 'activo'),
-- Client 7: Al corriente
(7, '2024-0008', 'Calle Victoria', 'Centro', 'Ciudad Ejemplo', 'Estado Demo', '12345', 'Doméstico', 'Medido', 'Sector C', 'activo'),
-- Client 8: Al corriente
(8, '2024-0009', 'Av. Universidad', 'Universitaria', 'Ciudad Ejemplo', 'Estado Demo', '12350', 'Doméstico', 'Medido', 'Sector B', 'activo'),
-- Client 9: 4 meses atrasado
(9, '2024-0010', 'Calle 16 de Septiembre', 'Colonia Independencia', 'Ciudad Ejemplo', 'Estado Demo', '12351', 'Doméstico', 'Cuota Fija', 'Sector A', 'activo'),
-- Client 10: Al corriente
(10, '2024-0011', 'Calle Bravo', 'Centro', 'Ciudad Ejemplo', 'Estado Demo', '12345', 'Doméstico', 'Medido', 'Sector C', 'activo'),
-- Client 11: Comercial, al corriente
(11, '2024-0012', 'Av. Las Palmas', 'Residencial Palmas', 'Ciudad Ejemplo', 'Estado Demo', '12352', 'Comercial', 'Medido', 'Sector B', 'activo'),
-- Client 12: Al corriente
(12, '2024-0013', 'Calle Allende', 'San Pedro', 'Ciudad Ejemplo', 'Estado Demo', '12353', 'Doméstico', 'Medido', 'Sector A', 'activo'),
-- Client 13: Industrial, un mes atrasado
(13, '2024-0014', 'Blvd. Aeropuerto', 'Industrial', 'Ciudad Ejemplo', 'Estado Demo', '12354', 'Industrial', 'Medido', 'Sector Industrial', 'activo'),
-- Client 14: Al corriente
(14, '2024-0015', 'Calle Matamoros', 'Centro', 'Ciudad Ejemplo', 'Estado Demo', '12345', 'Doméstico', 'Medido', 'Sector C', 'activo'),
-- Client 15: Contrato suspendido
(15, '2024-0016', 'Av. Tecnológico', 'Tecnológico', 'Ciudad Ejemplo', 'Estado Demo', '12355', 'Doméstico', 'Medido', 'Sector B', 'suspendido');

-- Add varied charges (pending and paid)
-- Contract 1 (Client 1): Al corriente - charges paid
INSERT INTO `charges` (`contract_id`, `period`, `concept`, `amount`, `status`, `due_date`) VALUES
(1, '2024-01', 'Consumo Agua Enero 2024', 180.00, 'pagado', '2024-02-15'),
(1, '2024-02', 'Consumo Agua Febrero 2024', 190.00, 'pagado', '2024-03-15'),
(1, '2024-03', 'Consumo Agua Marzo 2024', 185.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL 10 DAY));

-- Contract 2 (Client 2): 1 mes atrasado
INSERT INTO `charges` (`contract_id`, `period`, `concept`, `amount`, `status`, `due_date`) VALUES
(2, '2024-01', 'Consumo Agua Enero 2024', 160.00, 'pagado', '2024-02-15'),
(2, '2024-02', 'Consumo Agua Febrero 2024', 165.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL -20 DAY)),
(2, '2024-03', 'Consumo Agua Marzo 2024', 170.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL 5 DAY));

-- Contract 3 (Client 3 - Casa): Al corriente
INSERT INTO `charges` (`contract_id`, `period`, `concept`, `amount`, `status`, `due_date`) VALUES
(3, '2024-02', 'Consumo Agua Febrero 2024', 200.00, 'pagado', '2024-03-15'),
(3, '2024-03', 'Consumo Agua Marzo 2024', 195.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL 15 DAY));

-- Contract 4 (Client 3 - Negocio): Al corriente
INSERT INTO `charges` (`contract_id`, `period`, `concept`, `amount`, `status`, `due_date`) VALUES
(4, '2024-02', 'Consumo Agua Febrero 2024', 450.00, 'pagado', '2024-03-15'),
(4, '2024-03', 'Consumo Agua Marzo 2024', 480.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL 15 DAY));

-- Contract 5 (Client 4): MOROSA - 4 meses atrasados
INSERT INTO `charges` (`contract_id`, `period`, `concept`, `amount`, `status`, `due_date`) VALUES
(5, '2023-11', 'Consumo Agua Noviembre 2023', 150.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL -120 DAY)),
(5, '2023-12', 'Consumo Agua Diciembre 2023', 150.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL -90 DAY)),
(5, '2024-01', 'Consumo Agua Enero 2024', 150.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL -60 DAY)),
(5, '2024-02', 'Consumo Agua Febrero 2024', 150.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL -30 DAY)),
(5, '2024-03', 'Consumo Agua Marzo 2024', 150.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL -5 DAY));

-- Contract 6 (Client 5): Al corriente
INSERT INTO `charges` (`contract_id`, `period`, `concept`, `amount`, `status`, `due_date`) VALUES
(6, '2024-02', 'Consumo Agua Febrero 2024', 175.00, 'pagado', '2024-03-15'),
(6, '2024-03', 'Consumo Agua Marzo 2024', 180.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL 12 DAY));

-- Contract 7 (Client 6): 2 meses atrasados
INSERT INTO `charges` (`contract_id`, `period`, `concept`, `amount`, `status`, `due_date`) VALUES
(7, '2024-01', 'Consumo Agua Enero 2024', 165.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL -40 DAY)),
(7, '2024-02', 'Consumo Agua Febrero 2024', 170.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL -15 DAY)),
(7, '2024-03', 'Consumo Agua Marzo 2024', 175.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL 8 DAY));

-- Contract 8 (Client 7): Al corriente
INSERT INTO `charges` (`contract_id`, `period`, `concept`, `amount`, `status`, `due_date`) VALUES
(8, '2024-03', 'Consumo Agua Marzo 2024', 155.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL 20 DAY));

-- Contract 9 (Client 8): Al corriente
INSERT INTO `charges` (`contract_id`, `period`, `concept`, `amount`, `status`, `due_date`) VALUES
(9, '2024-02', 'Consumo Agua Febrero 2024', 190.00, 'pagado', '2024-03-15'),
(9, '2024-03', 'Consumo Agua Marzo 2024', 195.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL 18 DAY));

-- Contract 10 (Client 9): 4 meses atrasados
INSERT INTO `charges` (`contract_id`, `period`, `concept`, `amount`, `status`, `due_date`) VALUES
(10, '2023-11', 'Consumo Agua Noviembre 2023', 140.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL -110 DAY)),
(10, '2023-12', 'Consumo Agua Diciembre 2023', 140.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL -80 DAY)),
(10, '2024-01', 'Consumo Agua Enero 2024', 140.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL -50 DAY)),
(10, '2024-02', 'Consumo Agua Febrero 2024', 140.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL -25 DAY));

-- Contract 11 (Client 10): Al corriente
INSERT INTO `charges` (`contract_id`, `period`, `concept`, `amount`, `status`, `due_date`) VALUES
(11, '2024-03', 'Consumo Agua Marzo 2024', 160.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL 25 DAY));

-- Contract 12 (Client 11 - Comercial): Al corriente, montos altos
INSERT INTO `charges` (`contract_id`, `period`, `concept`, `amount`, `status`, `due_date`) VALUES
(12, '2024-02', 'Consumo Agua Febrero 2024', 850.00, 'pagado', '2024-03-15'),
(12, '2024-03', 'Consumo Agua Marzo 2024', 920.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL 22 DAY));

-- Contract 13 (Client 12): Al corriente
INSERT INTO `charges` (`contract_id`, `period`, `concept`, `amount`, `status`, `due_date`) VALUES
(13, '2024-03', 'Consumo Agua Marzo 2024', 145.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL 14 DAY));

-- Contract 14 (Client 13 - Industrial): 1 mes atrasado, montos MUY altos
INSERT INTO `charges` (`contract_id`, `period`, `concept`, `amount`, `status`, `due_date`) VALUES
(14, '2024-02', 'Consumo Agua Febrero 2024', 1850.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL -10 DAY)),
(14, '2024-03', 'Consumo Agua Marzo 2024', 2100.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL 18 DAY));

-- Contract 15 (Client 14): Al corriente
INSERT INTO `charges` (`contract_id`, `period`, `concept`, `amount`, `status`, `due_date`) VALUES
(15, '2024-03', 'Consumo Agua Marzo 2024', 150.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL 16 DAY));

-- Contract 16 (Client 15): Suspendido - sin cargos recientes
INSERT INTO `charges` (`contract_id`, `period`, `concept`, `amount`, `status`, `due_date`) VALUES
(16, '2023-12', 'Consumo Agua Diciembre 2023', 165.00, 'pendiente', DATE_ADD(CURDATE(), INTERVAL -75 DAY));
