-- ========================================================
-- SISTEMA DE INSCRIPCIÓN Y EVALUACIÓN POR INDICADORES
-- Escuela: José María Velázquez Irazu
-- Base de datos diseñada para niveles 1°, 2° y 3°
-- ========================================================

-- Crear base de datos
CREATE DATABASE IF NOT EXISTS sistema_evaluacion;
USE sistema_evaluacion;

-- ========================================================
-- 1. TABLA: USUARIOS DEL SISTEMA
-- ========================================================
CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    rol ENUM('Administrador','Docente','Coordinador') NOT NULL DEFAULT 'Docente',
    estado ENUM('Activo','Inactivo') DEFAULT 'Activo',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultimo_acceso TIMESTAMP NULL
);

-- ========================================================
-- 2. TABLA: NIVELES
-- ========================================================
CREATE TABLE niveles (
    id_nivel INT AUTO_INCREMENT PRIMARY KEY,
    nombre_nivel VARCHAR(50) NOT NULL,
    descripcion VARCHAR(255)
);

-- ========================================================
-- 3. TABLA: ESTUDIANTES
-- ========================================================
CREATE TABLE estudiantes (
    id_estudiante INT AUTO_INCREMENT PRIMARY KEY,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    fecha_nacimiento DATE NOT NULL,
    genero ENUM('Masculino','Femenino','Otro') NOT NULL,
    representante VARCHAR(150) NOT NULL,
    telefono_representante VARCHAR(20),
    direccion VARCHAR(255),
    id_nivel INT NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_nivel) REFERENCES niveles(id_nivel)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

-- ========================================================
-- 4. TABLA: DOCENTES
-- ========================================================
CREATE TABLE docentes (
    id_docente INT AUTO_INCREMENT PRIMARY KEY,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    telefono VARCHAR(20),
    email VARCHAR(100),
    id_nivel INT NOT NULL,
    id_usuario INT NULL,
    FOREIGN KEY (id_nivel) REFERENCES niveles(id_nivel)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
        ON UPDATE CASCADE ON DELETE SET NULL
);

-- ========================================================
-- 5. TABLA: PERIODOS ACADÉMICOS
-- ========================================================
CREATE TABLE periodos (
    id_periodo INT AUTO_INCREMENT PRIMARY KEY,
    nombre_periodo VARCHAR(100) NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    estado ENUM('Activo','Finalizado') DEFAULT 'Activo'
);

-- ========================================================
-- 6. TABLA: INSCRIPCIONES
-- ========================================================
CREATE TABLE inscripciones (
    id_inscripcion INT AUTO_INCREMENT PRIMARY KEY,
    id_estudiante INT NOT NULL,
    id_periodo INT NOT NULL,
    fecha_inscripcion DATE NOT NULL DEFAULT (CURRENT_DATE),
    estado ENUM('Activo','Retirado','Finalizado') DEFAULT 'Activo',
    FOREIGN KEY (id_estudiante) REFERENCES estudiantes(id_estudiante)
        ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (id_periodo) REFERENCES periodos(id_periodo)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

-- ========================================================
-- 7. TABLA: INDICADORES DE DESARROLLO
-- ========================================================
CREATE TABLE indicadores (
    id_indicador INT AUTO_INCREMENT PRIMARY KEY,
    descripcion VARCHAR(255) NOT NULL,
    categoria VARCHAR(100),
    id_nivel INT NOT NULL,
    FOREIGN KEY (id_nivel) REFERENCES niveles(id_nivel)
        ON UPDATE CASCADE ON DELETE CASCADE
);

-- ========================================================
-- 8. TABLA: EVALUACIONES (REGISTRO DE INDICADORES)
-- ========================================================
CREATE TABLE evaluaciones (
    id_evaluacion INT AUTO_INCREMENT PRIMARY KEY,
    id_inscripcion INT NOT NULL,
    id_indicador INT NOT NULL,
    valoracion ENUM('Logrado','En proceso','No logrado') NOT NULL,
    observaciones VARCHAR(255),
    fecha_evaluacion DATE NOT NULL DEFAULT (CURRENT_DATE),
    FOREIGN KEY (id_inscripcion) REFERENCES inscripciones(id_inscripcion)
        ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (id_indicador) REFERENCES indicadores(id_indicador)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

-- ========================================================
-- 9. ÍNDICES Y OPTIMIZACIONES
-- ========================================================
CREATE INDEX idx_estudiante_nivel ON estudiantes(id_nivel);
CREATE INDEX idx_docente_nivel ON docentes(id_nivel);
CREATE INDEX idx_indicador_nivel ON indicadores(id_nivel);
CREATE INDEX idx_inscripcion_periodo ON inscripciones(id_periodo);
CREATE INDEX idx_evaluacion_indicador ON evaluaciones(id_indicador);
CREATE INDEX idx_usuario_username ON usuarios(username);

-- ========================================================
-- 10. DATOS DE EJEMPLO
-- ========================================================

-- Insertar usuario administrador (password: admin123)
INSERT INTO usuarios (username, password, nombres, apellidos, email, rol, estado) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrador', 'Sistema', 'admin@escuela.edu', 'Administrador', 'Activo');

-- Insertar niveles
INSERT INTO niveles (nombre_nivel, descripcion) VALUES
('Primer Nivel', 'Niños de 3 a 4 años'),
('Segundo Nivel', 'Niños de 4 a 5 años'),
('Tercer Nivel', 'Niños de 5 a 6 años');

-- Insertar periodo
INSERT INTO periodos (nombre_periodo, fecha_inicio, fecha_fin, estado)
VALUES ('2025 - Primer Trimestre', '2025-03-01', '2025-06-30', 'Activo');

-- Insertar docente ejemplo
INSERT INTO docentes (nombres, apellidos, telefono, email, id_nivel)
VALUES ('María', 'Gómez', '77712345', 'maria.gomez@escuela.edu', 1);

-- Insertar estudiante ejemplo
INSERT INTO estudiantes (nombres, apellidos, fecha_nacimiento, genero, representante, telefono_representante, direccion, id_nivel)
VALUES ('Juan', 'Pérez', '2021-04-10', 'Masculino', 'Ana Pérez', '77798765', 'Barrio Central', 1);

-- Insertar inscripción
INSERT INTO inscripciones (id_estudiante, id_periodo)
VALUES (1, 1);

-- Insertar indicadores ejemplo
INSERT INTO indicadores (descripcion, categoria, id_nivel)
VALUES 
('Reconoce los colores primarios', 'Área cognitiva', 1),
('Se comunica con sus compañeros', 'Área socioemocional', 1),
('Coordina movimientos finos', 'Área motriz', 1),
('Identifica figuras geométricas básicas', 'Área cognitiva', 2),
('Comparte juguetes con otros niños', 'Área socioemocional', 2),
('Salta con ambos pies', 'Área motriz', 2),
('Cuenta números del 1 al 10', 'Área cognitiva', 3),
('Trabaja en equipo', 'Área socioemocional', 3),
('Maneja el lápiz correctamente', 'Área motriz', 3);

-- Insertar evaluación ejemplo
INSERT INTO evaluaciones (id_inscripcion, id_indicador, valoracion, observaciones)
VALUES 
(1, 1, 'Logrado', 'Excelente reconocimiento de colores'),
(1, 2, 'En proceso', 'A veces es tímido al hablar'),
(1, 3, 'Logrado', 'Buena coordinación al recortar y pintar');

