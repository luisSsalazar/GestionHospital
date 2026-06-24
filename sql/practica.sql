DROP DATABASE IF EXISTS hospital;

CREATE DATABASE hospital CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE hospital;



DROP TABLE IF EXISTS recetas_medicas;

DROP TABLE IF EXISTS consultas;

DROP TABLE IF EXISTS citas_programadas;

DROP TABLE IF EXISTS usuarios_login;

DROP TABLE IF EXISTS medicos;

DROP TABLE IF EXISTS pacientes;



-- Drops de las tablas viejas del sistema (si existen)

DROP TABLE IF EXISTS atenciones;

DROP TABLE IF EXISTS citas;

DROP TABLE IF EXISTS usuarios;



-- ==========================================================

-- 2. TABLAS BASE ESTRUCTURA ESTRICTA (INALTERABLES)

-- ==========================================================



CREATE TABLE pacientes (

    id_paciente INT AUTO_INCREMENT PRIMARY KEY,

    cedula VARCHAR(10) UNIQUE,

    nombres VARCHAR(100),

    apellidos VARCHAR(100),

    fecha_nacimiento DATE,

    telefono VARCHAR(15)

);



CREATE TABLE medicos (

    id_medico INT AUTO_INCREMENT PRIMARY KEY,

    nombres VARCHAR(100),

    apellidos VARCHAR(100),

    especialidad VARCHAR(100)

);



CREATE TABLE consultas (

    id_consulta INT AUTO_INCREMENT PRIMARY KEY,

    fecha_consulta DATE,

    diagnostico TEXT,

    id_paciente INT,

    id_medico INT,

    FOREIGN KEY (id_paciente) REFERENCES pacientes(id_paciente) ON DELETE CASCADE,

    FOREIGN KEY (id_medico) REFERENCES medicos(id_medico) ON DELETE CASCADE

);



-- ==========================================================

-- 3. TABLAS AUXILIARES (NUEVO SISTEMA)

-- ==========================================================



-- Maneja Autenticación, Roles y datos extendidos que no cabían en las tablas base.

CREATE TABLE usuarios_login (

    id_login INT AUTO_INCREMENT PRIMARY KEY,

    username VARCHAR(50) UNIQUE NOT NULL, -- Normalmente la cédula, o 'admin'

    contrasena VARCHAR(255) NOT NULL,

    rol ENUM('Administrador', 'Medico', 'Paciente') NOT NULL,

    email VARCHAR(100),

    direccion TEXT,

    estado TINYINT(1) DEFAULT 1,

    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP,

    id_paciente INT NULL,

    id_medico INT NULL,

    FOREIGN KEY (id_paciente) REFERENCES pacientes(id_paciente) ON DELETE CASCADE,

    FOREIGN KEY (id_medico) REFERENCES medicos(id_medico) ON DELETE CASCADE

);



-- Maneja el agendamiento de citas antes de que sean atendidas

CREATE TABLE citas_programadas (

    id_cita INT AUTO_INCREMENT PRIMARY KEY,

    fecha DATE NOT NULL,

    hora TIME NOT NULL,

    estado ENUM('Confirmada', 'Cancelada', 'Atendida') DEFAULT 'Confirmada',

    id_paciente INT NOT NULL,

    id_medico INT NOT NULL,

    FOREIGN KEY (id_paciente) REFERENCES pacientes(id_paciente) ON DELETE CASCADE,

    FOREIGN KEY (id_medico) REFERENCES medicos(id_medico) ON DELETE CASCADE

);



-- Maneja las recetas médicas (desvinculadas de consultas según diseño estricto)

CREATE TABLE recetas_medicas (

    id_receta INT AUTO_INCREMENT PRIMARY KEY,

    id_consulta INT NOT NULL,

    detalle_receta TEXT,

    FOREIGN KEY (id_consulta) REFERENCES consultas(id_consulta) ON DELETE CASCADE

);



-- ==========================================================

-- 4. DATOS DE PRUEBA INICIALES (SEEDER)

-- ==========================================================



-- Insertar Administrador Base (no es ni médico ni paciente)

-- La clave 'admin123' hasheada con SHA-256 es: 240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9

INSERT INTO usuarios_login (username, contrasena, rol, email, direccion, estado) 

VALUES ('admin', '240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9', 'Administrador', 'admin@hospital.com', 'Oficina Central', 1);



-- Insertar Médico Base

INSERT INTO medicos (nombres, apellidos, especialidad) 

VALUES ('Carlos', 'Mendoza', 'Cardiología');



-- Su login (cedula: 0102030405, pass: medico123 -> a44da934bcff40bbcdbc0e67604b360155b9e99a8b16e026ed3308ce031abdc4)

INSERT INTO usuarios_login (username, contrasena, rol, email, direccion, estado, id_medico)

VALUES ('0102030405', 'a44da934bcff40bbcdbc0e67604b360155b9e99a8b16e026ed3308ce031abdc4', 'Medico', 'cmendoza@hospital.com', 'Consultorio 12', 1, 1);



-- Insertar Paciente Base

INSERT INTO pacientes (cedula, nombres, apellidos, fecha_nacimiento, telefono)

VALUES ('0605698083', 'Juan', 'Pérez', '1990-05-15', '0991234567');



-- Su login (pass:   -> 55bf731e843f8863f8db112bf0e43ccfa8fbdfd21886cb53cc6e42bca42b6567)

INSERT INTO usuarios_login (username, contrasena, rol, email, direccion, estado, id_paciente)

VALUES ('0605698083', '55bf731e843f8863f8db112bf0e43ccfa8fbdfd21886cb53cc6e42bca42b6567', 'Paciente', 'jperez@gmail.com', 'Av. Principal', 1, 1);



-- ==========================================================

-- FIN DEL SCRIPT

-- ==========================================================