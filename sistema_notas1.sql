-- Base de datos para Sistema de Notas
CREATE DATABASE IF NOT EXISTS sistema_notas1;
USE sistema_notas1;

-- Tabla de usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nombre_completo VARCHAR(100) NOT NULL,
    rol ENUM('Administrador', 'Docente', 'Estudiante') NOT NULL,
    email VARCHAR(100),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de estudiantes
CREATE TABLE estudiantes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(20) UNIQUE NOT NULL,
    nombre_completo VARCHAR(100) NOT NULL,
    semestre INT NOT NULL,
    email VARCHAR(100) NOT NULL,
    usuario_id INT,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
);

-- Tabla de asignaturas
CREATE TABLE asignaturas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(20) UNIQUE NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    semestre INT NOT NULL,
    creditos INT DEFAULT 3,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de notas
CREATE TABLE notas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    estudiante_id INT NOT NULL,
    asignatura_id INT NOT NULL,
    periodo VARCHAR(20) NOT NULL,
    nota_conocimiento DECIMAL(5,2) DEFAULT 0,
    nota_evidencia DECIMAL(5,2) DEFAULT 0,
    nota_producto DECIMAL(5,2) DEFAULT 0,
    nota_final DECIMAL(5,2) GENERATED ALWAYS AS (
        (nota_conocimiento + nota_evidencia + nota_producto) / 3
    ) STORED,
    asistencia INT DEFAULT 0,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (estudiante_id) REFERENCES estudiantes(id) ON DELETE CASCADE,
    FOREIGN KEY (asignatura_id) REFERENCES asignaturas(id) ON DELETE CASCADE,
    UNIQUE KEY unique_nota (estudiante_id, asignatura_id, periodo)
);

