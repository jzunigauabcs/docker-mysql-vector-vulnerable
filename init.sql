CREATE DATABASE IF NOT EXISTS banco_seguro;
USE banco_seguro;

CREATE TABLE IF NOT EXISTS usuarios_web (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50),
    password VARCHAR(50), 
    nombre_completo VARCHAR(100)
);

CREATE TABLE IF NOT EXISTS movimientos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    descripcion VARCHAR(255),
    monto DECIMAL(10,2)
);

CREATE TABLE IF NOT EXISTS logs_servidor (
    evento VARCHAR(255)
);

INSERT INTO usuarios_web (username, password, nombre_completo) VALUES 
('luis_gonzalez', 'lucho87!', 'Luis Alberto González'),
('ana_valdez', 'ana.2024', 'Ana Lucía Valdez'),
('carlos_adm', 'C4rl0s_Bank_$$', 'Carlos Méndez (Admin)');

INSERT INTO movimientos (usuario_id, fecha, descripcion, monto) VALUES 
(1, '2026-04-10 10:00:00', 'Depósito de Nómina Quincenal', 18500.00),
(1, '2026-04-12 15:30:00', 'Retiro Cajero Centro', -2000.00),
(2, '2026-04-05 11:20:00', 'Transferencia SPEI Recibida', 4200.00),
(2, '2026-04-14 14:00:00', 'Pago de Servicio CFE', -1200.00);

INSERT INTO logs_servidor VALUES 
('CONEXIÓN: El usuario administrador carlos_adm inició sesión desde una IP externa.'),
('SISTEMA: Respaldo mensual de la base de datos generado en /var/lib/mysql/backup_2026.sql'),
('ALERTA: Se detectaron múltiples intentos de login fallidos en la cuenta de ana_valdez.');

CREATE USER IF NOT EXISTS 'app_banco'@'%' IDENTIFIED BY 'Bank_App_2026';
GRANT ALL PRIVILEGES ON banco_seguro.* TO 'app_banco'@'%';
FLUSH PRIVILEGES;