-- Tabla para asignar docentes a asignaturas
CREATE TABLE docente_asignatura (
    id INT AUTO_INCREMENT PRIMARY KEY,
    docente_id INT NOT NULL,
    asignatura_id INT NOT NULL,
    fecha_asignacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (docente_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (asignatura_id) REFERENCES asignaturas(id) ON DELETE CASCADE,
    UNIQUE KEY unique_docente_asignatura (docente_id, asignatura_id)
);


-- Insertar usuarios con CONTRASEÑAS REALES Y VÁLIDAS
INSERT INTO usuarios (usuario, password, nombre_completo, rol, email) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrador Sistema', 'Administrador', 'admin@tecnoilave.edu.pe'),
('docente1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'RENE ACERO ESTAÑA', 'Docente', 'renaces@tecnoilave.edu.pe'),
('2024-119001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'BRUCE LEE AGUILAR LUPACA', 'Estudiante', '80066773@tecnoilave.edu.pe'),
('2024-119002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'JHON ELVIS ALANOCA LAYME', 'Estudiante', '73994436@tecnoilave.edu.pe'),
('2024-119003', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'LUIS FERNANDO ALFARO INCACUTIPA', 'Estudiante', '62383329@tecnoilave.edu.pe'),
('2024-119004', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ANGEY EVELYN APAZA MALLE', 'Estudiante', '72857362@tecnoilave.edu.pe'),
('2024-119005', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'YORIETH MEDALY BARBOZA YUJRA', 'Estudiante', '78022455@tecnoilave.edu.pe'),
('2024-119006', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'JOSE RONALDO CAHUAHUIRI TICONA', 'Estudiante', '60871253@tecnoilave.edu.pe'),
('2024-119007', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'EDDIE NEISON CALLATA ARCATA', 'Estudiante', '71407543@tecnoilave.edu.pe'),
('2024-119008', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ROGIRGO OMAR CASACSA COPAJA', 'Estudiante', '75009875@tecnoilave.edu.pe'),
('2024-119009', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'DELIA ROSA CATAUCHRA CHINO', 'Estudiante', '73757959@tecnoilave.edu.pe'),
('2024-119010', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'JOSE LUIS CAXI CALDERON', 'Estudiante', '71346033@tecnoilave.edu.pe'),
('2024-119011', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'YUDIT MAYULY CHAMBILLA MAMANI', 'Estudiante', '75987362@tecnoilave.edu.pe'),
('2024-119012', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'SHALLMY CHAVEZ CENTON', 'Estudiante', '61016690@tecnoilave.edu.pe'),
('2024-119013', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ANA LISBETH CHILE VILCA', 'Estudiante', '60175872@tecnoilave.edu.pe'),
('2024-119014', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'DENILSON OWERT CHOQUE ZURITA', 'Estudiante', '73638960@tecnoilave.edu.pe'),
('2024-119015', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'JULIO CESAR CONDORI APAZ', 'Estudiante', '76889412@tecnoilave.edu.pe'),
('2024-119016', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'SAIDA DANITZA CONDORI ALFARO', 'Estudiante', '77795763@tecnoilave.edu.pe'),
('2024-119017', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'RODOLFO CONTRERAS MACHACA', 'Estudiante', '60475513@tecnoilave.edu.pe'),
('2024-119018', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'LUZ MAYORI COAQUIRA HUAYTA', 'Estudiante', '60172604@tecnoilave.edu.pe'),
('2024-119019', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'LIZ MAYHUMY COAQUIRA PONCE', 'Estudiante', '60857402@tecnoilave.edu.pe'),
('2024-119020', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ANGEL COPAJA MAQUERA', 'Estudiante', '60929487@tecnoilave.edu.pe'),
('2024-119021', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'JESUS JOSEPH CRUZ CONDORI', 'Estudiante', '60178833@tecnoilave.edu.pe'),
('2024-119022', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'MAYRA NIKOL CUSACANI CHIRA', 'Estudiante', '71267361@tecnoilave.edu.pe'),
('2024-119023', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'CRISTIAN RONALD CUSACANI CUCHILLO', 'Estudiante', '60175105@tecnoilave.edu.pe'),
('2024-119024', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'JHON JOSUE FLORES HUANACUNI', 'Estudiante', '75009635@tecnoilave.edu.pe'),
('2024-119025', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'YALY GIMENA FLORES CHIPANA', 'Estudiante', '60175472@tecnoilave.edu.pe'),
('2024-119026', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'MAYUMI KRISS GARCIA NINA', 'Estudiante', '75851129@tecnoilave.edu.pe'),
('2024-119027', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'GRACE KELLY GUZMAN DEL CASTILLO', 'Estudiante', '72048745@tecnoilave.edu.pe'),
('2024-119028', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'JOSETTY JOSHELYN INCACUTIPA QUISPE', 'Estudiante', '60467462@tecnoilave.edu.pe'),
('2024-119029', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ZAIDA ESMERALDA JALANCOA MAMANI', 'Estudiante', '78551095@tecnoilave.edu.pe'),
('2024-119030', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'CRISTIAN WILBER LUPACA MAMANI', 'Estudiante', '60173670@tecnoilave.edu.pe'),
('2024-119031', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'YOEL MARGOTH MAMANI MAQUERA', 'Estudiante', '78022455@tecnoilave.edu.pe'),
('2024-119032', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'JHON RONALDO MAMANI FLORES', 'Estudiante', '75691529@tecnoilave.edu.pe'),
('2024-119033', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'YENY MARGOT MAQUERA COAQUIRA', 'Estudiante', '60147700@tecnoilave.edu.pe'),
('2024-119034', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'WILSON FERNANDO MAQUERA CONDORI', 'Estudiante', '60147641@tecnoilave.edu.pe'),
('2024-119035', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'MIGUEL ANGEL MAQUERA MAMANI', 'Estudiante', '76932452@tecnoilave.edu.pe'),
('2024-119036', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'DANTE JOSUE MARON TACORA', 'Estudiante', '76891234@tecnoilave.edu.pe'),
('2024-119037', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'SHARMELI INDIRA NINA MAMANI', 'Estudiante', '60467525@tecnoilave.edu.pe'),
('2024-119038', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'MILTON YOEL PINEDA QUISPE', 'Estudiante', '72624989@tecnoilave.edu.pe'),
('2024-119039', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'NEDWI ROYMIR RODRIGUEZ QUISPE', 'Estudiante', '73273877@tecnoilave.edu.pe'),
('2024-119040', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'MILAGROS SACARI CASTILLO', 'Estudiante', '73822475@tecnoilave.edu.pe'),
('2024-119041', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'KEVIN LY TICONA CACOLLO', 'Estudiante', '72910413@tecnoilave.edu.pe'),
('2024-119042', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ELIAS ESAU ZAPANA CHOQUE', 'Estudiante', '75282866@tecnoilave.edu.pe');

-- Insertar estudiantes (vinculando con su usuario)
INSERT INTO estudiantes (codigo, nombre_completo, semestre, email, usuario_id) VALUES
('2024-119001', 'BRUCE LEE AGUILAR LUPACA', 4, '80066773@tecnoilave.edu.pe', 3),
('2024-119002', 'JHON ELVIS ALANOCA LAYME', 4, '73994436@tecnoilave.edu.pe', 4),
('2024-119003', 'LUIS FERNANDO ALFARO INCACUTIPA', 4, '62383329@tecnoilave.edu.pe', 5),
('2024-119004', 'ANGEY EVELYN APAZA MALLE', 4, '72857362@tecnoilave.edu.pe', 6),
('2024-119005', 'YORIETH MEDALY BARBOZA YUJRA', 4, '78022455@tecnoilave.edu.pe', 7),
('2024-119006', 'JOSE RONALDO CAHUAHUIRI TICONA', 4, '60871253@tecnoilave.edu.pe', 8),
('2024-119007', 'EDDIE NEISON CALLATA ARCATA', 4, '71407543@tecnoilave.edu.pe', 9),
('2024-119008', 'ROGIRGO OMAR CASACSA COPAJA', 4, '75009875@tecnoilave.edu.pe', 10),
('2024-119009', 'DELIA ROSA CATAUCHRA CHINO', 4, '73757959@tecnoilave.edu.pe', 11),
('2024-119010', 'JOSE LUIS CAXI CALDERON', 4, '71346033@tecnoilave.edu.pe', 12),
('2024-119011', 'YUDIT MAYULY CHAMBILLA MAMANI', 4, '75987362@tecnoilave.edu.pe', 13),
('2024-119012', 'SHALLMY CHAVEZ CENTON', 4, '61016690@tecnoilave.edu.pe', 14),
('2024-119013', 'ANA LISBETH CHILE VILCA', 4, '60175872@tecnoilave.edu.pe', 15),
('2024-119014', 'DENILSON OWERT CHOQUE ZURITA', 4, '73638960@tecnoilave.edu.pe', 16),
('2024-119015', 'JULIO CESAR CONDORI APAZ', 4, '76889412@tecnoilave.edu.pe', 17),
('2024-119016', 'SAIDA DANITZA CONDORI ALFARO', 4, '77795763@tecnoilave.edu.pe', 18),
('2024-119017', 'RODOLFO CONTRERAS MACHACA', 4, '60475513@tecnoilave.edu.pe', 19),
('2024-119018', 'LUZ MAYORI COAQUIRA HUAYTA', 4, '60172604@tecnoilave.edu.pe', 20),
('2024-119019', 'LIZ MAYHUMY COAQUIRA PONCE', 4, '60857402@tecnoilave.edu.pe', 21),
('2024-119020', 'ANGEL COPAJA MAQUERA', 4, '60929487@tecnoilave.edu.pe', 22),
('2024-119021', 'JESUS JOSEPH CRUZ CONDORI', 4, '60178833@tecnoilave.edu.pe', 23),
('2024-119022', 'MAYRA NIKOL CUSACANI CHIRA', 4, '71267361@tecnoilave.edu.pe', 24),
('2024-119023', 'CRISTIAN RONALD CUSACANI CUCHILLO', 4, '60175105@tecnoilave.edu.pe', 25),
('2024-119024', 'JHON JOSUE FLORES HUANACUNI', 4, '75009635@tecnoilave.edu.pe', 26),
('2024-119025', 'YALY GIMENA FLORES CHIPANA', 4, '60175472@tecnoilave.edu.pe', 27),
('2024-119026', 'MAYUMI KRISS GARCIA NINA', 4, '75851129@tecnoilave.edu.pe', 28),
('2024-119027', 'GRACE KELLY GUZMAN DEL CASTILLO', 4, '72048745@tecnoilave.edu.pe', 29),
('2024-119028', 'JOSETTY JOSHELYN INCACUTIPA QUISPE', 4, '60467462@tecnoilave.edu.pe', 30),
('2024-119029', 'ZAIDA ESMERALDA JALANCOA MAMANI', 4, '78551095@tecnoilave.edu.pe', 31),
('2024-119030', 'CRISTIAN WILBER LUPACA MAMANI', 4, '60173670@tecnoilave.edu.pe', 32),
('2024-119031', 'YOEL MARGOTH MAMANI MAQUERA', 4, '78022455@tecnoilave.edu.pe', 33),
('2024-119032', 'JHON RONALDO MAMANI FLORES', 4, '75691529@tecnoilave.edu.pe', 34),
('2024-119033', 'YENY MARGOT MAQUERA COAQUIRA', 4, '60147700@tecnoilave.edu.pe', 35),
('2024-119034', 'WILSON FERNANDO MAQUERA CONDORI', 4, '60147641@tecnoilave.edu.pe', 36),
('2024-119035', 'MIGUEL ANGEL MAQUERA MAMANI', 4, '76932452@tecnoilave.edu.pe', 37),
('2024-119036', 'DANTE JOSUE MARON TACORA', 4, '76891234@tecnoilave.edu.pe', 38),
('2024-119037', 'SHARMELI INDIRA NINA MAMANI', 4, '60467525@tecnoilave.edu.pe', 39),
('2024-119038', 'MILTON YOEL PINEDA QUISPE', 4, '72624989@tecnoilave.edu.pe', 40),
('2024-119039', 'NEDWI ROYMIR RODRIGUEZ QUISPE', 4, '73273877@tecnoilave.edu.pe', 41),
('2024-119040', 'MILAGROS SACARI CASTILLO', 4, '73822475@tecnoilave.edu.pe', 42),
('2024-119041', 'KEVIN LY TICONA CACOLLO', 4, '72910413@tecnoilave.edu.pe', 43),
('2024-119042', 'ELIAS ESAU ZAPANA CHOQUE', 4, '75282866@tecnoilave.edu.pe', 44);

-- Insertar asignaturas(UNIDAD DIDACTICA) por semestre (I=1, II=2, III=3, IV=4, V=5, VI=6)
INSERT INTO asignaturas (codigo, nombre, semestre, creditos) VALUES
('ADM001', 'Administracion de base de datos', 4, 4),
('DES002', 'Desarrollo de aplicaciones', 4, 3),
('ALG003', 'Algoritmos y programacion de computadoras', 4, 3),
('MDS004', 'Modelamiento de desarrollo de software', 4, 3),
('CRI005', 'Comprension y redaccion en ingles', 4, 2),
('SOL006', 'Solucion de problemas', 4, 3);

-- Asignar docente a las asignaturas 
INSERT INTO docente_asignatura (docente_id, asignatura_id) VALUES
(2, 1);  -- RENE ACERO enseña Administracion de base de datos

-- Insertar notas (usuario estudiante)
INSERT INTO notas (estudiante_id, asignatura_id, periodo, nota_conocimiento, nota_evidencia, nota_producto, asistencia) VALUES
(1, 1, '2024-4', 16, 15, 17, 92);  -- BRUCE LEE en Administracion de base de datos


-- CORRECCIÓN PARA USUARIOS ESTUDIANTES EXISTENTES
-- =============================================

-- Crear registros en estudiantes para usuarios estudiantes que no tengan uno
INSERT IGNORE INTO estudiantes (codigo, nombre_completo, semestre, email, usuario_id)
SELECT 
    u.usuario as codigo,  -- Usar el código del usuario como código de estudiante
    u.nombre_completo,
    4 as semestre,  -- Cambiado a 4 para coincidir con los estudiantes
    u.email,
    u.id
FROM usuarios u 
WHERE u.rol = 'Estudiante' 
AND u.id NOT IN (SELECT usuario_id FROM estudiantes WHERE usuario_id IS NOT NULL);